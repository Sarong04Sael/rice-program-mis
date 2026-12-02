<?php

namespace App\Services;

use App\Models\Complaint;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Complaint Reference Generator
 *
 * Hands out the next unique reference number for a newly recorded complaint,
 * e.g. CMP-2026-000123.
 *
 * DESIGN NOTES
 * ------------
 * - The sequence is derived from the HIGHEST number already stored for the
 *   current year, never from a row count, so deletions leave harmless gaps and
 *   a number is never reused.
 * - `complaints.reference_number` carries a UNIQUE index, so the database is
 *   the final authority. When two requests race for the same number the loser
 *   gets an integrity violation, re-reads the highest sequence and retries.
 * - The value is computed inside the caller's write transaction, so a stale
 *   form value can never be persisted.
 */
class ComplaintReferenceGenerator
{
    private const MAX_ATTEMPTS = 15;

    /**
     * The number the next complaint will receive for the given year.
     * Read-only: used to pre-fill the registration form.
     */
    public function preview(?int $year = null): string
    {
        $year ??= (int) now()->format('Y');

        return $this->format($year, $this->highestSequence($year) + 1);
    }

    /**
     * Create a complaint with a freshly allocated reference number.
     *
     * Any `reference_number` in $attributes is discarded - the server owns the
     * field. Retries on a unique-index collision.
     *
     * @throws QueryException when the unique index rejects every attempt.
     */
    public function allocate(array $attributes): Complaint
    {
        unset($attributes['reference_number']);

        $wasInTransaction = DB::transactionLevel() > 0;

        if ($wasInTransaction) {
            // Caller owns the transaction (e.g. ComplaintController wraps the
            // whole operation). Use savepoints so each retry re-reads the
            // highest sequence with a fresh snapshot and rolls back only the
            // failed insert.
            for ($attempt = 1; ; $attempt++) {
                DB::beginTransaction();

                try {
                    $complaint = $this->createNext($attributes);
                    DB::commit();

                    return $complaint;
                } catch (QueryException $e) {
                    DB::rollBack();

                    if (! $this->isReferenceConflict($e) || $attempt >= self::MAX_ATTEMPTS) {
                        throw $e;
                    }
                }
            }
        }

        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(fn () => $this->createNext($attributes));
            } catch (QueryException $e) {
                if (! $this->isReferenceConflict($e) || $attempt >= self::MAX_ATTEMPTS) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Run the callback, retrying only reference_number unique conflicts.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     *
     * @throws QueryException when the unique index rejects every attempt.
     */
    public function retryOnReferenceConflict(callable $callback): mixed
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $callback();
            } catch (QueryException $e) {
                if (! $this->isReferenceConflict($e) || $attempt >= self::MAX_ATTEMPTS) {
                    throw $e;
                }
            }
        }
    }

    /**
     * Build the next reference and persist the complaint.
     *
     * The generated reference is placed on the left of the union so it can
     * never be overridden by a caller-supplied value.
     */
    private function createNext(array $attributes): Complaint
    {
        $year = (int) now()->format('Y');

        return Complaint::create([
            'reference_number' => $this->format(
                $year,
                $this->highestSequence($year) + 1
            ),
        ] + $attributes);
    }

    /**
     * Highest sequence currently stored for the given year.
     *
     * Soft-deleted complaints still occupy their reference because the unique
     * index covers them, so they must be included when calculating the max.
     */
    protected function highestSequence(int $year): int
    {
        $prefix = $this->prefix().'-'.$year.'-';

        $numbers = Complaint::withTrashed()
            ->where('reference_number', 'like', $prefix.'%')
            ->pluck('reference_number');

        $highest = 0;

        foreach ($numbers as $number) {
            $tail = substr((string) $number, strlen($prefix));

            if ($tail !== '' && ctype_digit($tail)) {
                $highest = max($highest, (int) $tail);
            }
        }

        return $highest;
    }

    private function prefix(): string
    {
        return (string) config('rice.complaints.prefix', 'CMP');
    }

    private function width(): int
    {
        return max(1, (int) config('rice.complaints.sequence_width', 6));
    }

    private function format(int $year, int $sequence): string
    {
        return $this->prefix().'-'.$year.'-'
            .str_pad((string) $sequence, $this->width(), '0', STR_PAD_LEFT);
    }

    /**
     * Did this failure come from the reference_number unique index?
     */
    private function isReferenceConflict(QueryException $e): bool
    {
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());

        if ($sqlState !== '23000') {
            return false;
        }

        return str_contains(strtolower($e->getMessage()), 'reference_number');
    }
}
