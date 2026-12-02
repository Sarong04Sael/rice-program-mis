<?php

namespace App\Http\Controllers;

use App\Models\Farmer;
use App\Services\AnalyticsService;
use App\Services\DashboardService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardService $dashboardService,
        protected AnalyticsService $analyticsService
    ) {}

    //Executive dashboard
    public function index(Request $request)
    {
        $filters = $this->normalizeFilters($request);

        $metrics = $this->dashboardService->metrics($filters);
        $topBarangays = $this->analyticsService->topBarangays($filters);
        $fundingSummary = $this->analyticsService->fundingSummary($filters);
        $typeSummary = $this->analyticsService->typeSummary($filters);
        $ranking = $this->dashboardService->ranking($request, $filters);
        $recentFarmers = $this->dashboardService->recentFarmers();
        $recentActivities = $this->dashboardService->recentActivities();
        $logSummary = $this->dashboardService->systemLogSummary();
        $masterListsOverview = $this->dashboardService->masterListsOverview();

        /** @var \App\Models\User $user */
        $user = $request->user();
        $unreadNotifications = $user->unreadNotificationsCount();

        return view('dashboard.index', compact(
            'filters',
            'metrics',
            'topBarangays',
            'fundingSummary',
            'typeSummary',
            'ranking',
            'recentFarmers',
            'recentActivities',
            'logSummary',
            'unreadNotifications',
            'masterListsOverview'
        ));
    }

   // Search farmers by name, RSBSA, or barangay
    public function search(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $farmers = Farmer::with('barangay')
            ->where(function ($query) use ($q) {
                $query->where('first_name', 'like', "%{$q}%")
                    ->orWhere('middle_name', 'like', "%{$q}%")
                    ->orWhere('last_name', 'like', "%{$q}%")
                    ->orWhere('suffix', 'like', "%{$q}%")
                    ->orWhere('rsbsa_number', 'like', "%{$q}%")
                    ->orWhereHas('barangay', fn ($b) => $b->where('name', 'like', "%{$q}%"));
            })
            ->limit(8)
            ->get(['id', 'first_name', 'middle_name', 'last_name', 'suffix', 'rsbsa_number', 'barangay_id']);

        $results = $farmers->map(fn (Farmer $farmer) => [
            'id' => $farmer->id,
            'name' => $farmer->full_name,
            'rsbsa_number' => $farmer->rsbsa_number,
            'barangay' => $farmer->barangay->name ?? null,
            'url' => route('farmers.show', $farmer),
        ]);

        return response()->json(['results' => $results]);
    }

    // Barangay ranking CSV export
    public function exportRankingCsv(Request $request)
    {
        $rows = $this->dashboardService
            ->rankingData($this->normalizeFilters($request));

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="barangay-ranking-'
                .now()->format('Y-m-d').'.csv"',
        ];

        $callback = function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Rank', 'Barangay', 'Farmers', 'Percentage (%)']);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row['rank'],
                    $row['name'],
                    $row['farmers'],
                    number_format($row['percentage'], 1),
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    //Barangay ranking PDF export
    public function exportRankingPdf(Request $request)
    {
        $filters = $this->normalizeFilters($request);
        $rows = $this->dashboardService->rankingData($filters);
        $generatedAt = now()->format('F j, Y g:i A');

        $pdf = Pdf::loadView('reports.pdf.barangay-ranking', compact(
            'rows', 'filters', 'generatedAt'
        ))->setPaper('a4', 'landscape');

        return $pdf->download(
            'barangay-ranking-'.now()->format('Y-m-d').'.pdf'
        );
    }

    // Validate and normalize filters
    private function normalizeFilters(Request $request): array
    {
        $validator = Validator::make($request->only(['date_from', 'date_to', 'season', 'q']), [
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'season' => ['nullable', 'in:Wet,Dry'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return ['date_from' => null, 'date_to' => null, 'season' => null, 'q' => null];
        }

        $data = $validator->validated();
        $dateTo = $data['date_to'] ?? null;
        $dateFrom = $data['date_from'] ?? null;

        // Ensure date range is valid
        if ($dateFrom && $dateTo && $dateTo < $dateFrom) {
            $dateTo = null;
        }

        $q = isset($data['q']) ? trim((string) $data['q']) : '';

        return [
            'date_from' => $dateFrom ?: null,
            'date_to' => $dateTo ?: null,
            'season' => $data['season'] ?? null,
            'q' => $q !== '' ? $q : null,
        ];
    }
}
