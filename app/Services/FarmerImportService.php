<?php

namespace App\Services;

use App\Models\Farmer;
use App\Services\Import\BarangayResolver;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FarmerImportService
{
    /**
     * Header labels accepted by the importer. Labels are matched after
     * normalization (case-insensitive, whitespace-tolerant).
     *
     * @var array<string, array<int, string>>
     */
    private const HEADER_ALIASES = [
        'first_name' => ['first name', 'firstname', 'first', 'given name'],
        'middle_name' => ['middle name', 'middlename', 'middle', 'middle initial'],
        'last_name' => ['last name', 'lastname', 'last', 'surname', 'family name'],
        'suffix' => ['suffix', 'extension', 'ext name'],
        'rsbsa_number' => [
            'rsbsa number',
            'rsbsa no',
            'rsbsa',
            'rsbsa id',
            'system generated rsbsa number',
            'system generated rsbsa no',
        ],
        'sex' => ['sex', 'gender'],
        'birthdate' => ['birthdate', 'birth date', 'date of birth', 'dob', 'birthday'],
        'contact_number' => ['contact number', 'contact no', 'contact', 'mobile', 'mobile number', 'phone'],
        'barangay' => [
            'barangay',
            'farmer address',
            'farmer address 1',
            'address',
            'farmer barangay',
        ],
        'farm_location' => ['farm address', 'farm address 1', 'farm location', 'farm', 'location'],
        'farm_area' => ['farm area', 'farm area ha', 'farm area hectares', 'area', 'hectares', 'ha'],
        'geotag' => ['geotag', 'geo tag', 'coordinates'],
        'fca' => ['fca', 'name of fca'],
        'is_4ps' => ['4ps', 'is 4ps', 'four ps', '4 ps'],
        'is_ip' => ['ip', 'is ip', 'indigenous people'],
        'is_arb' => ['arb', 'is arb', 'agrarian reform beneficiary'],
        'is_pwd' => ['pwd', 'is pwd', 'person with disability'],
        'is_sc' => ['sc', 'is sc', 'senior citizen'],
    ];

    /**
     * @var array<string, int>
     */
    private array $headerLookup = [];

    public function __construct(
        private ?BarangayResolver $barangayResolver = null
    ) {
        $this->barangayResolver ??= new BarangayResolver;
        $this->headerLookup = $this->buildHeaderLookup();
    }

    /**
     * Dry-run: analyze rows without writing any records.
     *
     * @param  array<int, array<int, string>>  $rows
     * @return array{
     *   total_rows:int,
     *   valid_records:int,
     *   invalid_records:int,
     *   duplicate_rsbsa:int,
     *   invalid_barangays:array<int, array{row:int, value:string, status:string}>,
     *   missing_required_fields:array<int, array{row:int, fields:array<int, string>}>,
     *   errors:array<int, string>,
     *   headers:array<string, int>,
     *   header_row:int|null
     * }
     */
    public function analyze(array $rows): array
    {
        [$headerIndex, $headers] = $this->detectHeaders($rows);

        if ($headerIndex === null) {
            throw ValidationException::withMessages([
                'spreadsheet' => 'No recognisable farmer headers were found. Include at least First Name and Last Name columns.',
            ]);
        }

        $totalRows = 0;
        $validRecords = 0;
        $invalidRecords = 0;
        $duplicateRsbsa = 0;
        $invalidBarangays = [];
        $missingRequiredFields = [];
        $errors = [];
        $seenRsbsa = [];

        $dataRows = array_slice($rows, $headerIndex + 1);

        foreach ($dataRows as $offset => $row) {
            $rowNumber = $headerIndex + $offset + 2;

            if ($this->rowIsBlank($row)) {
                continue;
            }

            $totalRows++;
            $result = $this->evaluateRow($headers, $row, $rowNumber, $seenRsbsa);

            if ($result['valid']) {
                $validRecords++;
                if (($result['payload']['rsbsa_number'] ?? null) !== null) {
                    $seenRsbsa[$result['payload']['rsbsa_number']] = true;
                }

                continue;
            }

            $invalidRecords++;

            if ($result['duplicate_rsbsa']) {
                $duplicateRsbsa++;
            }

            if ($result['invalid_barangay'] !== null) {
                $invalidBarangays[] = $result['invalid_barangay'];
            }

            if ($result['missing_fields'] !== []) {
                $missingRequiredFields[] = [
                    'row' => $rowNumber,
                    'fields' => $result['missing_fields'],
                ];
            }

            foreach ($result['errors'] as $error) {
                $errors[] = $error;
            }
        }

        return [
            'total_rows' => $totalRows,
            'valid_records' => $validRecords,
            'invalid_records' => $invalidRecords,
            'duplicate_rsbsa' => $duplicateRsbsa,
            'invalid_barangays' => $invalidBarangays,
            'missing_required_fields' => $missingRequiredFields,
            'errors' => $errors,
            'headers' => $headers,
            'header_row' => $headerIndex + 1,
        ];
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @return array{imported:int, skipped:int, errors:array<int, string>, analysis:array<string, mixed>}
     */
    public function import(array $rows): array
    {
        [$headerIndex, $headers] = $this->detectHeaders($rows);

        if ($headerIndex === null) {
            throw ValidationException::withMessages([
                'spreadsheet' => 'No recognisable farmer headers were found. Include at least First Name and Last Name columns.',
            ]);
        }

        $imported = 0;
        $skipped = 0;
        $errors = [];
        $seenRsbsa = [];
        $totalRows = 0;

        DB::transaction(function () use (
            $rows,
            $headerIndex,
            $headers,
            &$imported,
            &$skipped,
            &$errors,
            &$seenRsbsa,
            &$totalRows
        ) {
            $dataRows = array_slice($rows, $headerIndex + 1);

            foreach ($dataRows as $offset => $row) {
                $rowNumber = $headerIndex + $offset + 2;

                if ($this->rowIsBlank($row)) {
                    continue;
                }

                $totalRows++;
                $result = $this->evaluateRow($headers, $row, $rowNumber, $seenRsbsa);

                if (! $result['valid']) {
                    $skipped++;
                    foreach ($result['errors'] as $error) {
                        $errors[] = $error;
                    }

                    continue;
                }

                Farmer::create($result['payload']);

                $rsbsa = $result['payload']['rsbsa_number'] ?? null;
                if ($rsbsa !== null) {
                    $seenRsbsa[$rsbsa] = true;
                }

                $imported++;
            }
        });

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'errors' => $errors,
            'analysis' => [
                'total_rows' => $totalRows,
                'valid_records' => $imported,
                'invalid_records' => $skipped,
            ],
        ];
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @return array{0: ?int, 1: array<string, int>}
     */
    private function detectHeaders(array $rows): array
    {
        $bestIndex = null;
        $bestHeaders = [];

        foreach (array_slice($rows, 0, 20, true) as $index => $row) {
            $headers = $this->mapHeaders($row);
            $score = count($headers);

            $hasName = isset($headers['first_name'], $headers['last_name']);
            $better = $bestIndex === null
                || ($hasName && ! isset($bestHeaders['first_name'], $bestHeaders['last_name']))
                || ($hasName === isset($bestHeaders['first_name'], $bestHeaders['last_name']) && $score > count($bestHeaders));

            if ($score >= 2 && $better) {
                $bestIndex = (int) $index;
                $bestHeaders = $headers;
            }
        }

        if ($bestIndex === null) {
            return [null, []];
        }

        // The official DA masterlist splits its header over two rows: the main
        // labels sit above a second row containing First / Middle / Last. Merge
        // both neighbours so either style can be imported.
        foreach ([$bestIndex - 1, $bestIndex + 1] as $neighbour) {
            if (! array_key_exists($neighbour, $rows)) {
                continue;
            }

            foreach ($this->mapHeaders($rows[$neighbour]) as $key => $column) {
                $bestHeaders[$key] ??= $column;
            }
        }

        if (! isset($bestHeaders['first_name'], $bestHeaders['last_name'])) {
            return [null, []];
        }

        return [$bestIndex, $bestHeaders];
    }

    /**
     * @param  array<int, string>  $row
     * @return array<string, int>
     */
    private function mapHeaders(array $row): array
    {
        $mapped = [];

        foreach ($row as $column => $value) {
            $label = $this->normalizeLabel((string) $value);

            if ($label !== '' && isset($this->headerLookup[$label]) && ! isset($mapped[$this->headerLookup[$label]])) {
                $mapped[$this->headerLookup[$label]] = (int) $column;
            }
        }

        return $mapped;
    }

    /**
     * @param  array<string, int>  $headers
     * @param  array<int, string>  $row
     * @param  int  $rowNumber
     * @param  array<string, bool>  $seenRsbsa
     * @return array{
     *   valid:bool,
     *   payload:array<string,mixed>|null,
     *   errors:array<int,string>,
     *   invalid_barangay:array{row:int,value:string,status:string}|null,
     *   missing_fields:array<int,string>,
     *   duplicate_rsbsa:bool
     * }
     */
    private function evaluateRow(array $headers, array $row, int $rowNumber, array $seenRsbsa): array
    {
        $errors = [];
        $missingFields = [];

        $firstName = Str::upper($this->value($headers, $row, 'first_name'));
        $lastName = Str::upper($this->value($headers, $row, 'last_name'));
        $barangayValue = $this->value($headers, $row, 'barangay');

        if ($firstName === '') {
            $missingFields[] = 'FIRST NAME';
        }

        if ($lastName === '') {
            $missingFields[] = 'LAST NAME';
        }

        $barangayResolution = $this->resolveBarangay($barangayValue);
        $invalidBarangay = null;

        if ($barangayResolution['status'] !== 'resolved') {
            $missingFields[] = $barangayValue === '' ? 'FARMER ADDRESS 1' : 'FARMER ADDRESS 1 (valid barangay)';
            $invalidBarangay = [
                'row' => $rowNumber,
                'value' => $barangayValue,
                'status' => $barangayResolution['status'],
            ];
            $display = $barangayValue !== '' ? $barangayValue : '(empty)';
            $errors[] = "Row {$rowNumber}: invalid barangay \"{$display}\" ({$barangayResolution['status']}).";
        }

        if ($missingFields !== []) {
            $uniqueMissing = array_values(array_unique($missingFields));
            if ($firstName === '' || $lastName === '' || $barangayResolution['status'] !== 'resolved') {
                $errors[] = "Row {$rowNumber}: missing required field(s): ".implode(', ', $uniqueMissing).'.';
            }
        }

        $rsbsa = $this->value($headers, $row, 'rsbsa_number');
        $duplicateRsbsa = false;

        if ($rsbsa !== '' && (isset($seenRsbsa[$rsbsa]) || Farmer::withTrashed()->where('rsbsa_number', $rsbsa)->exists())) {
            $duplicateRsbsa = true;
            $errors[] = "Row {$rowNumber}: RSBSA number {$rsbsa} already exists.";
        }

        $valid = $firstName !== ''
            && $lastName !== ''
            && $barangayResolution['status'] === 'resolved'
            && ! $duplicateRsbsa;

        $payload = null;

        if ($valid) {
            $middleName = Str::upper($this->value($headers, $row, 'middle_name'));
            $suffix = Str::upper($this->value($headers, $row, 'suffix'));
            $farmArea = str_replace(',', '', $this->value($headers, $row, 'farm_area'));

            $payload = array_filter([
                'first_name' => $firstName,
                'middle_name' => $middleName !== '' ? $middleName : null,
                'last_name' => $lastName,
                'suffix' => $suffix !== '' ? $suffix : null,
                'rsbsa_number' => $rsbsa !== '' ? $rsbsa : null,
                'sex' => $this->normaliseSex($this->value($headers, $row, 'sex')),
                'birthdate' => $this->normaliseDate($this->value($headers, $row, 'birthdate')),
                'contact_number' => $this->nullable($this->value($headers, $row, 'contact_number')),
                'barangay_id' => $barangayResolution['barangay_id'],
                'farm_location' => $this->nullable($this->value($headers, $row, 'farm_location')),
                'farm_area' => $farmArea !== '' && is_numeric($farmArea) ? (float) $farmArea : null,
                'geotag' => $this->nullable($this->value($headers, $row, 'geotag')),
                'fca' => $this->nullable($this->value($headers, $row, 'fca')),
                'is_4ps' => $this->boolean($this->value($headers, $row, 'is_4ps')),
                'is_ip' => $this->boolean($this->value($headers, $row, 'is_ip')),
                'is_arb' => $this->boolean($this->value($headers, $row, 'is_arb')),
                'is_pwd' => $this->boolean($this->value($headers, $row, 'is_pwd')),
                'is_sc' => $this->boolean($this->value($headers, $row, 'is_sc')),
                'rsbsa_status' => $rsbsa !== '' ? 'unverified' : 'unverified',
                'profile_status' => 'complete',
            ], static fn ($value) => $value !== null);
        }

        return [
            'valid' => $valid,
            'payload' => $payload,
            'errors' => array_values(array_unique($errors)),
            'invalid_barangay' => $invalidBarangay,
            'missing_fields' => array_values(array_unique($missingFields)),
            'duplicate_rsbsa' => $duplicateRsbsa,
        ];
    }

    /**
     * @return array<string, int|string>
     */
    private function buildHeaderLookup(): array
    {
        $lookup = [];

        foreach (self::HEADER_ALIASES as $key => $aliases) {
            foreach ($aliases as $alias) {
                $lookup[$this->normalizeLabel($alias)] = $key;
            }
        }

        return $lookup;
    }

    /**
     * @return array{status:string, barangay_id:?int, name:?string, matched:?string}
     */
    private function resolveBarangay(string $raw): array
    {
        $resolution = $this->barangayResolver->resolve($raw);

        if ($resolution['status'] === 'resolved') {
            return $resolution;
        }

        // Preserve existing behavior: allow verified aliases for known Carmen
        // barangay spellings, but never auto-map review/unknown values.
        $normalized = $this->normalizeLabel($raw);
        $aliases = (array) config('rice.barangays.aliases', []);

        if ($normalized !== '' && isset($aliases[$normalized])) {
            $resolution = $this->barangayResolver->resolve((string) $aliases[$normalized]);
        }

        return $resolution;
    }

    /**
     * @param  array<string, int>  $headers
     * @param  array<int, string>  $row
     */
    private function value(array $headers, array $row, string $key): string
    {
        $column = $headers[$key] ?? null;

        if ($column === null) {
            return '';
        }

        return trim((string) ($row[$column] ?? ''));
    }

    private function normalizeLabel(string $value): string
    {
        $value = Str::lower(trim($value));
        $value = str_replace(['.', '_', '-', '/'], ' ', $value);
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;

        return trim($value);
    }

    private function barangayKey(string $name): string
    {
        return Str::lower(trim(preg_replace('/\s+/', ' ', $name) ?? $name));
    }

    private function normaliseSex(string $value): ?string
    {
        return match (Str::lower(trim($value))) {
            'm', 'male' => 'Male',
            'f', 'female' => 'Female',
            default => null,
        };
    }

    private function normaliseDate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return Carbon::create(1899, 12, 30, 0, 0, 0, 'UTC')
                ->addDays((int) $value)
                ->toDateString();
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    private function boolean(string $value): bool
    {
        return in_array(
            Str::lower(trim($value)),
            ['1', 'true', 'yes', 'y', 'x', 'checked'],
            true
        );
    }

    private function nullable(string $value): ?string
    {
        return $value !== '' ? $value : null;
    }

    /**
     * @param  array<int, string>  $row
     */
    private function rowIsBlank(array $row): bool
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }
}
