<?php

namespace App\Http\Controllers;

use App\Models\PlatformNotification;
use App\Support\DatabaseSchemaAligner;
use App\Support\WebPushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $notifications = PlatformNotification::where('user_id', $user->id)
            ->latest()
            ->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    public function markAsRead(PlatformNotification $notification)
    {
        if ($notification->user_id !== Auth::id()) {
            abort(403);
        }

        $notification->update(['is_read' => true]);

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'تم تحديد الإشعار كمقروء.');
    }

    public function markAllAsRead()
    {
        PlatformNotification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->update(['is_read' => true]);

        if (request()->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'تم تحديد جميع الإشعارات كمقروءة.');
    }

    /**
     * API for real-time polling in Topbar & PWA
     */
    public function unreadFeed()
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json(['count' => 0, 'notifications' => []]);
        }

        $unreadCount = PlatformNotification::where('user_id', $user->id)
            ->where('is_read', false)
            ->count();

        $latestNotifications = PlatformNotification::where('user_id', $user->id)
            ->latest()
            ->take(6)
            ->get()
            ->map(function ($n) {
                return [
                    'id' => $n->id,
                    'type' => $n->type,
                    'title' => $n->title,
                    'message' => $n->message,
                    'icon' => $n->icon,
                    'action_url' => $n->action_url ?? '#',
                    'is_read' => $n->is_read,
                    'time_ago' => $n->created_at->diffForHumans(),
                ];
            });

        return response()->json([
            'count' => $unreadCount,
            'notifications' => $latestNotifications,
        ]);
    }

    /**
     * Return VAPID public key for browser PushManager.subscribe().
     */
    public function vapidPublicKey()
    {
        $keys = WebPushService::getVapidKeys();

        return response()->json([
            'publicKey' => $keys['public'] ?? null,
        ]);
    }

    /**
     * Save or update a user's Web Push subscription for background notifications.
     */
    public function subscribePush(Request $request)
    {
        DatabaseSchemaAligner::alignPushSubscriptions();

        $validated = $request->validate([
            'endpoint' => 'required|url|max:2000',
            'p256dh' => 'nullable|string|max:500',
            'auth' => 'nullable|string|max:255',
        ]);

        $userId = Auth::id();
        $endpointHash = hash('sha256', $validated['endpoint']);
        $existing = DB::table('push_subscriptions')->where('endpoint_hash', $endpointHash)->first();
        $pullToken = $existing?->pull_token ?? Str::random(48);

        DB::table('push_subscriptions')->updateOrInsert(
            ['endpoint_hash' => $endpointHash],
            [
                'user_id' => $userId,
                'endpoint' => $validated['endpoint'],
                'p256dh' => $validated['p256dh'] ?? null,
                'auth' => $validated['auth'] ?? null,
                'pull_token' => $pullToken,
                'user_agent' => substr((string) $request->userAgent(), 0, 250),
                'updated_at' => now(),
                'created_at' => $existing ? $existing->created_at : now(),
            ]
        );

        return response()->json([
            'success' => true,
            'pull_token' => $pullToken,
        ]);
    }

    /**
     * Service Worker background pull endpoint (called on push event even when app/browser is closed).
     */
    public function swLatest(Request $request)
    {
        $token = (string) $request->query('token', '');
        $userId = null;

        if ($token !== '' && \Illuminate\Support\Facades\Schema::hasTable('push_subscriptions')) {
            $sub = DB::table('push_subscriptions')->where('pull_token', $token)->first();
            if ($sub) {
                $userId = (int) $sub->user_id;
            }
        }

        if (! $userId && Auth::check()) {
            $userId = Auth::id();
        }

        if (! $userId) {
            return response()->json([
                'title' => 'نظام بريق للتسويق الإلكتروني',
                'body' => 'لديك تحديث أو إشعار جديد في السيستم',
                'url' => '/dashboard',
            ]);
        }

        $latest = PlatformNotification::where('user_id', $userId)
            ->latest()
            ->first();

        if (! $latest) {
            return response()->json([
                'title' => 'نظام بريق للتسويق الإلكتروني',
                'body' => 'لديك إشعار جديد في السيستم',
                'url' => '/dashboard',
            ]);
        }

        return response()->json([
            'title' => $latest->title,
            'body' => $latest->message,
            'url' => $latest->action_url ?: '/dashboard',
        ]);
    }
}
