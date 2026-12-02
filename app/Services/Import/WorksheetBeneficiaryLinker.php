<?php

namespace App\Services\Import;

use App\Models\Farmer;
use App\Models\ProgramBeneficiary;
use App\Models\Worksheet;
use App\Models\WorksheetRecord;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Links existing worksheet EAV rows to normalized farmer records by RSBSA.
 *
 * The worksheet cells are never rewritten. Duplicate worksheet rows (such as
 * the twice-exported Carmen RSBSA sheet) both point at the same farmer.
 */
final class WorksheetBeneficiaryLinker
{
    public function __construct(private MasterListEntryNormalizer $normalizer)
    {
    }

    /**
     * @return array<string, int>
     */
    public function link(Worksheet $worksheet, bool $dryRun = false): array
    {
        $worksheet->loadMissing('columns');

        /** @var Collection<int, \App\Models\WorksheetColumn> $columns */
        $columns = $worksheet->columns;

        $rsbsaColumn = $columns->first(
            fn ($column) => str_contains($this->normalizeLabel($column->name), 'rsbsa')
        );

        $nameColumn = $columns->first(function ($column) {
            $label = $this->normalizeLabel($column->name);

            return str_contains($label, 'first name')
                || $label === 'farmers name'
                || str_contains($label, 'farmer name');
        });

        $firstColumn = $columns->first(
            fn ($column) => $this->normalizeLabel($column->name) === 'first name'
        );

        $lastColumn = $columns->first(
            fn ($column) => $this->normalizeLabel($column->name) === 'last name'
        );

        $birthdateColumn = $columns->first(
            fn ($column) => str_contains($this->normalizeLabel($column->name), 'birth')
        );

        $barangayColumn = $columns->first(
            fn ($column) => str_contains($this->normalizeLabel($column->name), 'barangay')
        ) ?? $columns->first(
            fn ($column) => str_contains($this->normalizeLabel($column->name), 'address')
        );

        $summary = [
            'worksheet_id' => $worksheet->id,
            'total' => 0,
            'linked' => 0,
            'already_linked' => 0,
            'unlinked' => 0,
            'footers' => 0,
            'memberships_created' => 0,
            'dry_run' => $dryRun,
        ];

        if ($rsbsaColumn === null) {
            return $summary;
        }

        $records = $worksheet->records()->with('cells')->get();

        $summary['total'] = $records->count();

        $keys = $records->map(function (WorksheetRecord $record) use ($rsbsaColumn) {
            $value = $record->cells->firstWhere('column_id', $rsbsaColumn->id)?->value;

            return $this->rsbsaKey($value);
        })->filter()->unique()->values();

        $farmers = Farmer::query()
            ->whereNotNull('rsbsa_number')
            ->get(['id', 'rsbsa_number'])
            ->mapWithKeys(fn (Farmer $farmer) => [$this->rsbsaKey($farmer->rsbsa_number) => $farmer])
            ->filter(fn ($farmer, $key) => $key !== '' && $keys->contains($key));

        $link = function (bool $persist) use (
            $records,
            $rsbsaColumn,
            $nameColumn,
            $firstColumn,
            $lastColumn,
            $birthdateColumn,
            $barangayColumn,
            $farmers,
            $worksheet,
            &$summary
        ): void {
            foreach ($records as $record) {
                /** @var WorksheetRecord $record */
                $values = $record->cells->pluck('value', 'column_id');
                $key = $this->rsbsaKey($values[$rsbsaColumn->id] ?? '');
                $name = $nameColumn ? trim((string) ($values[$nameColumn->id] ?? '')) : '';

                if ($key === '' && $this->looksLikeFooter($values->all())) {
                    if ($persist) {
                        $record->record_type = 'footer';
                        $record->farmer_id = null;
                        $record->save();
                    }

                    $summary['footers']++;

                    continue;
                }

                /** @var Farmer|null $farmer */
                $farmer = $key !== '' ? $farmers->get($key) : null;

                if ($farmer === null && $firstColumn && $lastColumn && $birthdateColumn && $barangayColumn) {
                    $farmer = $this->findFarmerByIdentity(
                        $values[$firstColumn->id] ?? '',
                        $values[$lastColumn->id] ?? '',
                        $values[$birthdateColumn->id] ?? '',
                        $values[$barangayColumn->id] ?? ''
                    );
                }

                if ($farmer === null) {
                    if ($persist) {
                        if ($record->record_type !== 'footer') {
                            $record->record_type = 'beneficiary';
                        }

                        $record->farmer_id = null;
                        $record->save();
                    }

                    $summary['unlinked']++;

                    continue;
                }

                $alreadyLinked = $record->farmer_id === $farmer->id;

                if ($persist) {
                    $record->record_type = 'beneficiary';
                    $record->farmer_id = $farmer->id;
                    $record->save();
                }

                if ($alreadyLinked) {
                    $summary['already_linked']++;
                } else {
                    $summary['linked']++;
                }

                if (! $persist) {
                    continue;
                }

                $membership = ProgramBeneficiary::query()->firstOrCreate(
                    [
                        'program_id' => $worksheet->program_id,
                        'farmer_id' => $farmer->id,
                    ],
                    [
                        'worksheet_id' => $worksheet->id,
                        'status' => 'active',
                        'enrolled_at' => now()->toDateString(),
                    ]
                );

                if ($membership->wasRecentlyCreated) {
                    $summary['memberships_created']++;
                } elseif ($membership->worksheet_id === null) {
                    $membership->worksheet_id = $worksheet->id;
                    $membership->save();
                }
            }
        };

        if ($dryRun) {
            $link(false);
        } else {
            DB::transaction(fn () => $link(true));
        }

        return $summary;
    }

