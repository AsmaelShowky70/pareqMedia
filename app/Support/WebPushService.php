<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class WebPushService
{
    /**
     * Get or auto-generate VAPID P-256 keypair stored in site_settings.
     *
     * @return array{public: string, private_pem: string}|null
     */
    public static function getVapidKeys(): ?array
    {
        DatabaseSchemaAligner::alignSiteSettings();

        $pub = SiteSetting::get('vapid_public_key');
        $privPem = SiteSetting::get('vapid_private_pem');

        if (! empty($pub) && ! empty($privPem)) {
            return ['public' => $pub, 'private_pem' => $privPem];
        }

        try {
            $options = [
                'curve_name' => 'prime256v1',
                'private_key_type' => OPENSSL_KEYTYPE_EC,
            ];

            $res = @openssl_pkey_new($options);
            if (! $res) {
                $cnfCandidates = array_filter([
                    getenv('OPENSSL_CONF') ?: null,
                    '/etc/ssl/openssl.cnf',
                    '/usr/lib/ssl/openssl.cnf',
                    'C:/xampp/apache/conf/openssl.cnf',
                    'C:/xampp/php/extras/ssl/openssl.cnf',
                ]);
                foreach ($cnfCandidates as $cnfPath) {
                    if (is_file($cnfPath)) {
                        $options['config'] = $cnfPath;
                        $res = @openssl_pkey_new($options);
                        if ($res) {
                            break;
                        }
                    }
                }
            }
            if (! $res) {
                return null;
            }

            $details = openssl_pkey_get_details($res);
            if (! isset($details['ec']['x'], $details['ec']['y'])) {
                return null;
            }

            $x = str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT);
            $y = str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);
            $uncompressed = "\x04".$x.$y;
            $pubBase64Url = self::base64UrlEncode($uncompressed);

            $exportedPem = '';
            $exportOk = isset($options['config'])
                ? @openssl_pkey_export($res, $exportedPem, null, ['config' => $options['config']])
                : @openssl_pkey_export($res, $exportedPem);
            if (! $exportOk || empty($exportedPem)) {
                return null;
            }

            SiteSetting::set('vapid_public_key', $pubBase64Url);
            SiteSetting::set('vapid_private_pem', $exportedPem);

            return ['public' => $pubBase64Url, 'private_pem' => $exportedPem];
        } catch (\Throwable $e) {
            Log::warning('WebPush VAPID generation warning: '.$e->getMessage());

            return null;
        }
    }

    /**
     * Send a background VAPID Web Push wake-up signal to all subscribed devices of a user.
     */
    public static function sendToUser(int $userId): void
    {
        try {
            if (! Schema::hasTable('push_subscriptions')) {
                return;
            }

            $subs = DB::table('push_subscriptions')->where('user_id', $userId)->get();
            if ($subs->isEmpty()) {
                return;
            }

            $keys = self::getVapidKeys();
            if (! $keys) {
                return;
            }

            foreach ($subs as $sub) {
                $statusCode = self::sendVapidTickle($sub->endpoint, $keys['public'], $keys['private_pem']);
                // Clean up permanently expired/unsubscribed endpoints
                if ($statusCode === 404 || $statusCode === 410) {
                    DB::table('push_subscriptions')->where('id', $sub->id)->delete();
                }
            }
        } catch (\Throwable $e) {
            Log::warning('WebPush sendToUser warning: '.$e->getMessage());
        }
    }

    /**
     * Send RFC 8292 VAPID-authenticated zero-payload push request to browser push service.
     */
    private static function sendVapidTickle(string $endpoint, string $publicKey, string $privatePem): int
    {
        $parsed = parse_url($endpoint);
        if (empty($parsed['scheme']) || empty($parsed['host'])) {
            return 0;
        }

        $aud = $parsed['scheme'].'://'.$parsed['host'].(isset($parsed['port']) ? ':'.$parsed['port'] : '');
        $header = self::base64UrlEncode(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $payload = self::base64UrlEncode(json_encode([
            'aud' => $aud,
            'exp' => time() + 43200,
            'sub' => 'mailto:Pariqmedia@gmail.com',
        ]));

        $signingInput = $header.'.'.$payload;
        $derSig = '';
        $pkey = openssl_pkey_get_private($privatePem);
        if (! $pkey || ! openssl_sign($signingInput, $derSig, $pkey, OPENSSL_ALGO_SHA256)) {
            return 0;
        }

        $rawSig = self::derToRawSignature($derSig);
        if (strlen($rawSig) !== 64) {
            return 0;
        }

        $jwt = $signingInput.'.'.self::base64UrlEncode($rawSig);

        $ch = curl_init($endpoint);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, '');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 4);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'TTL: 86400',
            'Urgency: high',
            'Content-Length: 0',
            'Authorization: vapid t='.$jwt.', k='.$publicKey,
        ]);
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $code;
    }

    /**
     * Convert ASN.1 DER ECDSA signature from openssl_sign() to 64-byte raw (R || S) for ES256 JWT.
     */
    private static function derToRawSignature(string $der): string
    {
        $pos = 0;
        $len = strlen($der);
        if ($len < 8 || ord($der[$pos++]) !== 0x30) {
            return '';
        }
        $seqLen = ord($der[$pos++]);
        if ($seqLen & 0x80) {
            $pos += ($seqLen & 0x7F);
        }

        // Read R
        if ($pos >= $len || ord($der[$pos++]) !== 0x02) {
            return '';
        }
        $rLen = ord($der[$pos++]);
        $r = substr($der, $pos, $rLen);
        $pos += $rLen;

        // Read S
        if ($pos >= $len || ord($der[$pos++]) !== 0x02) {
            return '';
        }
        $sLen = ord($der[$pos++]);
        $s = substr($der, $pos, $sLen);

        $r = str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT);
        $s = str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);

        return substr($r, -32).substr($s, -32);
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
