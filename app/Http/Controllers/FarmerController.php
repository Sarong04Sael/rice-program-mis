<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreFarmerRequest;
use App\Http\Requests\UpdateFarmerRequest;
use App\Models\Barangay;
use App\Models\Farmer;
use App\Models\SystemLog;
use App\Services\FarmerImportService;
use App\Services\RsbsaNumberGenerator;
use App\Support\DashboardCache;
use App\Support\FarmerRecordsReportExcel;
use App\Support\WorksheetSpreadsheetReader;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FarmerController extends Controller
{
    // List all farmers
    public function index(Request $request)
    {
        $search = $request->input('search');
        $barangay = $request->input('barangay_id');
        $sex = $request->input('sex');
        $duplicate = $request->input('duplicate');
        $showArchived = $request->boolean('archived');

        $farmers = $this->filteredFarmers($request)
            ->orderByRaw('CASE WHEN last_name IS NULL OR TRIM(last_name) = ? THEN 1 ELSE 0 END', [''])
            ->orderBy('last_name', 'asc')
            ->orderBy('first_name', 'asc')
            ->orderBy('id', 'asc')
            ->paginate(15)
            ->withQueryString();

        $barangays = Barangay::orderBy('name')->get();
        $pageIds = $farmers->pluck('id')->map(fn ($id) => (int) $id)->values();

        return view('farmers.index', compact(
            'farmers',
            'barangays',
            'search',
            'barangay',
            'sex',
            'duplicate',
            'showArchived',
            'pageIds'
        ));
    }

    /**
     * Export the selected farmers, all records matching the current filters, or
     * the current filtered result when no rows are selected.
     */
    public function exportExcel(Request $request)
    {
        $request->validate([
            'ids' => ['nullable', 'array', 'max:5000'],
            'ids.*' => ['integer'],
            'select_all_matching' => ['nullable', 'boolean'],
        ]);

        $ids = $this->resolvedBulkIds($request, required: false);

        $query = $this->filteredFarmers($request);
        if ($ids !== null) {
            $query->whereIn('id', $ids);
        }

        $farmers = $query
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('id')
            ->get();

        $binary = app(FarmerRecordsReportExcel::class)->export($farmers);

        $filename = 'farmer-records-'.now()->format('Y-m-d').'.xlsx';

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

    /**
     * Dry-run preview of a farmer import. No records are written.
     */
    public function previewImport(Request $request)
    {
        $request->validate([
            'spreadsheet' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:20480'],
        ]);

        $file = $request->file('spreadsheet');
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());

        try {
            $rows = app(WorksheetSpreadsheetReader::class)
                ->rowsFromPath($file->getRealPath(), $extension);

            $analysis = app(FarmerImportService::class)->analyze($rows);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?: 'The selected file could not be analyzed.';

            return response()->json([
                'ok' => false,
                'message' => $message,
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            $message = $this->spreadsheetReadErrorMessage($e);

            return response()->json([
                'ok' => false,
                'message' => $message,
                'errors' => ['spreadsheet' => [$message]],
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'file_name' => $file->getClientOriginalName(),
            'total_rows' => $analysis['total_rows'],
            'valid_records' => $analysis['valid_records'],
            'invalid_records' => $analysis['invalid_records'],
            'duplicate_rsbsa' => $analysis['duplicate_rsbsa'],
            'invalid_barangays' => $analysis['invalid_barangays'],
            'missing_required_fields' => $analysis['missing_required_fields'],
            'errors' => array_slice($analysis['errors'], 0, 100),
            'errors_total' => count($analysis['errors']),
            'headers' => array_keys($analysis['headers']),
            'header_row' => $analysis['header_row'],
        ]);
    }

    /**
     * Import farmer rows from a CSV or XLSX file. Existing farmer records are
     * never overwritten; duplicate RSBSA numbers are skipped.
     */
    public function importExcel(Request $request): RedirectResponse
    {
        $request->validate([
            'spreadsheet' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:20480'],
        ]);

        $file = $request->file('spreadsheet');
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());

        try {
            $rows = app(WorksheetSpreadsheetReader::class)
                ->rowsFromPath($file->getRealPath(), $extension);

            $result = app(FarmerImportService::class)->import($rows);
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first() ?: 'The selected file could not be imported.';

            return redirect()
                ->route('farmers.index')
                ->with('error', $message);
        } catch (\Throwable $e) {
            return redirect()
                ->route('farmers.index')
                ->with('error', $this->spreadsheetReadErrorMessage($e));
        }

        if ($result['imported'] === 0) {
            $detail = $result['errors'][0] ?? 'No valid farmer rows were found.';

            return redirect()
                ->route('farmers.index')
                ->with('error', 'No farmer records were imported. '.$detail);
        }

        DashboardCache::invalidate();

        $message = $result['imported'].' farmer record(s) imported successfully.';

        if ($result['skipped'] > 0) {
            $message .= ' '.$result['skipped'].' row(s) were skipped.';
        }

        $warning = $result['errors'][0] ?? 'Imported rows are now available in the registry.';

        if (count($result['errors']) > 1) {
            $warning = count($result['errors']).' row(s) were skipped or had issues. '.$result['errors'][0];
        }

        return redirect()
            ->route('farmers.index')
            ->with('success', $message)
            ->with($result['skipped'] > 0 ? 'warning' : 'info', $warning);
    }

    /**
     * Archive or restore the selected farmer records without deleting them.
     */
    public function archiveSelected(Request $request, bool $restore = false): RedirectResponse
    {
        $ids = $this->resolvedBulkIds($request);

        $updated = Farmer::whereIn('id', $ids)
            ->when(
                $restore,
                fn (Builder $query) => $query->whereNotNull('archived_at'),
                fn (Builder $query) => $query->whereNull('archived_at')
            )
            ->update(['archived_at' => $restore ? null : now()]);

        DashboardCache::invalidate();

        $verb = $restore ? 'restored' : 'archived';

        return back()->with(
            $updated > 0 ? 'success' : 'warning',
            $updated.' farmer record(s) '.$verb.'.'
        );
    }

    public function restoreSelected(Request $request): RedirectResponse
    {
        return $this->archiveSelected($request, true);
    }

    /**
     * Move the selected farmers to the Trash using the existing soft-delete
     * mechanism. A single selection keeps the standard Undo toast.
     */
    public function destroySelected(Request $request): RedirectResponse
    {
        $ids = $this->resolvedBulkIds($request);

        $farmers = Farmer::whereIn('id', $ids)->get();

        if ($farmers->isEmpty()) {
            return back()->with('warning', 'No active farmer records were selected.');
        }

        DB::transaction(function () use ($farmers) {
            foreach ($farmers as $farmer) {
                $farmer->delete();
            }
        });

        DashboardCache::invalidate();

        if (class_exists(SystemLog::class)) {
            try {
                SystemLog::withoutGlobalScope('active')->create([
                    'user_id' => $request->user()?->id,
                    'action' => 'bulk_delete',
                    'module' => 'Farmer Records',
                    'description' => $farmers->count().' farmer record(s) moved to Trash via bulk delete.',
                    'ip_address' => $request->ip(),
                ]);
            } catch (\Throwable $e) {
                // Logging must never block the destructive action.
            }
        }

        if ($farmers->count() === 1) {
            $farmer = $farmers->first();

            session()->put('trash_undo', [
                'id' => $farmer->id,
                'name' => $farmer->full_name,
                'token' => Str::random(40),
                'created_at' => now()->timestamp,
            ]);
        }

        return back()->with(
            'info',
            $farmers->count().' farmer record(s) moved to Trash. You can restore them from the Trash for 30 days.'
        );
    }

    /**
     * Resolve explicit ids or the full current filtered result set.
     *
     * @return array<int, int>|null null means "no explicit ids" (export only)
     */
    private function resolvedBulkIds(Request $request, bool $required = true): ?array
    {
        $validated = $request->validate([
            'ids' => [$required && ! $request->boolean('select_all_matching') ? 'required' : 'nullable', 'array', 'max:5000'],
            'ids.*' => ['integer'],
            'select_all_matching' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('select_all_matching')) {
            $ids = $this->filteredFarmers($request)->pluck('id')->map(fn ($id) => (int) $id)->all();

            if ($required && empty($ids)) {
                abort(422, 'No farmer records match the current filters.');
            }

            return $ids;
        }

        $ids = collect($validated['ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($required && empty($ids)) {
            abort(422, 'No farmer records were selected.');
        }

        return $required ? $ids : ($ids ?: null);
    }

    private function spreadsheetReadErrorMessage(\Throwable $e): string
    {
        if ($e instanceof \RuntimeException && trim($e->getMessage()) !== '') {
            return $e->getMessage();
        }

        return 'The selected file could not be read. Please upload a valid CSV, TXT, or XLSX file.';
    }

    private function filteredFarmers(Request $request): Builder
    {
        $search = trim((string) $request->input('search', ''));
        $barangay = $request->input('barangay_id');
        $sex = $request->input('sex');
        $duplicate = $request->input('duplicate');

        return Farmer::with(['barangay', 'latestIntervention'])
            ->when(
                $request->boolean('archived'),
                fn (Builder $query) => $query->whereNotNull('archived_at'),
                fn (Builder $query) => $query->whereNull('archived_at')
            )
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(function (Builder $sub) use ($search) {
                    $sub->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('rsbsa_number', 'like', "%{$search}%");
                });
            })
            ->when($barangay, fn (Builder $query) => $query->where('barangay_id', $barangay))
            ->when($sex, fn (Builder $query) => $query->where('sex', $sex))
            ->when(
                $duplicate !== null && $duplicate !== '',
                fn (Builder $query) => $query->where('is_duplicate', (bool) $duplicate)
            );
    }

    // Show create form
    public function create()
    {
        $barangays = Barangay::orderBy('name')->get();

        return view('farmers.create', compact('barangays'));
    }

    // Generate RSBSA number endpoint
    public function generateRsbsa(Request $request)
    {
        $barangayId = $request->input('barangay_id');
        $rsbsaNumber = RsbsaNumberGenerator::generate($barangayId ? (int) $barangayId : null);

        return response()->json([
            'rsbsa_number' => $rsbsaNumber,
        ]);
    }

    // Store new farmer
    public function store(StoreFarmerRequest $request)
    {
        $data = $request->validated();
        if (! isset($data['farm_location']) && isset($data['farm_address'])) {
            $data['farm_location'] = $data['farm_address'];
        }
        unset($data['farmer_address'], $data['farm_address']);

        // Farmers in Carmen RSBSA Masterlist convention are stored uppercase
        if (isset($data['first_name'])) {
            $data['first_name'] = Str::upper($data['first_name']);
        }
        if (isset($data['middle_name'])) {
            $data['middle_name'] = Str::upper($data['middle_name']);
        }
        if (isset($data['last_name'])) {
            $data['last_name'] = Str::upper($data['last_name']);
        }

        Farmer::create($data);

        DashboardCache::invalidate();

        return redirect()
            ->route('farmers.index')
            ->with('success', 'Farmer record created successfully.');
    }

    // Show farmer profile
    public function show(Farmer $farmer)
    {
        $farmer->load('barangay', 'interventions.agency');

        return view('farmers.show', compact('farmer'));
    }

    // Show edit form
    public function edit(Farmer $farmer)
    {
        $barangays = Barangay::orderBy('name')->get();

        return view('farmers.edit', compact(
            'farmer',
            'barangays'
        ));
    }

    // Update farmer
    public function update(
        UpdateFarmerRequest $request,
        Farmer $farmer
    ) {
        $data = $request->validated();
        if (! isset($data['farm_location']) && isset($data['farm_address'])) {
            $data['farm_location'] = $data['farm_address'];
        }
        unset($data['farmer_address'], $data['farm_address']);

        // Farmers in Carmen RSBSA Masterlist convention are stored uppercase
        if (isset($data['first_name'])) {
            $data['first_name'] = Str::upper($data['first_name']);
        }
        if (isset($data['middle_name'])) {
            $data['middle_name'] = Str::upper($data['middle_name']);
        }
        if (isset($data['last_name'])) {
            $data['last_name'] = Str::upper($data['last_name']);
        }

        $farmer->update($data);

        DashboardCache::invalidate();

        return redirect()
            ->route('farmers.show', $farmer)
            ->with(
                'success',
                'Farmer record updated successfully.'
            );
    }

    // Delete farmer — moves the record to the Trash (soft delete).
    public function destroy(Farmer $farmer)
    {
        $name = $farmer->full_name;

        $farmer->delete();

        DashboardCache::invalidate();

        // Seed the Undo toast shown on the listing: single-use payload, consumed
        // by the POST /trash/undo handler. Expiry merely dismisses the toast —
        // the record stays in the Trash for the full 30 days either way.
        session()->put('trash_undo', [
            'id' => $farmer->id,
            'name' => $name,
            'token' => Str::random(40),
            'created_at' => now()->timestamp,
        ]);

        return redirect()
            ->route('farmers.index')
            ->with(
                'info',
                'Farmer record moved to Trash. You can undo within 10 seconds, or restore it later from the Trash.'
            );
    }

    // Resolve duplicate flag
    public function resolveDuplicate(Farmer $farmer)
    {
        $farmer->update([
            'is_duplicate' => false,
        ]);

        DashboardCache::invalidate();

        return redirect()
            ->back()
            ->with(
                'success',
                'Duplicate flag resolved.'
            );
    }
}
