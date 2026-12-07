<?php

namespace App\Http\Controllers;

use App\Models\ClinicNotification;
use App\Services\RealtimeBroadcaster;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->input('filter', 'all');

        $notifications = ClinicNotification::where('recipient_user_id', $request->user()->id)
            ->when($filter === 'unread', fn ($q) => $q->whereNull('read_at'))
            ->orderByDesc('created_at')
            ->paginate(25)
            ->withQueryString();

        $unreadCount = ClinicNotification::where('recipient_user_id', $request->user()->id)
            ->whereNull('read_at')
            ->count();

        return view('notifications.index', compact('notifications', 'unreadCount', 'filter'));
    }

    public function listApi(Request $request)
    {
        $user = $request->user();

        $notifications = ClinicNotification::where('recipient_user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(25)
            ->get();

        $unreadCount = ClinicNotification::where('recipient_user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'unread_count' => $unreadCount,
            'muted' => (bool) $user->notification_muted,
            'notifications' => $notifications,
        ]);
    }

    public function markRead(Request $request, ClinicNotification $notification)
    {
        abort_if((int) $notification->recipient_user_id !== (int) $request->user()->id, 403);

        if (!$notification->read_at) {
            $notification->update(['read_at' => now()]);
        }

        if ($request->expectsJson()) {
            $unreadCount = ClinicNotification::where('recipient_user_id', $request->user()->id)->whereNull('read_at')->count();
            return response()->json(['unread_count' => $unreadCount]);
        }

        if ($notification->action_url) {
            return redirect($notification->action_url);
        }

        return back();
    }

    public function markAllRead(Request $request)
    {
        ClinicNotification::where('recipient_user_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json(['unread_count' => 0]);
        }

        return back()->with('success', 'تم تعليم جميع الإشعارات كمقروءة.');
    }

    public function toggleMute(Request $request)
    {
        $user = $request->user();
        $user->update(['notification_muted' => !$user->notification_muted]);

        return response()->json(['muted' => (bool) $user->notification_muted]);
    }

    public function wsToken(Request $request, RealtimeBroadcaster $broadcaster)
    {
        $user = $request->user()->load('doctorProfile');

        return response()->json([
            'ws_url' => config('clinic.ws.public_url', 'ws://127.0.0.1:8080'),
            'token' => $broadcaster->makeClientToken($user),
            'muted' => (bool) $user->notification_muted,
        ]);
    }
}
