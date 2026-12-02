<?php

namespace App\Http\Controllers;

use App\Models\FarmerNotification;
use App\Models\User;
use App\Services\FarmerNotificationService;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(
        protected FarmerNotificationService $notifService
    ) {}

    // ── Show all notifications for current user ───────
    public function index()
    {
        $notifications = FarmerNotification::where(
            'user_id', auth()->id()
        )
            ->latest()
            ->paginate(20);

        // Mark all as read when viewing
        $this->notifService->markAllAsRead(auth()->id());

        return view('notifications.index',
            compact('notifications'));
    }

    // ── Mark single notification as read ──────────────
    public function markRead(FarmerNotification $notification)
    {
        // Only owner can mark
        if ($notification->user_id !== auth()->id()) {
            abort(403);
        }

        $this->notifService->markAsRead($notification);

        // Redirect to link if available
        if ($notification->link) {
            return redirect($notification->link);
        }

        return redirect()->back();
    }

    // ── Mark all as read (AJAX or button) ────────────
    public function markAllRead()
    {
        $this->notifService->markAllAsRead(auth()->id());

        return redirect()
            ->route('notifications.index')
            ->with('success', 'All notifications marked as read.');
    }

    // ── Delete a notification ─────────────────────────
    public function destroy(FarmerNotification $notification)
    {
        if ($notification->user_id !== auth()->id()) {
            abort(403);
        }

        $notification->delete();

        return redirect()
            ->back()
            ->with('success', 'Notification removed.');
    }

    // ── Admin: Send manual notification ───────────────
    public function create()
    {
        $users = User::orderBy('name')->get();

        return view('notifications.create', compact('users'));
    }

    // ── Store manual notification ─────────────────────
    public function store(Request $request)
    {
        $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string'],
            'send_to' => ['required', 'in:all,admins,specific'],
            'user_id' => ['required_if:send_to,specific',
                'exists:users,id'],
        ]);

        $notifService = app(FarmerNotificationService::class);
        $notifService->notifyGeneral(
            $request->title,
            $request->message,
            $request->send_to,
            $request->user_id,
        );

        return redirect()
            ->route('notifications.index')
            ->with('success', 'Notification sent successfully.');
    }
}
