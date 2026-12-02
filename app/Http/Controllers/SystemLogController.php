<?php

namespace App\Http\Controllers;

use App\Models\SystemLog;
use App\Models\User;
use App\Support\DashboardCache;
use Illuminate\Http\Request;

class SystemLogController extends Controller
{
    // ── List active system logs ─────────────────────
    public function index(Request $request)
    {
        $userId = $request->input('user_id');
        $module = $request->input('module');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $logs = SystemLog::with('user')
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($module, fn ($q) => $q->where('module', $module))
            ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $users = User::orderBy('name')->get();
        $modules = SystemLog::query()->distinct()->pluck('module');

        return view('system-logs.index', compact(
            'logs', 'users', 'modules',
            'userId', 'module', 'dateFrom', 'dateTo'
        ));
    }

    // ── List archived system logs ───────────────────
    public function archived(Request $request)
    {
        $userId = $request->input('user_id');
        $module = $request->input('module');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $logs = SystemLog::with('user')
            ->archivedOnly()
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->when($module, fn ($q) => $q->where('module', $module))
            ->when($dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $dateFrom))
            ->when($dateTo, fn ($q) => $q->whereDate('created_at', '<=', $dateTo))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $users = User::orderBy('name')->get();
        $modules = SystemLog::withoutGlobalScope('active')
            ->distinct()
            ->pluck('module');

        return view('system-logs.archived', compact(
            'logs', 'users', 'modules',
            'userId', 'module', 'dateFrom', 'dateTo'
        ));
    }

    // ── Archive logs older than 90 days (admin maintenance) ──
    public function archive()
    {
        $archived = SystemLog::where('created_at', '<',
            now()->subDays(90))->update([
                'archived_at' => now(),
            ]);

        // The audit counters on the dashboard are cached; refresh them so the
        // archived activity disappears from the active 30-day summary.
        DashboardCache::invalidate();

        return redirect()
            ->route('system-logs.index')
            ->with('success',
                "Archived {$archived} log(s) older than 90 days. Archived logs "
                .'remain searchable under the archived logs view.');
    }
}