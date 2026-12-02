<?php

namespace App\Http\Middleware;

use App\Models\SystemLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogUserActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only log state-changing requests or explicit activities
        if (auth()->check() && in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'])) {
            $path = $request->path();
            $method = $request->method();

            $activity = $this->resolveHumanActivity($method, $path);
            $module = $this->resolveModule($path);

            // Audit logging must never break the request it is observing. If
            // an insert fails (schema drift, DB hiccup), log the failure and
            // let the actual user operation complete.
            try {
                SystemLog::create([
                    'user_id' => auth()->id(),
                    'action' => $activity['action'],
                    'module' => $module,
                    'description' => $activity['description'],
                    'ip_address' => $request->ip(),
                ]);
            } catch (\Throwable $e) {
                Log::error('Failed to write system log entry.', [
                    'path' => $path,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $response;
    }

    private function resolveHumanActivity(string $method, string $path): array
    {
        // "trash" paths never contain the "farmer" keyword, so the branch is
        // order-independent, but it is checked first for clarity.
        if (str_contains($path, 'trash')) {
            if (str_contains($path, 'undo')) {
                return [
                    'action' => 'Undid a farmer deletion.',
                    'description' => 'Restored a farmer record immediately after it was moved to the Trash.',
                ];
            }
            if (str_contains($path, 'restore')) {
                return [
                    'action' => 'Restored a farmer record from the Trash.',
                    'description' => 'Returned a farmer record to the active registry from the Trash.',
                ];
            }
            if (str_contains($path, 'force-delete')) {
                return [
                    'action' => 'Permanently deleted a farmer record.',
                    'description' => 'Permanently removed a farmer record that was in the Trash.',
                ];
            }
        }

        // Checked before the "farmer" branch so complaint routes (which may
        // contain "farmer", e.g. /complaints/1/verify) are classified correctly.
        if (str_contains($path, 'complaint')) {
            if (str_contains($path, 'assign')) {
                return [
                    'action' => 'Assigned a complaint investigator.',
                    'description' => 'Assigned or reassigned staff to a farmer complaint.',
                ];
            }
            if (str_contains($path, 'updates')) {
                return [
                    'action' => 'Added a complaint investigation update.',
                    'description' => 'Recorded findings, remarks or actions for a complaint.',
                ];
            }
            if (str_contains($path, 'verify')) {
                return [
                    'action' => 'Verified a complaint complainant.',
                    'description' => 'Verified the complainant against the farmer registry.',
                ];
            }
            if (str_contains($path, 'status') || str_contains($path, 'resolve')) {
                return [
                    'action' => 'Updated a complaint case status.',
                    'description' => 'Changed the status or resolved a farmer complaint.',
                ];
            }
            if ($method === 'POST') {
                return [
                    'action' => 'Recorded a farmer complaint.',
                    'description' => 'Registered a new farmer complaint or concern.',
                ];
            }
            if (in_array($method, ['PUT', 'PATCH'])) {
                return [
                    'action' => 'Updated a farmer complaint.',
                    'description' => 'Modified details of a farmer complaint.',
                ];
            }
            if ($method === 'DELETE') {
                return [
                    'action' => 'Archived a farmer complaint.',
                    'description' => 'Archived a farmer complaint record.',
                ];
            }
        }

        if (str_contains($path, 'farmer')) {
            if ($method === 'POST') {
                return [
                    'action' => 'Added a new farmer record.',
                    'description' => 'Registered a new farmer in the system.',
                ];
            }
            if (in_array($method, ['PUT', 'PATCH'])) {
                return [
                    'action' => 'Updated farmer record.',
                    'description' => 'Modified information for a registered farmer.',
                ];
            }
            if ($method === 'DELETE') {
                return [
                    'action' => 'Moved a farmer record to the Trash.',
                    'description' => 'Soft-deleted a farmer record; it can be restored from the Trash.',
                ];
            }
        }

        if (str_contains($path, 'intervention')) {
            if ($method === 'POST') {
                return [
                    'action' => 'Added an intervention distribution.',
                    'description' => 'Recorded a new intervention item for a farmer.',
                ];
            }
            if (in_array($method, ['PUT', 'PATCH'])) {
                return [
                    'action' => 'Updated intervention record.',
                    'description' => 'Modified details of an intervention record.',
                ];
            }
            if ($method === 'DELETE') {
                return [
                    'action' => 'Deleted an intervention record.',
                    'description' => 'Removed an intervention distribution record.',
                ];
            }
        }

        if (str_contains($path, 'master-list')) {
            if ($method === 'POST') {
                return [
                    'action' => 'Uploaded master list CSV.',
                    'description' => 'Uploaded and synchronized a master list file.',
                ];
            }
            if ($method === 'DELETE') {
                return [
                    'action' => 'Deleted a master list.',
                    'description' => 'Removed a synchronized master list record.',
                ];
            }
        }

        if (str_contains($path, 'notification')) {
            if (str_contains($path, 'mark-all-read')) {
                return [
                    'action' => 'Marked notifications as read.',
                    'description' => 'Cleared unread count for notifications.',
                ];
            }
            if ($method === 'DELETE') {
                return [
                    'action' => 'Deleted a notification.',
                    'description' => 'Removed a notification message.',
                ];
            }
            if ($method === 'POST') {
                return [
                    'action' => 'Sent a notification.',
                    'description' => 'Broadcasted a new notification to users.',
                ];
            }
        }

        if (str_contains($path, 'account')) {
            if ($method === 'POST') {
                return [
                    'action' => 'Created a user account.',
                    'description' => 'Added a new staff/admin user account.',
                ];
            }
            if (in_array($method, ['PUT', 'PATCH'])) {
                return [
                    'action' => 'Updated user account.',
                    'description' => 'Modified details of a user account.',
                ];
            }
            if ($method === 'DELETE') {
                return [
                    'action' => 'Deleted a user account.',
                    'description' => 'Removed a user account from the system.',
                ];
            }
        }

        if (str_contains($path, 'system-logs/archive')) {
            return [
                'action' => 'Archived old system logs.',
                'description' => 'Moved audit log entries older than 90 days into the log archive.',
            ];
        }

        if (str_contains($path, 'logout')) {
            return [
                'action' => 'Logged out successfully.',
                'description' => 'Ended active user session.',
            ];
        }

        if (str_contains($path, 'login')) {
            return [
                'action' => 'Logged in successfully.',
                'description' => 'Authenticated into the system.',
            ];
        }

        $verb = match ($method) {
            'POST' => 'Added',
            'PUT', 'PATCH' => 'Updated',
            'DELETE' => 'Deleted',
            default => 'Updated'
        };

        return [
            'action' => "{$verb} a record.",
            'description' => 'Updated system record.',
        ];
    }

    private function resolveModule(string $path): string
    {
        if (str_contains($path, 'complaint')) {
            return 'Farmer Complaints';
        }
        if (str_contains($path, 'trash')) {
            return 'Farmers';
        }
        if (str_contains($path, 'farmer')) {
            return 'Farmers';
        }
        if (str_contains($path, 'intervention')) {
            return 'Interventions';
        }
        if (str_contains($path, 'master-list')) {
            return 'Master Lists';
        }
        if (str_contains($path, 'report')) {
            return 'Reports';
        }
        if (str_contains($path, 'account')) {
            return 'Accounts';
        }
        if (str_contains($path, 'system-log')) {
            return 'System Logs';
        }
        if (str_contains($path, 'notification')) {
            return 'Notifications';
        }

        return 'General';
    }
}
