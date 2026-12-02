<?php

namespace App\Support;

/**
 * Complaint workflow rules and presentation helpers.
 *
 * Centralises the allowed status transitions so they are validated in exactly
 * one place on the server, plus the badge tone used by the Blade views so the
 * status pills stay consistent with the rest of the MIS.
 */
class ComplaintStatus
{
    /** All statuses, in workflow order. */
    public const STATUSES = [
        'Pending',
        'Under Verification',
        'Under Investigation',
        'Resolved',
        'Referred',
        'Closed',
    ];

    /**
     * Allowed forward transitions. A status may always transition to itself
     * (no-op) and terminal statuses (Resolved/Closed) may only settle.
     *
     * @var array<string, array<int, string>>
     */
    private const TRANSITIONS = [
        'Pending' => [
            'Under Verification',
            'Under Investigation',
            'Referred',
            'Closed',
        ],
        'Under Verification' => [
            'Pending',
            'Under Investigation',
            'Referred',
            'Closed',
        ],
        'Under Investigation' => [
            'Under Verification',
            'Resolved',
            'Referred',
            'Closed',
        ],
        'Resolved' => [
            'Closed',
        ],
        'Referred' => [
            'Closed',
        ],
        'Closed' => [],
    ];

    public static function all(): array
    {
        return self::STATUSES;
    }

    /**
     * Statuses a case in $from may move to (excluding a no-op on itself).
     *
     * @return array<int, string>
     */
    public static function allowedTransitions(string $from): array
    {
        if ($from === 'Pending') {
            return self::TRANSITIONS['Pending'];
        }

        return self::TRANSITIONS[$from] ?? [];
    }

    public static function canTransition(string $from, string $to): bool
    {
        if ($from === $to) {
            return true;
        }

        return in_array($to, self::allowedTransitions($from), true);
    }

    public static function isTerminal(string $status): bool
    {
        return in_array($status, ['Resolved', 'Referred', 'Closed'], true);
    }

    /**
     * Badge modifier (existing .badge-* classes) for a given status.
     */
    public static function badgeClass(string $status): string
    {
        return match ($status) {
            'Pending' => 'badge badge-warning',
            'Under Verification' => 'badge badge-secondary',
            'Under Investigation' => 'badge badge-primary',
            'Resolved' => 'badge badge-primary',
            'Referred' => 'badge badge-neutral',
            'Closed' => 'badge badge-neutral',
            default => 'badge badge-neutral',
        };
    }
}
