<?php

namespace App\Services;

use App\Models\Farmer;
use Carbon\CarbonInterface;

class DuplicateDetectionService
{
    /**
     * Normalize a string for identity comparisons.
     */
    public function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = preg_replace('/\s+/', ' ', $value) ?? $value;

        return $value;
    }

    /**
     * Build the composite identity key used to detect duplicate people.
     *
     * Combination of normalized first/last name + birthdate + barangay keeps
     * false positives low while still catching the common case of a farmer
     * being re-uploaded under (slightly) different naming on a master list.
     */
    public function identityKey(array $farmer): string
    {
        return implode('|', [
            $this->normalize($farmer['first_name'] ?? ''),
            $this->normalize($farmer['last_name'] ?? ''),
            $this->normalizeBirthdate($farmer['birthdate'] ?? ''),
            $farmer['barangay_id'] ?? '',
        ]);
    }

    /**
     * Classify an entire batch of CSV rows against the existing registry and
     * against earlier rows in the same batch.
     *
     * Results are computed with at most ONE query against the farmers table
     * (pre-loaded for the barangays referenced by the batch), so imports of
     * thousands of rows stay fast.
     *
     * @return array{to_create: array<int, array>, duplicates: int}
     */
    public function classifyBatch(array $rows): array
    {
        if (empty($rows)) {
            return ['to_create' => [], 'duplicates' => 0];
        }

        $barangayIds = collect($rows)
            ->pluck('barangay_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        [$rsbsaIndex, $identityIndex] = $this->buildExistingIndex($barangayIds);

        $toCreate = [];
        $duplicates = 0;
        $seenInBatch = [];

        foreach ($rows as $row) {
            $rsbsa = trim($row['rsbsa_number'] ?? '');

            // Exact RSBSA match: the farmer is already registered. Skipping the
            // insert also avoids violating the unique index mid-import.
            if ($rsbsa !== '' && isset($rsbsaIndex[$rsbsa])) {
                $duplicates++;

                continue;
            }

            $identity = $this->identityKey($row);
            $isDuplicate = isset($identityIndex[$identity]) || isset($seenInBatch[$identity]);

            $seenInBatch[$identity] = true;

            if ($isDuplicate) {
                $duplicates++;
            }

            $toCreate[] = array_merge($row, ['is_duplicate' => $isDuplicate]);
        }

        return ['to_create' => $toCreate, 'duplicates' => $duplicates];
    }

    /**
     * @return array{0: array<string, true>, 1: array<string, true>}
     */
    private function buildExistingIndex(array $barangayIds): array
    {
        $farmers = Farmer::whereIn('barangay_id', $barangayIds ?: [0])
            ->get(['id', 'rsbsa_number', 'first_name', 'middle_name', 'last_name', 'birthdate', 'barangay_id']);

        $byRsbsa = [];
        $byIdentity = [];

        foreach ($farmers as $farmer) {
            if ($farmer->rsbsa_number) {
                $byRsbsa[$farmer->rsbsa_number] = true;
            }

            $byIdentity[$this->identityKey([
                'first_name' => $farmer->first_name,
                'last_name' => $farmer->last_name,
                'birthdate' => $farmer->birthdate?->toDateString() ?? '',
                'barangay_id' => $farmer->barangay_id,
            ])] = true;
        }

        return [$byRsbsa, $byIdentity];
    }

    private function normalizeBirthdate(mixed $birthdate): string
    {
        if ($birthdate instanceof CarbonInterface) {
            return $birthdate->toDateString();
        }

        return $this->normalize((string) $birthdate);
    }
}
