<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Barangay;
use App\Services\ReportService;
use App\Support\FarmerRecordsReportExcel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(
        protected ReportService $reportService
    ) {}

    public function index()
    {
        $barangays = Barangay::orderBy('name')->get();
        $agencies = Agency::orderBy('name')->get();

        return view('reports.index', compact('barangays', 'agencies'));
    }

    public function previewFarmers(Request $request)
    {
        $filters = $this->farmerFilters($request);
        $farmers = $this->reportService->paginateFarmerReport($filters);
        $summary = $this->reportService->farmerPreviewSummaryStats($filters);

        return view('reports.farmers-preview', compact(
            'farmers', 'summary', 'filters'
        ));
    }

    public function exportFarmersExcel(Request $request)
    {
        $filters = $this->farmerFilters($request);
        $farmers = $this->reportService->getFarmerReport($filters);

        $binary = app(FarmerRecordsReportExcel::class)->export(
            $farmers,
            $filters['municipality'] ?? null,
            $filters['title'] ?? null
        );

        $filename = 'farmer-records-report-'.now()->format('Y-m-d').'.xlsx';

        return response()->streamDownload(
            function () use ($binary) {
                echo $binary;
            },
            $filename,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Length' => strlen($binary),
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
                'Cache-Control' => 'max-age=0, no-cache, must-revalidate, proxy-revalidate',
                'Pragma' => 'public',
            ]
        );
    }

    private function farmerFilters(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:120'],
            'municipality' => ['nullable', 'string', 'max:120'],
        ]);

        return $request->only(['barangay_id', 'sex', 'duplicate']) + [
            'title' => $validated['title'] ?? null,
            'municipality' => $validated['municipality'] ?? null,
        ];
    }

    public function previewInterventions(Request $request)
    {
        $filters = $request->only([
            'agency_id', 'type', 'intervention_item', 'funding_source',
            'season', 'cropping_season', 'cropping_year', 'date_from', 'date_to',
        ]);

        $interventions = $this->reportService
            ->paginateInterventionReport($filters);
        $summary = $this->reportService
            ->interventionSummaryStats($filters);

        return view('reports.interventions-preview', compact(
            'interventions', 'summary', 'filters'
        ));
    }

    public function exportInterventionsPdf(Request $request)
    {
        $filters = $request->only([
            'agency_id', 'type', 'intervention_item', 'funding_source',
            'season', 'cropping_season', 'cropping_year', 'date_from', 'date_to',
        ]);

        $interventions = $this->reportService
            ->getInterventionReport($filters);
        $summary = $this->reportService
            ->getInterventionSummary($interventions);

        $pdf = Pdf::loadView('reports.pdf.interventions', compact(
            'interventions', 'summary', 'filters'
        ))->setPaper('a4', 'landscape');

        return $pdf->download(
            'intervention-report-'.now()->format('Y-m-d').'.pdf'
        );
    }
}
