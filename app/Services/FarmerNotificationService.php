<?php

namespace App\Services;

use App\Mail\GeneralNotificationMail;
use App\Mail\InterventionAddedMail;
use App\Models\FarmerNotification;
use App\Models\Intervention;
use App\Models\User;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class FarmerNotificationService
{
    private const UNREAD_CACHE_TTL = 60;

    // ── Send in-system + email to one user ───────────
    public function sendToUser(
        int $userId,
        string $title,
        string $message,
        string $type = 'general',
        ?string $link = null,
        ?Mailable $mailable = null
    ): FarmerNotification {

        // 1. In-system notification
        $notification = FarmerNotification::create([
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'link' => $link,
            'is_read' => false,
        ]);

        // The unread badge is cached; invalidate it so the count is fresh.
        $this->forgetUnreadCount($userId);

        // 2. Queue email if a mailable was provided. The queue is
        //    processed by a background worker in production
        //    (QUEUE_CONNECTION=database); local/the test suite resolves it
        //    synchronously, so behavior stays verifiable.
        if ($mailable) {
            $user = User::find($userId);
            if ($user?->email) {
                try {
                    Mail::to($user->email)->queue($mailable);
                } catch (\Throwable $e) {
                    Log::error('Failed to queue mail for user '.$userId.': '.$e->getMessage());
                }
            }
        }

        return $notification;
    }

    // ── Send to all admins ────────────────────────────
    public function sendToAdmins(
        string $title,
        string $message,
        string $type = 'general',
        ?string $link = null,
        ?Mailable $mailable = null
    ): void {
        // Fetching only the ids keeps this scalable even with many admins.
        $adminIds = User::where('role', 'admin')->pluck('id');

        foreach ($adminIds as $adminId) {
            $this->sendToUser($adminId, $title, $message, $type, $link, $mailable);
        }
    }

    // ── Send to all users ─────────────────────────────
    public function sendToAll(
        string $title,
        string $message,
        string $type = 'general',
        ?string $link = null,
        ?Mailable $mailable = null
    ): void {
        $userIds = User::pluck('id');

        foreach ($userIds as $userId) {
            $this->sendToUser($userId, $title, $message, $type, $link, $mailable);
        }
    }

    // ── Shortcut: Intervention added ──────────────────
    public function notifyInterventionAdded(Intervention $intervention): void
    {
        // Historical interventions may have no linked farmer; dereferencing a
        // null relation would break the call.
        $farmer = $intervention->farmer;
        $farmerName = $farmer?->full_name
            ?? ($intervention->farmer_id
                ? 'Farmer record #'.$intervention->farmer_id
                : 'an unlinked farmer');
        $link = $farmer ? route('farmers.show', $farmer) : null;

        $this->sendToAdmins(
            title: 'Intervention Added',
            message: "New {$intervention->type} added for ".$farmerName,
            type: 'intervention_added',
            link: $link,
            mailable: new InterventionAddedMail($intervention),
        );
    }

    // ── Shortcut: General (manual send) ──────────────
    public function notifyGeneral(string $title, string $message, string $sendTo = 'all', ?int $userId = null): void
    {
        $mailable = new GeneralNotificationMail($title, $message);

        match ($sendTo) {
            'admins' => $this->sendToAdmins($title, $message, 'general', null, $mailable),
            'specific' => $userId ? $this->sendToUser($userId, $title, $message, 'general', null, $mailable) : null,
            default => $this->sendToAll($title, $message, 'general', null, $mailable),
        };
    }

    // ── Unread count ──────────────────────────────────
    public function unreadCount(int $userId): int
    {
        return FarmerNotification::where('user_id', $userId)
            ->where('is_read', false)
            ->count();
    }

    // ── Mark one as read ──────────────────────────────
    public function markAsRead(FarmerNotification $notification): void
    {
        $notification->update(['is_read' => true, 'read_at' => now()]);
        $this->forgetUnreadCount($notification->user_id);
    }

    // ── Mark all as read ──────────────────────────────
    public function markAllAsRead(int $userId): void
    {
        FarmerNotification::where('user_id', $userId)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);
        $this->forgetUnreadCount($userId);
    }

    private function forgetUnreadCount(int $userId): void
    {
        cache()->forget("user:unread:{$userId}");
    }
}
