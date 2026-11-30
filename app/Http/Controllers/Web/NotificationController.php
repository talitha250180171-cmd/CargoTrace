<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Notification::class);

        $user = $request->user();

        $notifications = Notification::query()
            ->where('user_id', $user->id)
            ->with('shipment')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(config('cargotrace.pagination.per_page', 15));

        $unreadCount = Notification::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return view('notifications.index', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
        ]);
    }

    public function markAsRead(Request $request, Notification $notification): RedirectResponse
    {
        $this->authorize('markAsRead', $notification);

        if ($notification->read_at === null) {
            $notification->forceFill([
                'read_at' => now(),
            ])->save();
        }

        return redirect()
            ->route('notifications.index')
            ->with('success', 'Notifikasi ditandai sudah dibaca.');
    }
}
