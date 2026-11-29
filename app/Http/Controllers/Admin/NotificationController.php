<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $filter = (string) $request->input('filter', 'all');
        if (! in_array($filter, ['all', 'unread'], true)) {
            $filter = 'all';
        }

        $query = Notification::visibleTo($user)->with('activity');
        if ($filter === 'unread') {
            $query->unread();
        }

        return view('admin.notifications.index', [
            'notifications' => $query->latest()->paginate(15)->withQueryString(),
            'unreadCount' => Notification::visibleTo($user)->unread()->count(),
            'filter' => $filter,
        ]);
    }

    public function read(Notification $notification)
    {
        $user = auth()->user();
        $allowed = $notification->user_id === $user->id
            || ($notification->user_id === null && $user->isInternal());
        abort_unless($allowed, 403);
        $notification->update(['read_at' => now()]);

        return back()->with('toast', [
            'type' => 'updated',
            'area' => 'Notifikasi',
            'title' => 'Notifikasi ditandai dibaca',
            'message' => 'Notifikasi "'.$notification->title.'" telah dibaca.',
        ]);
    }

    public function readAll()
    {
        $query = Notification::visibleTo(auth()->user())->unread();
        $count = $query->count();
        $query->update(['read_at' => now()]);

        return back()->with('toast', [
            'type' => 'updated',
            'area' => 'Notifikasi',
            'title' => 'Notifikasi ditandai dibaca',
            'message' => $count > 0
                ? $count.' notifikasi ditandai sudah dibaca.'
                : 'Tidak ada notifikasi baru yang perlu ditandai.',
        ]);
    }
}
