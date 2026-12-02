<?php

namespace App\Services;

use App\Models\Worksheet;
use App\Models\WorksheetColumn;
use App\Support\WorksheetSpreadsheetReader;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Shared, worksheet-agnostic Excel/CSV import engine.
 *
 * The service understands only the worksheet contract (columns and records),
 * never a program name or a specific worksheet. The same preview and commit
 * paths therefore work for every existing program and for programs created in
 * the future.
 */
final class WorksheetImportService
{
    private const PREVIEW_SAMPLE_ROWS = 5;

    private const MAX_HEADER_SCAN_ROWS = 10;

    private const DATE_HEADERS = '/\b(date|birth|birthdate|dob|petsa|araw)\b/i';

    private const NUMBER_HEADERS = '/\b(area|hectare|hectares|ha|qty|quantity|amount|count|total|weight|price|cost|kg|sacks?)\b/i';

    public function __construct(
        private WorksheetSpreadsheetReader $reader,
        private DuplicateDetectionService $duplicates,
    ) {}

    /**
     * @return array<int, array{name:string, rows:array<int, array<int, string>>}>
     */
    public function sheetsFromPath(string $path, string $extension): array
    {
        return $this->reader->sheetsFromPath($path, $extension);
    }

    /**
     * Build a non-persistent preview of the selected workbook sheet.
     *
     * @param  array<int, string>|null  $mappingInput
     * @param  array<int, string>|null  $typeInput
     * @return array<string, mixed>
     */
    public function preview(
        Worksheet $worksheet,
        string $path,
        string $extension,
        int $sheetIndex,
        string $fileName,
        ?array $mappingInput = null,
        ?array $typeInput = null
    ): array {
        $analysis = $this->analyze(
            $worksheet,
            $path,
            $extension,
            $sheetIndex,
            $fileName,
            $mappingInput,
            $typeInput
        );

        return $this->previewPayload($worksheet, $analysis);
    }

    /**
     * Create columns and records in one transaction. Any failure rolls back
     * both the new column definitions and every record written by this import.
     *
     * @param  array<int, string>|null  $mappingInput
     * @param  array<int, string>|null  $typeInput
     * @return array<string, mixed>
     */
    public function commit(
        Worksheet $worksheet,
        string $path,
        string $extension,
        int $sheetIndex,
        string $fileName,
        ?array $mappingInput = null,
        ?array $typeInput = null
    ): array {
        $analysis = $this->analyze(
            $worksheet,
            $path,
            $extension,
            $sheetIndex,
            $fileName,
            $mappingInput,
            $typeInput
        );

        if (! $analysis['has_targets']) {
            throw ValidationException::withMessages([
                'mapping' => 'Choose at least one header to import or create as a column.',
            ]);
        }

        return DB::transaction(function () use ($worksheet, $analysis) {
            $columns = $worksheet->columns()->lockForUpdate()->get();
            $nextColumnPosition = ((int) $columns->max('position')) + 1;
            $columnIds = [];
            $createdColumns = [];

            foreach ($analysis['mapping'] as $headerIndex => $map) {
                if ($map['action'] === 'ignore') {
                    continue;
                }

                if ($map['action'] === 'existing') {
                    $column = $columns->firstWhere('id', $map['column_id']);

                    if (! $column) {
                        throw ValidationException::withMessages([
                            'mapping' => 'A selected worksheet column no longer exists. Review the mapping and try again.',
                        ]);
                    }

                    $columnIds[$headerIndex] = $column->id;

                    continue;
                }

                $normalized = $this->normalizeHeader($map['column_name']);
                $existing = $columns->first(
                    fn (WorksheetColumn $column) => $this->normalizeHeader($column->name) === $normalized
                );

                if ($existing) {
                    $columnIds[$headerIndex] = $existing->id;

                    continue;
                }

                $column = $worksheet->columns()->create([
                    'name' => $map['column_name'],
                    'type' => $map['type'],
                    'position' => $nextColumnPosition++,
                ]);

                $columns->push($column);
                $columnIds[$headerIndex] = $column->id;
                $createdColumns[] = $column->name;
            }

            if ($columnIds === []) {
                throw ValidationException::withMessages([
                    'mapping' => 'Choose at least one header to import or create as a column.',
                ]);
            }

            $position = ((int) $worksheet->records()->max('position')) + 1;
            $imported = 0;

            foreach ($analysis['data_rows'] as $rowIndex => $row) {
                if (isset($analysis['duplicate_rows'][$rowIndex])) {
                    continue;
                }

                $values = [];

                foreach ($columnIds as $headerIndex => $columnId) {
                    $value = $this->normalizeValue(
                        (string) ($row[$headerIndex] ?? ''),
                        $analysis['mapping'][$headerIndex]['type']
                    );

                    if ($value !== '') {
                        $values[$columnId] = $value;
                    }
                }

                if ($values === []) {
                    continue;
                }

                $record = $worksheet->records()->create(['position' => $position++]);

                foreach ($values as $columnId => $value) {
                    $record->cells()->create([
                        'column_id' => $columnId,
                        'value' => $value,
                    ]);
                }

                $imported++;
            }

            return [
                'file_name' => $analysis['file_name'],
                'sheet' => $analysis['sheet']['name'],
                'program' => $worksheet->program->name,
                'worksheet' => $worksheet->name,
                'imported' => $imported,
                'duplicates' => $analysis['duplicate_count'],
                'skipped_empty' => $analysis['empty_count'],
                'new_columns' => $createdColumns,
                'matched_columns' => $analysis['matched_headers'],
                'unmatched_columns' => $analysis['unmatched_headers'],
                'ignored_headers' => $analysis['ignored_headers'],
            ];
        });
    }

