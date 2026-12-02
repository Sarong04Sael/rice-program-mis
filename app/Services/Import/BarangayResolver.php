<?php

namespace App\Services\Import;

use App\Models\Barangay;

/**
 * Resolves a raw barangay value to a seeded barangay.
 *
 * Resolution order: exact (case/whitespace-insensitive) match against the
 * seeded barangays, then the verified aliases in config/rice.php, then the
 * review list. Values in the review list are NEVER auto-mapped — they are
 * returned as "review" so an admin must decide. Anything else is "unknown".
 *
 * The class only reads; an injected map lets unit tests run without a database.
 */
final class BarangayResolver
{
    /** @var array<string, int> normalized name => id */
    private array $ids = [];

    /** @var array<string, string> normalized name => canonical name */
    private array $names = [];

    /** @var array<string, string> normalized alias => canonical target */
    private array $aliases = [];

    /** @var array<string, true> normalized review entries */
    private array $review = [];

    /**
     * @param  array<string, int|string>|null  $barangayIdsByName  name => id map
     */
    public function __construct(?array $barangayIdsByName = null)
    {
        $ids = $barangayIdsByName ?? Barangay::query()->pluck('id', 'name')->all();

        foreach ($ids as $name => $id) {
            $key = $this->normalize((string) $name);
            $this->ids[$key] = (int) $id;
            $this->names[$key] = (string) $name;
        }

        foreach ((array) config('rice.barangays.aliases', []) as $source => $target) {
            $this->aliases[$this->normalize((string) $source)] = (string) $target;
        }

        foreach ((array) config('rice.barangays.review', []) as $entry) {
            $this->review[$this->normalize((string) $entry)] = true;
        }
    }

    /**
     * @return array{status:string, barangay_id:?int, name:?string, matched:?string}
     */
    public function resolve(?string $raw): array
    {
        $key = $this->normalize((string) $raw);

        if ($key === '') {
            return $this->result('missing');
        }

        if (isset($this->ids[$key])) {
            return $this->result('resolved', $this->ids[$key], $this->names[$key], 'exact');
        }

        if (isset($this->aliases[$key])) {
            $target = $this->aliases[$key];
            $targetKey = $this->normalize($target);

            if (isset($this->ids[$targetKey])) {
                return $this->result('resolved', $this->ids[$targetKey], $target, 'alias');
            }

            // Alias points at a barangay that is not seeded — needs review.
            return $this->result('review', null, $target, 'alias');
        }

        if (isset($this->review[$key])) {
            return $this->result('review', null, null, 'review');
        }

        return $this->result('unknown');
    }

    public function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return trim($value);
    }

    /**
     * @return array{status:string, barangay_id:?int, name:?string, matched:?string}
     */
    private function result(
        string $status,
        ?int $barangayId = null,
        ?string $name = null,
        ?string $matched = null
    ): array {
        return [
            'status' => $status,
            'barangay_id' => $barangayId,
            'name' => $name,
            'matched' => $matched,
        ];
    }
}
