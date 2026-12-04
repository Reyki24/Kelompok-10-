<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->status === 'aktif', 403);

        $notifications = $user->notifications()->latest()->paginate(20);
        $hasUnreadNotifications = $user->unreadNotifications()->exists();

        return view('notifications.index', compact('notifications', 'hasUnreadNotifications'));
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->status === 'aktif', 403);

        $userNotification = $user->notifications()->whereKey($notification)->firstOrFail();
        $userNotification->markAsRead();
        $depositRequestId = $userNotification->data['deposit_request_id'] ?? null;

        if (is_int($depositRequestId) || ctype_digit((string) $depositRequestId)) {
            return match ($user->role) {
                'admin' => redirect()->route('admin.deposit-requests.show', (int) $depositRequestId),
                'petugas' => redirect()->route(
                    $userNotification->data['opens_queue'] ?? false
                        ? 'petugas.requests.index'
                        : 'petugas.history.index',
                ),
                'nasabah' => redirect()->route('nasabah.deposit-requests.show', (int) $depositRequestId),
                default => abort(403),
            };
        }

        $withdrawalRequestId = $userNotification->data['withdrawal_request_id'] ?? null;

        if (is_int($withdrawalRequestId) || ctype_digit((string) $withdrawalRequestId)) {
            return match ($user->role) {
                'admin' => redirect()->route('admin.withdrawals'),
                'nasabah' => redirect()->route('nasabah.withdrawal'),
                default => abort(403),
            };
        }

        return redirect()->route('notifications.index');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->status === 'aktif', 403);

        $user->unreadNotifications()->update(['read_at' => now()]);

        return redirect()->route('notifications.index');
    }
}
