<?php

namespace App\Services;

use App\Models\Barangay;
use App\Models\Farmer;
use App\Models\Intervention;
use App\Models\Program;
use App\Models\SystemLog;
use App\Support\DashboardCache;
use App\Support\FarmerSearch;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    private const CACHE_TTL = 300;

    /**
     * Master Lists Overview for the Executive Dashboard.
     * Live stats from active (non-archived, non-trashed) programs, using active worksheets only
     * and records that belong to active worksheets. Respects existing archive/soft-delete behavior.
     * Each worksheet_record has a single worksheet_id (FK), so counting record rows via
     * hasManyThrough does not double-count across worksheets.
     */
    public function masterListsOverview(): array
    {
        $key = 'dashboard:masterlists:'.DashboardCache::version();

        return Cache::remember($key, self::CACHE_TTL, function () {
            $overviewPrograms = Program::query()
                ->active()
                ->withCount([
                    'worksheets as overview_worksheets_count' => fn ($query) => $query->whereNull('archived_at'),
                    'records as overview_records_count' => fn ($query) => $query->whereHas('worksheet', fn ($w) => $w->whereNull('archived_at')),
                ])
                ->orderBy('name')
                ->get(['id', 'name']);

            $recordsPerProgram = $overviewPrograms->sortByDesc('overview_records_count')->values();
            $worksheetsPerProgram = $overviewPrograms->sortByDesc('overview_worksheets_count')->values();

            return [
                'active_programs' => $overviewPrograms->count(),
                'active_worksheets' => (int) $overviewPrograms->sum('overview_worksheets_count'),
                'total_records' => (int) $overviewPrograms->sum('overview_records_count'),
                'archived_programs' => Program::query()->whereNotNull('archived_at')->count(),
                'records_chart' => [
                    'labels' => $recordsPerProgram->pluck('name')->all(),
                    'values' => $recordsPerProgram->pluck('overview_records_count')->map(fn ($v) => (int) $v)->all(),
                ],
                'worksheets_chart' => [
                    'labels' => $worksheetsPerProgram->pluck('name')->all(),
                    'values' => $worksheetsPerProgram->pluck('overview_worksheets_count')->map(fn ($v) => (int) $v)->all(),
                ],
            ];
        });
    }

    /**
     * Executive KPI metrics, cached for 5 minutes.
     */
    public function metrics(array $filters): array
    {
        $key = 'dashboard:metrics:'.DashboardCache::version().':'.$this->cacheKey($filters);

        return Cache::remember($key, self::CACHE_TTL, function () use ($filters) {
            $start = $filters['date_from'] ?? null;
            $end = $filters['date_to'] ?? null;
            $q = $filters['q'] ?? null;

            $farmerQuery = Farmer::query()->whereNull('archived_at');
            if ($start) {
                $farmerQuery->whereDate('created_at', '>=', $start);
            }
            if ($end) {
                $farmerQuery->whereDate('created_at', '<=', $end);
            }
            if ($q) {
                $farmerQuery->where(FarmerSearch::match($q));
            }

            $interventionQuery = Intervention::query();
            if ($start) {
                $interventionQuery->whereDate('distribution_date', '>=', $start);
            }
            if ($end) {
                $interventionQuery->whereDate('distribution_date', '<=', $end);
            }
            if (! empty($filters['season'])) {
                $interventionQuery->where(
                    'season', 'like', $filters['season'].'%'
                );
            }
            if ($q) {
                $interventionQuery->whereHas('farmer', function ($farmer) use ($q) {
                    $farmer->whereNull('archived_at')->where(FarmerSearch::match($q));
                });
            }

            return [
                'total_farmers' => (clone $farmerQuery)->count(),
                'interventions_logged' => (clone $interventionQuery)->count(),
                'barangays_covered' => (clone $farmerQuery)
                    ->distinct()
                    ->count('barangay_id'),
                'total_barangays' => Barangay::count(),
                'male_farmers' => (clone $farmerQuery)->where('sex', 'Male')->count(),
                'female_farmers' => (clone $farmerQuery)->where('sex', 'Female')->count(),
                'total_programs' => Program::active()->count(),
                'total_worksheets' => \App\Models\Worksheet::query()
                    ->whereNull('archived_at')
                    ->whereHas('program', fn ($p) => $p->active())
                    ->count(),
            ];
        });
    }

    /**
     * Paginated, sortable barangay ranking table.
     */
    public function ranking(Request $request, array $filters): LengthAwarePaginator
    {
        $page = max(1, (int) $request->integer('page', 1));
        $perPage = min(50, max(5, (int) $request->integer('per_page', 10)));
        $sort = in_array($request->get('sort'), ['barangay', 'farmers', 'percentage'], true)
                         ? $request->get('sort')
                         : 'farmers';
        $direction = $request->get('direction') === 'asc' ? 'asc' : 'desc';

        $rows = $this->rankingData($filters);
        $total = count($rows);

        usort($rows, function (array $a, array $b) use ($sort, $direction) {
            $cmp = $sort === 'barangay'
                ? strcasecmp($a['name'], $b['name'])
                : ($a[$sort] <=> $b[$sort]);

            return $direction === 'asc' ? $cmp : -$cmp;
        });

        $sliced = array_slice($rows, ($page - 1) * $perPage, $perPage);

        $queryParams = $request->query();
        unset($queryParams['page']);

        return new LengthAwarePaginator(
            $sliced,
            $total,
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $queryParams,
            ]
        );
    }

    /**
     * Raw ranking dataset (used by the table, CSV and PDF exports).
     */
    public function rankingData(array $filters): array
    {
        $key = 'dashboard:ranking:'.DashboardCache::version().':'.$this->cacheKey($filters);

        return Cache::remember($key, self::CACHE_TTL, function () use ($filters) {
            $start = $filters['date_from'] ?? null;
            $end = $filters['date_to'] ?? null;

            $query = Farmer::query()
                ->whereNull('archived_at')
                ->select('barangay_id', DB::raw('COUNT(*) as farmers'))
                ->with('barangay')
                ->groupBy('barangay_id');

            if ($start) {
                $query->whereDate('created_at', '>=', $start);
            }
            if ($end) {
                $query->whereDate('created_at', '<=', $end);
            }
            if (! empty($filters['q'])) {
                $query->where(FarmerSearch::match($filters['q']));
            }

            $rows = $query->orderByDesc('farmers')->get();
            $total = $rows->sum('farmers');

            return $rows->values()
                ->map(fn ($row, $index) => [
                    'rank' => $index + 1,
                    'name' => $row->barangay->name ?? 'Unknown',
                    'farmers' => (int) $row->farmers,
                    'percentage' => $total > 0
                        ? round((($row->farmers / $total) * 100), 1)
                        : 0.0,
                ])
                ->toArray();
        });
    }

    /**
     * Latest registered farmers (monitoring widget).
     */
    public function recentFarmers(int $limit = 5)
    {
        return Farmer::with('barangay')
            ->whereNull('archived_at')
            ->latest()
            ->take($limit)
            ->get();
    }

    /**
     * Latest system activities (monitoring widget).
     */
    public function recentActivities(int $limit = 6)
    {
        return SystemLog::with('user')
            ->latest()
            ->take($limit)
            ->get();
    }

    /**
     * 30-day activity summary for the monitoring row.
     */
    public function systemLogSummary(int $days = 30): array
    {
        $key = 'dashboard:logs:'.DashboardCache::version().':'.$days;

        return Cache::remember($key, self::CACHE_TTL, function () use ($days) {
            $base = SystemLog::where('created_at', '>=', now()->subDays($days));

            return [
                'logins' => (clone $base)
                    ->where('action', 'like', 'Logged in%')
                    ->count(),
                'farmers_created' => (clone $base)
                    ->where('module', 'Farmers')
                    ->where('action', 'like', 'Added%')
                    ->count(),
                'interventions_created' => (clone $base)
                    ->where('module', 'Interventions')
                    ->where('action', 'like', 'Added%')
                    ->count(),
            ];
        });
    }

    private function cacheKey(array $filters): string
    {
        return md5(json_encode($filters));
    }
}