    /**
     * @param  array<int, string>|null  $mappingInput
     * @param  array<int, string>|null  $typeInput
     * @return array<string, mixed>
     */
    private function analyze(
        Worksheet $worksheet,
        string $path,
        string $extension,
        int $sheetIndex,
        string $fileName,
        ?array $mappingInput,
        ?array $typeInput
    ): array {
        $sheets = $this->reader->sheetsFromPath($path, $extension);

        if ($sheets === []) {
            throw new RuntimeException('The workbook does not contain any readable sheets.');
        }

        if (! array_key_exists($sheetIndex, $sheets)) {
            $sheetIndex = 0;
        }

        $sheet = $sheets[$sheetIndex];
        $detected = $this->detectHeaders($sheet['rows']);
        $existingColumns = $worksheet->columns()->get();

        $mapping = $this->resolveMapping(
            $detected['headers'],
            $detected['data_rows'],
            $existingColumns,
            $mappingInput,
            $typeInput
        );

        $hasTargets = collect($mapping)->contains(
            fn (array $map) => in_array($map['action'], ['existing', 'new'], true)
        );

        $duplicateState = $hasTargets
            ? $this->duplicateState($worksheet, $detected['data_rows'], $detected['headers'], $mapping)
            : ['duplicate_rows' => [], 'duplicate_count' => 0, 'empty_count' => count($detected['data_rows'])];

        return [
            'file_name' => $fileName,
            'sheets' => array_map(
                fn (array $sheetItem, int $index) => ['index' => $index, 'name' => $sheetItem['name']],
                $sheets,
                array_keys($sheets)
            ),
            'sheet' => ['index' => $sheetIndex, 'name' => $sheet['name']],
            'header_row' => $detected['header_row'] + 1,
            'headers' => $detected['headers'],
            'data_rows' => $detected['data_rows'],
            'existing_columns' => $existingColumns,
            'mapping' => $mapping,
            'has_targets' => $hasTargets,
            'duplicate_rows' => $duplicateState['duplicate_rows'],
            'duplicate_count' => $duplicateState['duplicate_count'],
            'empty_count' => $duplicateState['empty_count'],
            'matched_headers' => $this->headerLabels($detected['headers'], $mapping, 'existing'),
            'unmatched_headers' => $this->headerLabels($detected['headers'], $mapping, 'not-existing'),
            'ignored_headers' => $this->headerLabels($detected['headers'], $mapping, 'ignore'),
            'new_headers' => $this->headerLabels($detected['headers'], $mapping, 'new'),
        ];
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @return array{header_row:int, headers:array<int, array{index:int, label:string}>, data_rows:array<int, array<int, string>>}
     */
    private function detectHeaders(array $rows): array
    {
        if ($rows === []) {
            throw new RuntimeException('The selected sheet is empty.');
        }

        $headerRow = $this->findHeaderRow($rows);
        $headerCells = $rows[$headerRow];
        $headers = [];

        foreach ($headerCells as $index => $value) {
            $label = $this->cleanHeader((string) $value);

            if ($label === '') {
                continue;
            }

            $headers[] = [
                'index' => (int) $index,
                'label' => $label,
            ];
        }

        if ($headers === []) {
            throw new RuntimeException('The selected sheet does not contain a readable header row.');
        }

        $dataRows = [];

        foreach (array_slice($rows, $headerRow + 1, null, true) as $index => $row) {
            if ($this->rowIsEmpty($row)) {
                continue;
            }

            $dataRows[$index] = $row;
        }

        if ($dataRows === []) {
            throw new RuntimeException('The selected sheet must contain at least one data row.');
        }

        return [
            'header_row' => $headerRow,
            'headers' => $headers,
            'data_rows' => $dataRows,
        ];
    }

    /**
     * Pick the first row that looks like a header. A single-cell title row
     * before a wider header row is skipped, while a genuine one-column sheet
     * still uses its first non-empty row.
     *
     * @param  array<int, array<int, string>>  $rows
     */
    private function findHeaderRow(array $rows): int
    {
        $candidate = null;
        $limit = min(count($rows), self::MAX_HEADER_SCAN_ROWS);

        for ($index = 0; $index < $limit; $index++) {
            $nonEmpty = $this->nonEmptyCount($rows[$index]);

            if ($nonEmpty === 0) {
                continue;
            }

            if ($nonEmpty >= 2) {
                return $index;
            }

            if ($candidate === null) {
                $candidate = $index;
            }
        }

        return $candidate ?? 0;
    }

    /**
     * @param  array<int, array{index:int, label:string}>  $headers
     * @param  array<int, array<int, string>>  $dataRows
     * @param  Collection<int, WorksheetColumn>  $existingColumns
     * @param  array<int, string>|null  $mappingInput
     * @param  array<int, string>|null  $typeInput
     * @return array<int, array<string, mixed>>
     */
    private function resolveMapping(
        array $headers,
        array $dataRows,
        Collection $existingColumns,
        ?array $mappingInput,
        ?array $typeInput
    ): array {
        $exact = [];
        $loose = [];

        foreach ($existingColumns as $column) {
            $key = $this->normalizeHeader($column->name);

            if (! isset($exact[$key])) {
                $exact[$key] = $column;
            }

            $looseKey = $this->looseHeaderKey($column->name);

            if (! isset($loose[$looseKey])) {
                $loose[$looseKey] = $column;
            }
        }

        $mappingInput ??= [];
        $typeInput ??= [];
        $existingNames = $existingColumns
            ->mapWithKeys(fn (WorksheetColumn $column) => [$this->normalizeHeader($column->name) => true])
            ->all();

        $mapping = [];

        foreach ($headers as $header) {
            $index = $header['index'];
            $hasInput = array_key_exists($index, $mappingInput);
            $input = $hasInput ? (string) $mappingInput[$index] : null;
            $autoColumn = $exact[$this->normalizeHeader($header['label'])]
                ?? $loose[$this->looseHeaderKey($header['label'])]
                ?? null;

            $action = 'ignore';
            $column = null;
            $columnName = null;
            $type = 'text';

            if ($hasInput && $input === 'new') {
                $action = 'new';
            } elseif ($hasInput && $input === 'ignore') {
                $action = 'ignore';
            } elseif ($hasInput && preg_match('/^(?:existing:)?(\d+)$/', $input, $matches)) {
                $column = $existingColumns->firstWhere('id', (int) $matches[1]);

                if ($column) {
                    $action = 'existing';
                }
            } else {
                if ($autoColumn) {
                    $action = 'existing';
                    $column = $autoColumn;
                } elseif ($existingColumns->isEmpty()) {
                    $action = 'new';
                }
            }

            if ($action === 'new') {
                // Never create a second definition with the same normalized
                // name. Re-use the matching existing column instead.
                $duplicate = $existingColumns->first(
                    fn (WorksheetColumn $item) => $this->normalizeHeader($item->name) === $this->normalizeHeader($header['label'])
                );

                if ($duplicate) {
                    $action = 'existing';
                    $column = $duplicate;
                } else {
                    $columnName = $this->uniqueColumnName($header['label'], $existingNames);
                    $existingNames[$this->normalizeHeader($columnName)] = true;
                    $type = $this->resolveType(
                        $header['label'],
                        $this->sampleValues($dataRows, $index),
                        (string) ($typeInput[$index] ?? '')
                    );
                }
            }

            $mapping[$index] = [
                'header_index' => $index,
                'header' => $header['label'],
                'action' => $action,
                'column_id' => $column?->id,
                'column_name' => $action === 'new' ? $columnName : ($column?->name ?? $header['label']),
                'type' => $action === 'existing' ? ($column?->type ?? 'text') : $type,
                'auto_matched' => $autoColumn !== null,
            ];
        }

        return $mapping;
    }

    /**
     * @param  array<int, array<int, string>>  $dataRows
     * @param  array<int, array{index:int, label:string}>  $headers
     * @param  array<int, array<string, mixed>>  $mapping
     * @return array{duplicate_rows:array<int, bool>, duplicate_count:int, empty_count:int}
     */
    private function duplicateState(Worksheet $worksheet, array $dataRows, array $headers, array $mapping): array
    {
        $signatureHeaders = array_values(array_filter(
            $headers,
            fn (array $header) => in_array($mapping[$header['index']]['action'], ['existing', 'new'], true)
        ));

        $existingTargets = array_values(array_filter(
            $signatureHeaders,
            fn (array $header) => $mapping[$header['index']]['action'] === 'existing'
        ));

        $useHeaders = $existingTargets !== [] ? $existingTargets : $signatureHeaders;
        $signatureKeys = [];

        foreach ($useHeaders as $header) {
            $signatureKeys[$header['index']] = $this->signatureKey($mapping[$header['index']]);
        }

        $existingSignatures = $this->existingSignatures($worksheet, $mapping, $signatureKeys);

        $seen = [];
        $duplicateRows = [];
        $duplicateCount = 0;
        $emptyCount = 0;

        foreach ($dataRows as $rowIndex => $row) {
            $signature = $this->rowSignature($row, $useHeaders, $signatureKeys, $mapping);

            if ($signature === '') {
                $emptyCount++;

                continue;
            }

            if (isset($existingSignatures[$signature]) || isset($seen[$signature])) {
                $duplicateRows[$rowIndex] = true;
                $duplicateCount++;

                continue;
            }

            $seen[$signature] = true;
        }

        return [
            'duplicate_rows' => $duplicateRows,
            'duplicate_count' => $duplicateCount,
            'empty_count' => $emptyCount,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $mapping
     * @param  array<int, string>  $signatureKeys
     * @return array<string, true>
     */
    private function existingSignatures(Worksheet $worksheet, array $mapping, array $signatureKeys): array
    {
        if ($signatureKeys === []) {
            return [];
        }

        $columnIds = [];

        foreach (array_keys($signatureKeys) as $headerIndex) {
            $columnId = $mapping[$headerIndex]['column_id'] ?? null;

            if ($columnId !== null) {
                $columnIds[] = $columnId;
            }
        }

        $columnIds = array_values(array_unique($columnIds));

        if ($columnIds === []) {
            return [];
        }

        $signatures = [];

        $worksheet->records()
            ->with(['cells' => fn ($query) => $query->whereIn('column_id', $columnIds)])
            ->cursor()
            ->each(function ($record) use ($mapping, $signatureKeys, &$signatures) {
                $values = $record->cells->pluck('value', 'column_id')->all();
                $parts = [];

                foreach ($signatureKeys as $headerIndex => $key) {
                    $columnId = $mapping[$headerIndex]['column_id'] ?? null;
                    $parts[] = $this->normalizeComparable((string) ($values[$columnId] ?? ''));
                }

                $signature = implode("\x1F", $parts);

                if (trim($signature) !== '') {
                    $signatures[$signature] = true;
                }
            });

        return $signatures;
    }

    /**
     * @param  array<int, string>  $row
     * @param  array<int, array{index:int, label:string}>  $headers
     * @param  array<int, string>  $signatureKeys
     * @param  array<int, array<string, mixed>>  $mapping
     */
    private function rowSignature(array $row, array $headers, array $signatureKeys, array $mapping): string
    {
        $parts = [];

        foreach ($headers as $header) {
            $index = $header['index'];
            $type = $mapping[$index]['type'] ?? 'text';
            $parts[] = $this->normalizeComparable(
                $this->normalizeValue((string) ($row[$index] ?? ''), $type)
            );
        }

        $signature = implode("\x1F", $parts);

        return trim(str_replace("\x1F", '', $signature)) === '' ? '' : $signature;
    }

    /**
     * @param  array<string, mixed>  $map
     */
    private function signatureKey(array $map): string
    {
        return $map['action'] === 'existing'
            ? 'column:'.$map['column_id']
            : 'new:'.$map['header_index'];
    }

    /**
     * @param  array<int, array<int, string>>  $dataRows
     * @return array<int, string>
     */
    private function sampleValues(array $dataRows, int $headerIndex, int $limit = 10): array
    {
        $values = [];

        foreach ($dataRows as $row) {
            $value = trim((string) ($row[$headerIndex] ?? ''));

            if ($value !== '') {
                $values[] = $value;
            }

            if (count($values) >= $limit) {
                break;
            }
        }

        return $values;
    }

    /**
     * @param  array<int, string>  $samples
     */
    private function resolveType(string $header, array $samples, string $requested): string
    {
        if (in_array($requested, WorksheetColumn::TYPES, true)) {
            return $requested;
        }

        $nonEmpty = array_values(array_filter($samples, static fn (string $value) => $value !== ''));

        if ($nonEmpty === []) {
            return 'text';
        }

        $hasTextDate = collect($nonEmpty)->every(
            fn (string $value) => ! is_numeric($value) && $this->looksLikeDate($value)
        );

        if (preg_match(self::DATE_HEADERS, $header) || $hasTextDate) {
            return 'date';
        }

        $hasLeadingZero = collect($nonEmpty)->contains(
            fn (string $value) => strlen($value) > 1 && $value[0] === '0' && is_numeric($value)
        );

        if (! $hasLeadingZero
            && preg_match(self::NUMBER_HEADERS, $header)
            && collect($nonEmpty)->every(fn (string $value) => is_numeric(str_replace(',', '', $value)))) {
            return 'number';
        }

        return 'text';
    }

    private function looksLikeDate(string $value): bool
    {
        if (is_numeric($value)) {
            $number = (float) $value;

            return $number >= 1 && $number <= 100000;
        }

        return (bool) preg_match(
            '/^\d{4}-\d{1,2}-\d{1,2}$|^\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4}$|^\d{1,2}\s+[A-Za-z]{3,9}\s+\d{2,4}$|^[A-Za-z]{3,9}\s+\d{1,2},?\s+\d{2,4}$/',
            $value
        );
    }

    private function normalizeValue(string $value, string $type): string
    {
        $value = trim($value);

        if ($value === '' || $type !== 'date') {
            return $value;
        }

        if (is_numeric($value)) {
            $serial = (float) $value;

            // Excel stores dates as day serials. Only convert plausible dates
            // so ordinary numeric text in a date column is left untouched.
            if ($serial < 1 || $serial > 100000) {
                return $value;
            }

            return gmdate('Y-m-d', (int) round(($serial - 25569) * 86400));
        }

        if (! $this->looksLikeDate($value)) {
            return $value;
        }

        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable $e) {
            return $value;
        }
    }

    private function normalizeComparable(string $value): string
    {
        return $this->duplicates->normalize($value);
    }

    private function cleanHeader(string $value): string
    {
        $value = str_replace(["\xc2\xa0", "\u{00A0}"], ' ', $value);
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);

        return $value;
    }

    private function normalizeHeader(string $value): string
    {
        return mb_strtolower($this->cleanHeader($value));
    }

    private function looseHeaderKey(string $value): string
    {
        return preg_replace('/[^a-z0-9]+/', '', $this->normalizeHeader($value)) ?? '';
    }

    /**
     * @param  array<string, true>  $taken
     */
    private function uniqueColumnName(string $name, array $taken): string
    {
        $base = $this->cleanHeader($name) ?: 'Column';
        $base = mb_substr($base, 0, 150);

        if (! isset($taken[$this->normalizeHeader($base)])) {
            return $base;
        }

        $suffix = 2;

        do {
            $suffixText = ' ('.$suffix.')';
            $candidate = mb_substr($base, 0, 150 - strlen($suffixText)).$suffixText;
            $suffix++;
        } while (isset($taken[$this->normalizeHeader($candidate)]));

        return $candidate;
    }

    /**
     * @param  array<int, array{index:int, label:string}>  $headers
     * @param  array<int, array<string, mixed>>  $mapping
     */
    private function headerLabels(array $headers, array $mapping, string $action): array
    {
        $labels = [];

        foreach ($headers as $header) {
            $map = $mapping[$header['index']];

            $matches = match ($action) {
                'existing' => $map['action'] === 'existing',
                'new' => $map['action'] === 'new',
                'ignore' => $map['action'] === 'ignore',
                'not-existing' => $map['action'] !== 'existing',
                default => false,
            };

            if ($matches) {
                $labels[] = $header['label'];
            }
        }

        return $labels;
    }

    /**
     * @param  array<string, mixed>  $analysis
     * @return array<string, mixed>
     */
    private function previewPayload(Worksheet $worksheet, array $analysis): array
    {
        $headers = [];

        foreach ($analysis['headers'] as $header) {
            $map = $analysis['mapping'][$header['index']];
            $samples = $this->sampleValues($analysis['data_rows'], $header['index'], self::PREVIEW_SAMPLE_ROWS);

            $headers[] = [
                'index' => $header['index'],
                'label' => $header['label'],
                'samples' => $samples,
                'mapping' => $map,
            ];
        }

        $sampleRecords = [];

        foreach (array_slice($analysis['data_rows'], 0, self::PREVIEW_SAMPLE_ROWS, true) as $row) {
            $sample = [];

            foreach ($analysis['headers'] as $header) {
                $sample[] = (string) ($row[$header['index']] ?? '');
            }

            $sampleRecords[] = $sample;
        }

        return [
            'file_name' => $analysis['file_name'],
            'program' => [
                'id' => $worksheet->program_id,
                'name' => $worksheet->program->name,
            ],
            'worksheet' => [
                'id' => $worksheet->id,
                'name' => $worksheet->name,
            ],
            'sheets' => $analysis['sheets'],
            'sheet' => $analysis['sheet'],
            'header_row' => $analysis['header_row'],
            'headers' => $headers,
            'existing_columns' => $analysis['existing_columns']->map(fn (WorksheetColumn $column) => [
                'id' => $column->id,
                'name' => $column->name,
                'type' => $column->type,
            ])->values()->all(),
            'matched_headers' => $analysis['matched_headers'],
            'unmatched_headers' => $analysis['unmatched_headers'],
            'ignored_headers' => $analysis['ignored_headers'],
            'new_headers' => $analysis['new_headers'],
            'counts' => [
                'total_records' => count($analysis['data_rows']),
                'duplicates' => $analysis['duplicate_count'],
                'empty_rows' => $analysis['empty_count'],
                'importable' => count($analysis['data_rows']) - $analysis['duplicate_count'] - $analysis['empty_count'],
                'headers' => count($analysis['headers']),
                'matched' => count($analysis['matched_headers']),
                'unmatched' => count($analysis['unmatched_headers']),
                'new_columns' => count($analysis['new_headers']),
            ],
            'sample_records' => $sampleRecords,
            'worksheet_has_columns' => $analysis['existing_columns']->isNotEmpty(),
        ];
    }

    /**
     * @param  array<int, string>  $row
     */
    private function rowIsEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, string>  $row
     */
    private function nonEmptyCount(array $row): int
    {
        return count(array_filter($row, static fn ($value) => trim((string) $value) !== ''));
    }
}
