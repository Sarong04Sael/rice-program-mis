<?php

namespace App\Services;

use App\Models\Farmer;
use App\Models\Intervention;
use App\Support\DashboardCache;
use App\Support\FarmerSearch;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnalyticsService
{
    private const CACHE_TTL = 300;

    private const PALETTE = [
        '#0B4619', '#2563eb', '#d97706', '#059669', '#9333ea', '#dc2626',
    ];

    /**
     * Monthly intervention distribution counts (chronological, no cross-year merge).
     * - Respects existing dashboard date/search/season filters (responds to date range changes).
     * - Groups actual intervention records by month+year from distribution_date.
     * - When a date range is provided: returns all months in that range (zeros included), in order.
     * - When no date range is provided: shows Jan–Dec for the most recent year with matching records.
     * - Returns empty labels/values only when there are no matching records.
     */
    public function interventionTrend(array $filters, int $months = 12): array
    {
        $key = 'dashboard:trend:intervention:'
             .DashboardCache::version().':'
             .$this->cacheKey($filters);

        return Cache::remember($key, self::CACHE_TTL, function () use ($filters) {
            $query = Intervention::query();
            $this->applyInterventionFilters($query, $filters);

            [$labels, $counts] = $this->interventionMonthlySeries($query, $filters);
            $series = $this->seriesFromCounts($labels, $counts);

            $series['year'] = $this->interventionTrendYearLabel($filters, $labels);

            return $series;
        });
    }

    /**
     * Top N barangays by farmer count (active, non-archived farmers).
     * Excludes empty/null barangay assignments and barangay names.
     */
    public function topBarangays(array $filters, int $limit = 10): array
    {
        $key = 'dashboard:top-brgy:'
             .DashboardCache::version().':'
             .$this->cacheKey([$filters, $limit]);

        return Cache::remember($key, self::CACHE_TTL, function () use ($filters, $limit) {
            $query = Farmer::query()
                ->whereNull('archived_at')
                ->whereNotNull('barangay_id')
                ->whereHas('barangay', function ($barangay) {
                    $barangay->whereNotNull('name')->where('name', '!=', '');
                })
                ->select('barangay_id', DB::raw('COUNT(*) as farmers'))
                ->with('barangay:id,name')
                ->groupBy('barangay_id')
                ->orderByDesc('farmers')
                ->limit($limit);

            if (! empty($filters['date_from'])) {
                $query->whereDate('created_at', '>=', $filters['date_from']);
            }
            if (! empty($filters['date_to'])) {
                $query->whereDate('created_at', '<=', $filters['date_to']);
            }
            if (! empty($filters['q'])) {
                $query->where(FarmerSearch::match($filters['q']));
            }

            $top = $query->get();

            return [
                'labels' => $top->map(fn ($row) => $row->barangay->name ?? 'Unknown')->values(),
                'values' => $top->pluck('farmers')->map(fn ($v) => (int) $v)->values(),
            ];
        });
    }

    /**
     * Intervention counts by funding source (doughnut).
     */
    public function fundingSummary(array $filters): array
    {
        $key = 'dashboard:funding:'.DashboardCache::version().':'.$this->cacheKey($filters);

        return Cache::remember($key, self::CACHE_TTL, function () use ($filters) {
            $query = Intervention::query()
                ->select('funding_source', DB::raw('COUNT(*) as total'))
                ->groupBy('funding_source');

            $this->applyInterventionFilters($query, $filters);

            $counts = $query->pluck('total', 'funding_source');
            $counts = $counts->except(['Provincial']);

            return $this->pieData($counts);
        });
    }

    /**
     * Intervention counts by type (bar chart, dynamic from master list).
     */
    public function typeSummary(array $filters): array
    {
        $key = 'dashboard:types:'.DashboardCache::version().':'.$this->cacheKey($filters);

        return Cache::remember($key, self::CACHE_TTL, function () use ($filters) {
            // Get all possible intervention types from master list (InterventionItem categories)
            $types = \App\Models\InterventionItem::query()
                ->where('is_active', true)
                ->select('category')
                ->distinct()
                ->orderBy('category')
                ->pluck('category')
                ->filter()
                ->values()
                ->all();

            // Fallback to distinct types from interventions if master list is empty
            if (empty($types)) {
                $types = Intervention::query()
                    ->select('type')
                    ->distinct()
                    ->whereNotNull('type')
                    ->orderBy('type')
                    ->pluck('type')
                    ->filter()
                    ->values()
                    ->all();
            }

            // If still empty, try common types
            if (empty($types)) {
                $types = ['Seeds', 'Fertilizer', 'Machinery', 'Training'];
            }

            $query = Intervention::query()
                ->select('type', DB::raw('COUNT(*) as total'))
                ->groupBy('type');

            $this->applyInterventionFilters($query, $filters);

            $counts = $query->pluck('total', 'type');

            $values = collect($types)->map(fn ($t) => (int) ($counts[$t] ?? 0));

            return [
                'labels' => array_values($types),
                'values' => $values->values()->all(),
                'colors' => array_slice([
                    '#2F6B3A', // muted green
                    '#1F3A5F', // navy blue
                    '#C89A3A', // gold
                    '#3F7C78', // teal
                    '#64748B',
                    '#9333ea',
                ], 0, count($types)),
            ];
        });
    }

    private function applyInterventionFilters($query, array $filters): void
    {
        if (! empty($filters['date_from'])) {
            $query->whereDate('distribution_date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('distribution_date', '<=', $filters['date_to']);
        }
        if (! empty($filters['season'])) {
            $query->where('season', 'like', $filters['season'].'%');
        }
        if (! empty($filters['q'])) {
            $query->whereHas('farmer', FarmerSearch::match($filters['q']));
        }
    }

    private function pieData($counts): array
    {
        $values = $counts->values();
        $labels = $counts->keys();

        return [
            'labels' => $labels,
            'values' => $values,
            'colors' => array_slice(self::PALETTE, 0, max(1, $values->count())),
        ];
    }

    /**
     * Build intervention monthly series: actual DB records grouped by month+year.
     * Date range filter => all months in range (zeros included), chronological.
     * No date range => Jan–Dec for latest matching year (government monitoring view).
     *
     * @return array{0: Carbon[], 1: \Illuminate\Support\Collection}
     */
    private function interventionMonthlySeries($query, array $filters): array
    {
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        $dateColumn = 'distribution_date';

        if ($dateFrom || $dateTo) {
            if ($dateFrom && $dateTo) {
                $minMonth = Carbon::parse($dateFrom)->startOfMonth();
                $maxMonth = Carbon::parse($dateTo)->startOfMonth();
            } elseif ($dateFrom) {
                $minMonth = Carbon::parse($dateFrom)->startOfMonth();
                $max = (clone $query)->selectRaw('MAX('.$dateColumn.') as max_date')->value('max_date');
                $maxMonth = $max ? Carbon::parse($max)->startOfMonth() : $minMonth->copy();
            } else {
                $min = (clone $query)->selectRaw('MIN('.$dateColumn.') as min_date')->value('min_date');
                $minMonth = $min ? Carbon::parse($min)->startOfMonth() : Carbon::parse($dateTo)->startOfMonth();
                $maxMonth = Carbon::parse($dateTo)->startOfMonth();
            }
        } else {
            $maxDate = (clone $query)->max($dateColumn);
            if (! $maxDate) {
                return [[], collect()];
            }
            $year = (int) Carbon::parse($maxDate)->format('Y');
            $minMonth = Carbon::create($year, 1, 1)->startOfMonth();
            $maxMonth = Carbon::create($year, 12, 1)->startOfMonth();
        }

        if ($minMonth->gt($maxMonth)) {
            $maxMonth = $minMonth->copy();
        }

        $labels = [];
        for ($cursor = $minMonth->copy(); $cursor->lte($maxMonth); $cursor->addMonth()) {
            $labels[] = $cursor->copy();
        }

        $counts = (clone $query)
            ->selectRaw($this->monthExpression($dateColumn).' as month')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('month')
            ->pluck('total', 'month');

        return [$labels, $counts];
    }

    private function interventionTrendYearLabel(array $filters, array $labels): ?string
    {
        $dateFrom = $filters['date_from'] ?? null;
        $dateTo = $filters['date_to'] ?? null;
        if ($dateFrom && $dateTo) {
            $y1 = Carbon::parse($dateFrom)->format('Y');
            $y2 = Carbon::parse($dateTo)->format('Y');
            return $y1 === $y2 ? $y1 : ($y1.'–'.$y2);
        }
        if (! empty($labels)) {
            $first = reset($labels);
            $last = end($labels);
            if ($first instanceof Carbon && $last instanceof Carbon) {
                $y1 = $first->format('Y');
                $y2 = $last->format('Y');
                return $y1 === $y2 ? $y1 : ($y1.'–'.$y2);
            }
        }
        return null;
    }

    private function seriesFromCounts(array $labels, $counts): array
    {
        $multiYear = false;
        if (count($labels) > 1) {
            $years = array_unique(array_map(fn (Carbon $l) => $l->format('Y'), $labels));
            $multiYear = count($years) > 1;
        }
        $format = $multiYear ? 'M Y' : 'M';

        return [
            'labels' => array_map(fn (Carbon $label) => $label->format($format), $labels),
            'values' => array_map(
                fn (Carbon $label) => (int) ($counts[$label->format('Y-m')] ?? 0),
                $labels
            ),
        ];
    }

    private function cacheKey(array $parts): string
    {
        return md5(json_encode($parts));
    }

    /**
     * Driver-agnostic "YYYY-MM" month expression for SQL aggregation.
     * MySQL uses DATE_FORMAT; SQLite (tests) uses strftime.
     */
    private function monthExpression(string $column): string
    {
        return DB::getDriverName() === 'mysql'
            ? "DATE_FORMAT({$column}, '%Y-%m')"
            : "strftime('%Y-%m', {$column})";
    }
}