    private function findFarmerByIdentity(
        ?string $firstName,
        ?string $lastName,
        ?string $birthdate,
        ?string $barangay
    ): ?Farmer {
        $normalized = $this->normalizer->normalize([
            'first_name' => (string) $firstName,
            'last_name' => (string) $lastName,
            'birthdate' => (string) $birthdate,
            'barangay' => (string) $barangay,
        ])['values'];

        if (! $normalized['first_name']
            || ! $normalized['last_name']
            || ! $normalized['birthdate']
            || ! $normalized['barangay_id']) {
            return null;
        }

        $matches = Farmer::query()
            ->whereRaw('LOWER(first_name) = ?', [mb_strtolower($normalized['first_name'])])
            ->whereRaw('LOWER(last_name) = ?', [mb_strtolower($normalized['last_name'])])
            ->whereDate('birthdate', $normalized['birthdate'])
            ->where('barangay_id', $normalized['barangay_id'])
            ->limit(2)
            ->get();

        return $matches->count() === 1 ? $matches->first() : null;
    }

    /**
     * @param  array<int, string>  $values
     */
    private function looksLikeFooter(array $values): bool
    {
        $markers = array_merge(
            (array) config('rice.import.footer_markers', []),
            ['arlene d. cabusao', 'municipal/city agriculturist']
        );

        $markers = array_map(fn ($marker) => $this->normalizeLabel((string) $marker), $markers);

        foreach ($values as $value) {
            $raw = trim((string) $value);

            if ($raw !== '' && preg_match('/^_+$/u', $raw) === 1) {
                return true;
            }

            $value = $this->normalizeLabel($raw);

            if ($value === '') {
                continue;
            }

            foreach ($markers as $marker) {
                if ($marker !== '' && str_contains($value, $marker)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function rsbsaKey(?string $value): string
    {
        $value = preg_replace('/\s+/u', '', trim((string) $value)) ?? '';

        return mb_strtoupper($value);
    }

    private function normalizeLabel(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = str_replace(['.', '_', ':'], ['', ' ', ' '], $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return trim($value);
    }
}
