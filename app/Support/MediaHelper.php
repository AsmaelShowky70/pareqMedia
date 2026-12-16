<?php

namespace App\Support;

use Illuminate\Support\Str;

class MediaHelper
{
    /**
     * Extract Google Drive File ID from various link formats.
     */
    public static function extractGoogleDriveId(?string $url): ?string
    {
        if (empty($url)) {
            return null;
        }

        $url = trim($url);

        // Path like /uploads/drive_cache/{id}.png or /media/drive/{id}
        if (preg_match('/(?:uploads[\/\\\\]drive_cache[\/\\\\]|media[\/\\\\]drive[\/\\\\])([a-zA-Z0-9_-]{25,})/i', $url, $matches)) {
            return $matches[1];
        }

        // Standard link patterns: /file/d/{id}, /file/u/0/d/{id}, id={id}, /d/{id}, /uc?id={id}, /folders/{id}
        if (preg_match('/(?:file(?:\/u\/\d+)?\/d\/|\/d\/|id=|open\?id=|\/folders\/|uc\?.*id=|thumbnail\?id=)([a-zA-Z0-9_-]{25,})/i', $url, $matches)) {
            return $matches[1];
        }

        // If user pasted just the raw ID string
        if (preg_match('/^[a-zA-Z0-9_-]{25,45}$/', $url)) {
            return $url;
        }

        return null;
    }

    /**
     * Convert any Google Drive link to a direct Google CDN URL.
     * Consumes ZERO bytes of hosting storage, loads directly from Google's high-speed cloud CDN.
     */
    public static function convertToDirectCdnUrl(?string $url): ?string
    {
        if (empty($url)) {
            return null;
        }

        $id = self::extractGoogleDriveId($url);
        if ($id) {
            return 'https://lh3.googleusercontent.com/d/' . $id;
        }

        return $url;
    }

    /**
     * Validate that raw bytes are genuinely an image (not an HTML error/login page).
     * Returns the detected file extension ('jpg', 'png', 'webp', 'gif', 'svg') or null if invalid.
     */
    public static function detectValidImageExtension(string $data, ?string $contentType = null): ?string
    {
        if (strlen($data) < 64) {
            return null;
        }

        $ct = strtolower((string) $contentType);
        if (str_contains($ct, 'text/html') || str_contains($ct, 'application/xhtml')) {
            return null;
        }

        $head = ltrim(substr($data, 0, 512));
        $headLower = strtolower($head);
        if (str_starts_with($headLower, '<!doctype') || str_starts_with($headLower, '<html') || str_starts_with($headLower, '<head') || str_starts_with($headLower, '<script')) {
            return null;
        }

        // Binary magic bytes checks (100% reliable)
        if (str_starts_with($data, "\xFF\xD8\xFF")) {
            return 'jpg';
        }
        if (str_starts_with($data, "\x89PNG\r\n\x1A\n")) {
            return 'png';
        }
        if (str_starts_with($data, 'GIF87a') || str_starts_with($data, 'GIF89a')) {
            return 'gif';
        }
        if (strlen($data) > 12 && substr($data, 0, 4) === 'RIFF' && substr($data, 8, 4) === 'WEBP') {
            return 'webp';
        }

        // Genuine SVG only (must start with <?xml or <svg and never contain <html)
        if ((str_starts_with($headLower, '<svg') || str_starts_with($headLower, '<?xml'))
            && str_contains($headLower, '<svg')
            && ! str_contains($headLower, '<html')
        ) {
            return 'svg';
        }

        return null;
    }

    /**
     * Verify an already-cached file on disk is a genuine image and not a corrupted HTML page.
     */
    public static function isCachedFileValid(string $filepath): bool
    {
        if (! file_exists($filepath) || filesize($filepath) < 64) {
            return false;
        }
        $sample = @file_get_contents($filepath, false, null, 0, 512);
        if (! is_string($sample)) {
            return false;
        }

        return self::detectValidImageExtension($sample) !== null;
    }

