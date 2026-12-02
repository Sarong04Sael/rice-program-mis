<?php

namespace App\Services;

use App\Models\Farmer;
use App\Models\Intervention;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ReportService
{
    private const PREVIEW_PER_PAGE = 100;

    // ── Filtered farmer report (full set for PDF export) ──
    public function getFarmerReport(array $filters): Collection
    {
        return $this->farmerQuery($filters)->get();
    }

    // ── Paginated farmer report (HTML preview) ──────────
    public function paginateFarmerReport(array $filters, int $perPage = self::PREVIEW_PER_PAGE): LengthAwarePaginator
    {
        return $this->farmerQuery($filters)
            ->paginate($perPage)
            ->withQueryString();
    }

    // ── Filtered intervention report (full set for PDF) ──
    public function getInterventionReport(array $filters): Collection
    {
        return $this->interventionQuery($filters)->get();
    }

    // ── Paginated intervention report (HTML preview) ─────
    public function paginateInterventionReport(array $filters, int $perPage = self::PREVIEW_PER_PAGE): LengthAwarePaginator
    {
        return $this->interventionQuery($filters)
            ->paginate($perPage)
            ->withQueryString();
    }

    // ── SQL-computed summary for the farmer preview header ──
    public function farmerSummaryStats(array $filters): array
    {
        $base = $this->farmerQuery($filters);

        return [
            'total' => (clone $base)->count(),
            'male' => (clone $base)->where('sex', 'Male')->count(),
            'female' => (clone $base)->where('sex', 'Female')->count(),
            'duplicates' => (clone $base)->where('is_duplicate', true)->count(),
            'total_farm_area' => (clone $base)->sum('farm_area'),
        ];
    }

    // ── SQL-computed summary for the farmer records report preview (no gender breakdown) ──
    public function farmerPreviewSummaryStats(array $filters): array
    {
        $base = $this->farmerQuery($filters);

        return [
            'total' => (clone $base)->count(),
            'duplicates' => (clone $base)->where('is_duplicate', true)->count(),
            'total_farm_area' => (clone $base)->sum('farm_area'),
        ];
    }

    // ── SQL-computed summary for the intervention preview header ──
    public function interventionSummaryStats(array $filters): array
    {
        $base = $this->interventionQuery($filters);

        return [
            'total' => (clone $base)->count(),
            'unique_farmers' => (clone $base)
                ->whereNotNull('farmer_id')
                ->distinct()
                ->count('farmer_id'),
            'by_type' => (clone $base)
                ->selectRaw('type, COUNT(*) as count')
                ->groupBy('type')
                ->reorder()
                ->orderByRaw('MAX(distribution_date) DESC')
                ->pluck('count', 'type')
                ->toArray(),
            'by_funding' => (clone $base)
                ->selectRaw('funding_source, COUNT(*) as count')
                ->groupBy('funding_source')
                ->reorder()
                ->orderByRaw('MAX(distribution_date) DESC')
                ->pluck('count', 'funding_source')
                ->toArray(),
        ];
    }

    // ── Summary counts for report header (collection-based, PDF) ──
    public function getInterventionSummary(Collection $interventions): array
    {
        return [
            'total' => $interventions->count(),
            'by_type' => $interventions->groupBy('type')
                ->map->count(),
            'by_funding' => $interventions->groupBy('funding_source')
                ->map->count(),
            'unique_farmers' => $interventions->pluck('farmer_id')
                ->filter()
                ->unique()
                ->count(),
        ];
    }

    // ── Summary counts for farmer report (collection-based, PDF) ──
    public function getFarmerSummary(Collection $farmers): array
    {
        return [
            'total' => $farmers->count(),
            'male' => $farmers->where('sex', 'Male')->count(),
            'female' => $farmers->where('sex', 'Female')->count(),
            'duplicates' => $farmers->where('is_duplicate', true)
                ->count(),
            'total_farm_area' => $farmers->sum('farm_area'),
            'by_barangay' => $farmers->groupBy(
                fn ($f) => $f->barangay->name ?? 'Unknown'
            )->map->count(),
        ];
    }

    private function farmerQuery(array $filters)
    {
        return Farmer::with(['barangay', 'latestIntervention'])
            ->when($filters['barangay_id'] ?? null,
                fn ($q, $v) => $q->where('barangay_id', $v))
            ->when($filters['sex'] ?? null,
                fn ($q, $v) => $q->where('sex', $v))
            ->when(isset($filters['duplicate']) && $filters['duplicate'] !== '',
                fn ($q) => $q->where('is_duplicate', (bool) $filters['duplicate']))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('id');
    }

    private function interventionQuery(array $filters)
    {
        return Intervention::with('farmer.barangay', 'agency')
            ->when($filters['agency_id'] ?? null,
                fn ($q, $v) => $q->where('agency_id', $v))
            ->when($filters['type'] ?? null,
                fn ($q, $v) => $q->where('type', $v))
            ->when($filters['intervention_item'] ?? null,
                fn ($q, $v) => $q->where('intervention_item', $v))
            ->when($filters['funding_source'] ?? null,
                fn ($q, $v) => $q->where('funding_source', $v))
            ->when($filters['season'] ?? null,
                fn ($q, $v) => $q->where('season', 'like', "%{$v}%"))
            ->when($filters['cropping_season'] ?? null,
                fn ($q, $v) => $q->where('cropping_season', $v))
            ->when($filters['cropping_year'] ?? null,
                fn ($q, $v) => $q->where('cropping_year', $v))
            ->when($filters['date_from'] ?? null,
                fn ($q, $v) => $q->whereDate('distribution_date', '>=', $v))
            ->when($filters['date_to'] ?? null,
                fn ($q, $v) => $q->whereDate('distribution_date', '<=', $v))
            ->orderBy('distribution_date', 'desc');
    }
}
