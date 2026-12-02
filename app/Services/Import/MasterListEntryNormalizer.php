<?php

namespace App\Services\Import;

use Carbon\Carbon;
use Illuminate\Support\Str;

/**
 * Normalizes one masterlist row without discarding the raw source values.
 *
 * Unlike the legacy farmer importer, a missing sex or a malformed RSBSA does
 * not reject the row. Those conditions are recorded on the normalized entry so
 * the farmer can still be created and reviewed later.
 */
final class MasterListEntryNormalizer
{
    private const RSBSA_PATTERN = '/^\d{2}-\d{2}-\d{2}-\d{3}-\d{6}$/';

    public function __construct(private BarangayResolver $barangays)
    {
    }

    /**
     * @param  array<string, string>  $raw
     * @return array{values:array<string, mixed>, issues:array<int, string>, has_name:bool}
     */
    public function normalize(array $raw): array
    {
        $firstName = $this->name($raw['first_name'] ?? '');
        $middleName = $this->name($raw['middle_name'] ?? '');
        $lastName = $this->name($raw['last_name'] ?? '');
        $suffix = $this->name($raw['suffix'] ?? '');

        $rsbsa = $this->clean($raw['rsbsa_number'] ?? '');
        $rsbsaStatus = $this->rsbsaStatus($rsbsa);

        $barangay = $this->barangays->resolve($raw['barangay'] ?? null);

        $sexRaw = $this->clean($raw['sex'] ?? '');
        $sex = $this->normalizeSex($sexRaw);

        $birthdateRaw = $this->clean($raw['birthdate'] ?? '');
        $birthdate = $this->parseDate($birthdateRaw);

        $farmAreaRaw = $this->clean($raw['farm_area'] ?? '');
        $farmArea = $this->parseDecimal($farmAreaRaw, 4);

        $dateReceivedRaw = $this->clean($raw['date_received'] ?? '');
        $dateReceived = $this->parseDate($dateReceivedRaw);

        $issues = [];

        if ($firstName === '' || $lastName === '') {
            $issues[] = 'Missing first or last name.';
        }

        if ($rsbsaStatus === 'malformed') {
            $issues[] = 'RSBSA number is not in the canonical format.';
        }

        if ($barangay['status'] === 'missing') {
            $issues[] = 'Missing barangay.';
        } elseif ($barangay['status'] === 'unknown') {
            $issues[] = 'Barangay not recognized.';
        } elseif ($barangay['status'] === 'review') {
            $issues[] = 'Barangay needs manual mapping.';
        }

        if ($sex === null && $sexRaw !== '') {
            $issues[] = 'Sex value could not be interpreted.';
        }

        if ($birthdate === null && $birthdateRaw !== '') {
            $issues[] = 'Birthdate could not be interpreted.';
        }

        if ($farmArea === null && $farmAreaRaw !== '') {
            $issues[] = 'Farm area is not a number.';
        }

        if ($dateReceived === null && $dateReceivedRaw !== '') {
            $issues[] = 'Date received could not be interpreted.';
        }

        return [
            'values' => [
                'first_name' => $firstName ?: null,
                'middle_name' => $middleName ?: null,
                'last_name' => $lastName ?: null,
                'suffix' => $suffix ?: null,
                'rsbsa_number' => $rsbsa ?: null,
                'rsbsa_status' => $rsbsaStatus,
                'barangay_name' => $barangay['name'] ?? ($this->clean($raw['barangay'] ?? '') ?: null),
                'barangay_id' => $barangay['barangay_id'],
                'fca' => $this->clean($raw['fca'] ?? '') ?: null,
                'birthdate' => $birthdate,
                'farm_area_raw' => $farmAreaRaw ?: null,
                'farm_area' => $farmArea,
                'sex_raw' => $sexRaw ?: null,
                'sex' => $sex,
                'is_4ps' => $this->parseBoolean($raw['4ps'] ?? ''),
                'is_ip' => $this->parseBoolean($raw['ip'] ?? ''),
                'is_arb' => $this->parseBoolean($raw['arb'] ?? ''),
                'is_pwd' => $this->parseBoolean($raw['pwd'] ?? ''),
                'is_sc' => $this->parseBoolean($raw['sc'] ?? ''),
                'quantity' => $this->parseDecimal($raw['quantity'] ?? '', 2),
                'date_received' => $dateReceived,
                'geotag' => $this->clean($raw['geotag'] ?? '') ?: null,
            ],
            'issues' => $issues,
            'has_name' => $firstName !== '' && $lastName !== '',
        ];
    }

    private function rsbsaStatus(string $value): string
    {
        if ($value === '') {
            return 'missing';
        }

        return preg_match(self::RSBSA_PATTERN, $value) === 1 ? 'valid' : 'malformed';
    }

    private function normalizeSex(string $value): ?string
    {
        return match (mb_strtolower($value)) {
            'male', 'm' => 'Male',
            'female', 'f' => 'Female',
            default => null,
        };
    }

    /**
     * Accepts ISO dates, common Philippine month/day/year spellings, and the
     * Excel serial values stored by the official hybrid workbook.
     */
    private function parseDate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        try {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) === 1) {
                return Carbon::createFromFormat('Y-m-d', $value)->format('Y-m-d');
            }

            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{2,4}$/', $value) === 1) {
                $format = substr_count($value, '/') === 2 && strlen(strrchr($value, '/')) === 3
                    ? 'm/d/y'
                    : 'm/d/Y';

                return Carbon::createFromFormat($format, $value)->format('Y-m-d');
            }

            if (is_numeric($value)) {
                $serial = (int) $value;

                if ($serial >= 20000 && $serial <= 80000) {
                    return Carbon::create(1899, 12, 30)
                        ->addDays($serial)
                        ->format('Y-m-d');
                }
            }

            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function parseDecimal(string $value, int $precision): ?float
    {
        $value = $this->clean($value);

        if ($value === '') {
            return null;
        }

        $value = str_replace(',', '', $value);

        if (! is_numeric($value)) {
            return null;
        }

        return round((float) $value, $precision);
    }

    private function parseBoolean(string $value): bool
    {
        return in_array(
            mb_strtolower($this->clean($value)),
            ['y', 'yes', '1', 'true', 'x', '✓'],
            true
        );
    }

    private function name(string $value): string
    {
        $value = $this->clean($value);

        return $value === '' ? '' : Str::title($value);
    }

    private function clean(string $value): string
    {
        $value = str_replace("\u{00A0}", ' ', $value);
        $value = preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);

        return trim($value);
    }
}