    /**
     * Download and cache a Google Drive image locally to public/uploads/drive_cache/.
     * Returns the local relative URL (e.g. /uploads/drive_cache/{id}.png) or fallback CDN URL.
     */
    public static function downloadAndCacheGoogleDrive(?string $url): ?string
    {
        if (empty($url)) {
            return null;
        }

        $id = self::extractGoogleDriveId($url);
        if (!$id) {
            return $url;
        }

        $cacheDir = public_path('uploads/drive_cache');
        if (!file_exists($cacheDir)) {
            @mkdir($cacheDir, 0755, true);
        }

        // Check if already downloaded AND valid (self-heal corrupted HTML cache files)
        $existing = glob($cacheDir . DIRECTORY_SEPARATOR . $id . '.*');
        if (!empty($existing)) {
            foreach ($existing as $cachedFile) {
                if (self::isCachedFileValid($cachedFile)) {
                    return '/uploads/drive_cache/' . basename($cachedFile);
                }
                // Corrupted HTML file cached under an image extension — delete it!
                @unlink($cachedFile);
            }
        }

        // Download candidates in order of highest reliability for public Drive files
        $candidates = [
            'https://drive.google.com/thumbnail?id=' . $id . '&sz=w1920',
            'https://lh3.googleusercontent.com/d/' . $id . '=w1920',
            'https://lh3.googleusercontent.com/d/' . $id,
            'https://drive.google.com/uc?export=view&id=' . $id,
        ];

        foreach ($candidates as $candidate) {
            $ch = curl_init($candidate);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36');
            $data = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
            curl_close($ch);

            if ($httpCode === 200 && is_string($data)) {
                $ext = self::detectValidImageExtension($data, is_string($contentType) ? $contentType : null);
                if ($ext !== null) {
                    $filename = $id . '.' . $ext;
                    $filepath = $cacheDir . DIRECTORY_SEPARATOR . $filename;
                    @file_put_contents($filepath, $data);

                    return '/uploads/drive_cache/' . $filename;
                }
            }
        }

        // Fallback to direct Drive thumbnail URL (loads cleanly in browser with referrerpolicy=no-referrer)
        return 'https://drive.google.com/thumbnail?id=' . $id . '&sz=w1920';
    }

    /**
     * Extract YouTube 11-character Video ID from any YouTube URL.
     * Supports:
     * - https://www.youtube.com/watch?v=ID
     * - https://www.youtube.com/shorts/ID
     * - /shorts/ID?feature=share or shorts/ID
     * - https://youtu.be/ID
     * - https://www.youtube.com/embed/ID
     * - Raw 11-character ID
     */
    public static function extractYouTubeId(?string $url): ?string
    {
        if (empty($url)) {
            return null;
        }

        $url = trim($url);

        // Standard link patterns: /shorts/id, watch?v=id, embed/id, youtu.be/id
        if (preg_match('/(?:(?:youtube\.com|youtu\.be)?\/(?:watch\?.*v=|shorts\/|embed\/|v\/)|youtu\.be\/|^\/?shorts\/|shorts\/)([a-zA-Z0-9_-]{11})/i', $url, $matches)) {
            return $matches[1];
        }

        if (preg_match('/[?&]v=([a-zA-Z0-9_-]{11})/i', $url, $matches)) {
            return $matches[1];
        }

        if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $url)) {
            return $url;
        }

        return null;
    }

    /**
     * Normalize any YouTube URL (including /shorts/... or youtu.be) to a canonical full YouTube URL.
     */
    public static function normalizeYouTubeUrl(?string $url): ?string
    {
        if (empty($url)) {
            return null;
        }

        $url = trim($url);
        $ytId = self::extractYouTubeId($url);
        if ($ytId) {
            return 'https://www.youtube.com/watch?v=' . $ytId;
        }

        return $url;
    }

    /**
     * Fetch YouTube thumbnail via high-speed Google/YouTube CDN (0 MB hosting storage!).
     */
    public static function fetchAndCacheYouTubeThumbnail(?string $videoUrl): ?string
    {
        $ytId = self::extractYouTubeId($videoUrl);
        if (!$ytId) {
            return null;
        }

        // Return direct high-res CDN cover from YouTube: 0 MB host space used, loads instantly!
        return 'https://img.youtube.com/vi/' . $ytId . '/hqdefault.jpg';
    }

    /**
     * Format any image URL for display in Blade views:
     * - Checks local cache for Google Drive links
     * - Returns proper asset() or stream route or external URL
     */
    public static function formatDisplayUrl(?string $url): ?string
    {
        if (empty($url)) {
            return null;
        }

        $url = trim($url);

        // Check if it's a drive_cache path or Google Drive / CDN link
        $id = self::extractGoogleDriveId($url);
        if ($id) {
            // If local cached file exists on disk AND is a valid image, use it directly:
            $cacheDir = public_path('uploads/drive_cache');
            $existing = glob($cacheDir . DIRECTORY_SEPARATOR . $id . '.*');
            if (!empty($existing)) {
                foreach ($existing as $cachedFile) {
                    if (self::isCachedFileValid($cachedFile)) {
                        return asset('uploads/drive_cache/' . basename($cachedFile));
                    }
                    // Self-heal corrupted cache file
                    @unlink($cachedFile);
                }
            }

            // Fallback to internal same-domain stream route (auto-downloads, validates, caches on disk, and streams HTTP 200)
            return url('/media/drive/' . $id);
        }

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        return asset(ltrim($url, '/'));
    }
}

