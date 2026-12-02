<?php

namespace App\Http\Controllers;

use App\Http\Requests\ImportWorksheetRequest;
use App\Models\Worksheet;
use App\Services\WorksheetImportService;
use App\Support\DashboardCache;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WorksheetImportController extends Controller
{
    private const SESSION_PREFIX = 'worksheet_import_';

    private const STORAGE_DIRECTORY = 'worksheet-imports';

    public function __construct(
        private WorksheetImportService $imports
    ) {}

    public function store(ImportWorksheetRequest $request, Worksheet $worksheet)
    {
        if ($worksheet->isArchived()) {
            return back()->with('error', 'Restore the worksheet before importing records.');
        }

        $file = $request->file('spreadsheet');
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());

        if (! in_array($extension, ['csv', 'txt', 'xlsx'], true)) {
            return back()->with('error', 'Upload a CSV, TXT, or XLSX spreadsheet.');
        }

        try {
            $this->imports->sheetsFromPath($file->getRealPath(), $extension);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        $token = Str::random(40);
        $path = $file->storeAs(self::STORAGE_DIRECTORY, $token.'.'.$extension, 'local');

        if (! $path) {
            return back()->with('error', 'The spreadsheet could not be stored for preview.');
        }

        $request->session()->put(self::SESSION_PREFIX.$token, [
            'user_id' => $request->user()->id,
            'worksheet_id' => $worksheet->id,
            'path' => $path,
            'extension' => $extension,
            'file_name' => $file->getClientOriginalName(),
        ]);

        return redirect()->route('worksheets.import.preview', $token);
    }

    public function show(Request $request, string $token)
    {
        $meta = $this->metadata($request, $token);

        if (! is_array($meta)) {
            return $this->expired($meta);
        }

        $worksheet = Worksheet::find($meta['worksheet_id']);

        if (! $worksheet) {
            $this->cleanup($request, $token, $meta);

            return $this->expired();
        }

        $path = Storage::disk('local')->path($meta['path']);

        try {
            $sheets = $this->imports->sheetsFromPath($path, $meta['extension']);
        } catch (\Throwable $e) {
            $this->cleanup($request, $token, $meta);

            return redirect()
                ->route('programs.show', [
                    'program' => $worksheet->program_id,
                    'worksheet' => $worksheet->id,
                ])
                ->with('error', $e->getMessage());
        }

        $sheetIndex = max(0, (int) $request->query('sheet', 0));

        if (! array_key_exists($sheetIndex, $sheets)) {
            $sheetIndex = 0;
        }

        $mapping = $request->query('mapping');
        $typeInput = $request->query('type');

        try {
            $preview = $this->imports->preview(
                $worksheet,
                $path,
                $meta['extension'],
                $sheetIndex,
                $meta['file_name'],
                is_array($mapping) ? $mapping : null,
                is_array($typeInput) ? $typeInput : null
            );
        } catch (\Throwable $e) {
            return view('worksheets.import-preview', [
                'worksheet' => $worksheet,
                'token' => $token,
                'file_name' => $meta['file_name'],
                'sheets' => $this->sheetList($sheets),
                'sheet' => ['index' => $sheetIndex, 'name' => $sheets[$sheetIndex]['name'] ?? ''],
                'preview' => null,
                'error' => $e->getMessage(),
            ]);
        }

        return view('worksheets.import-preview', [
            'worksheet' => $worksheet,
            'token' => $token,
            'file_name' => $meta['file_name'],
            'sheets' => $preview['sheets'],
            'sheet' => $preview['sheet'],
            'preview' => $preview,
            'error' => null,
        ]);
    }

    public function commit(Request $request, string $token)
    {
        $meta = $this->metadata($request, $token);

        if (! is_array($meta)) {
            return $this->expired($meta);
        }

        $worksheet = Worksheet::find($meta['worksheet_id']);

        if (! $worksheet) {
            $this->cleanup($request, $token, $meta);

            return $this->expired();
        }

        if ($worksheet->isArchived()) {
            return redirect()
                ->route('programs.show', $worksheet->program_id)
                ->with('error', 'Restore the worksheet before importing records.');
        }

        $validated = $request->validate([
            'sheet' => ['nullable', 'integer', 'min:0'],
            'mapping' => ['nullable', 'array'],
            'mapping.*' => ['nullable', 'string', 'max:50'],
            'type' => ['nullable', 'array'],
            'type.*' => ['nullable', 'in:text,number,date'],
        ]);

        $sheetIndex = (int) ($validated['sheet'] ?? 0);
        $mapping = $validated['mapping'] ?? null;
        $typeInput = $validated['type'] ?? null;
        $path = Storage::disk('local')->path($meta['path']);

        try {
            $summary = $this->imports->commit(
                $worksheet,
                $path,
                $meta['extension'],
                $sheetIndex,
                $meta['file_name'],
                $mapping,
                $typeInput
            );
        } catch (ValidationException $e) {
            return redirect()
                ->route('worksheets.import.preview', [
                    'token' => $token,
                    'sheet' => $sheetIndex,
                    'mapping' => $mapping,
                    'type' => $typeInput,
                ])
                ->withErrors($e->errors())
                ->withInput();
        } catch (\Throwable $e) {
            return redirect()
                ->route('worksheets.import.preview', ['token' => $token, 'sheet' => $sheetIndex])
                ->with('error', $e->getMessage());
        }

        $this->cleanup($request, $token, $meta);
        DashboardCache::invalidate();

        $redirect = redirect()
            ->route('programs.show', [
                'program' => $worksheet->program_id,
                'worksheet' => $worksheet->id,
            ])
            ->with('success', $summary['imported'].' record(s) imported into '.$worksheet->name.'.');

        $warnings = [];

        if ($summary['duplicates'] > 0) {
            $warnings[] = $summary['duplicates'].' duplicate record(s) were skipped.';
        }

        if ($summary['new_columns'] !== []) {
            $warnings[] = 'New column(s) created: '.implode(', ', $summary['new_columns']).'.';
        }

        if ($warnings !== []) {
            $redirect->with('warning', implode(' ', $warnings));
        }

        return $redirect;
    }

    public function destroy(Request $request, string $token)
    {
        $meta = $this->metadata($request, $token);

        if (! is_array($meta)) {
            return $this->expired($meta);
        }

        $worksheet = Worksheet::find($meta['worksheet_id']);
        $this->cleanup($request, $token, $meta);

        $redirect = $worksheet
            ? route('programs.show', [
                'program' => $worksheet->program_id,
                'worksheet' => $worksheet->id,
            ])
            : route('programs.index');

        return redirect($redirect)
            ->with('success', 'Import preview discarded. No records were imported.');
    }

    private function expired(?array $meta = null)
    {
        $worksheet = isset($meta['worksheet_id'])
            ? Worksheet::find($meta['worksheet_id'])
            : null;

        $redirect = $worksheet
            ? route('programs.show', [
                'program' => $worksheet->program_id,
                'worksheet' => $worksheet->id,
            ])
            : route('programs.index');

        return redirect($redirect)
            ->with('error', 'That import preview has expired. Please upload the file again.');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function metadata(Request $request, string $token): ?array
    {
        $meta = $request->session()->get(self::SESSION_PREFIX.$token);

        if (! is_array($meta) || ($meta['user_id'] ?? null) !== $request->user()->id) {
            return null;
        }

        return $meta;
    }

    private function cleanup(Request $request, string $token, array $meta): void
    {
        if (isset($meta['path'])) {
            Storage::disk('local')->delete($meta['path']);
        }

        $request->session()->forget(self::SESSION_PREFIX.$token);
    }

    /**
     * @param  array<int, array{name:string, rows:array<int, array<int, string>>}>  $sheets
     * @return array<int, array{index:int, name:string}>
     */
    private function sheetList(array $sheets): array
    {
        return array_map(
            fn (array $sheet, int $index) => ['index' => $index, 'name' => $sheet['name']],
            $sheets,
            array_keys($sheets)
        );
    }
}
