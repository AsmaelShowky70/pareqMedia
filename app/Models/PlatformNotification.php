<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlatformNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'message',
        'icon',
        'action_url',
        'is_read',
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Send notification to a specific user.
     */
    public static function send(int $userId, string $type, string $title, string $message, string $icon = 'bell', ?string $actionUrl = null): self
    {
        $payload = [
            'user_id' => $userId,
            'type' => \Illuminate\Support\Str::limit($type, 100, ''),
            'title' => \Illuminate\Support\Str::limit($title, 240),
            'message' => \Illuminate\Support\Str::limit($message, 1500),
            'icon' => \Illuminate\Support\Str::limit($icon, 50, ''),
            'action_url' => $actionUrl !== null ? \Illuminate\Support\Str::limit($actionUrl, 240, '') : null,
            'is_read' => false,
        ];

        // A notification problem must never break the business action (task save, payment, delivery...) that triggered it
        try {
            $notif = self::create($payload);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('PlatformNotification create failed: '.$e->getMessage());

            return new self($payload);
        }

        // Trigger background OS-level Web Push notification (even when browser/app is closed)
        try {
            \App\Support\WebPushService::sendToUser($userId);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Web push dispatch failed: '.$e->getMessage());
        }

        return $notif;
    }

    /**
     * Send notification to all General Managers / Admins.
     */
    public static function notifyGM(string $type, string $title, string $message, string $icon = 'bell', ?string $actionUrl = null): void
    {
        $admins = User::whereIn('role', ['admin', 'super_admin'])->get();
        foreach ($admins as $admin) {
            self::send($admin->id, $type, $title, $message, $icon, $actionUrl);
        }
    }
}
