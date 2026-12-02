<?php

namespace App\Console\Commands;

use App\Models\Farmer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class PurgeTrashedFarmers extends Command
{
    /**
     * A farmer record stays in the Trash for 30 days before it is eligible for
     * permanent deletion by the scheduled cleanup.
     */
    private const RETENTION_DAYS = 30;

    protected $signature = 'farmers:purge-trashed
        {--limit=100 : Maximum number of records to permanently delete per run}';

    protected $description = 'Permanently delete farmer records that have been in the Trash for more than 30 days';

    public function handle(): int
    {
        $limit = max(1, (int) $this->option('limit'));
        $cutoff = now()->subDays(self::RETENTION_DAYS);

        // Only the candidate ids are gathered first so chunk processing stays
        // bounded by --limit. Records are force-deleted as we go, so a second
        // run never finds them again (idempotent).
        $ids = Farmer::onlyTrashed()
            ->where('deleted_at', '<=', $cutoff)
            ->orderBy('id')
            ->limit($limit)
            ->pluck('id');

        if ($ids->isEmpty()) {
            $this->info('No farmer records are due for permanent deletion yet.');

            return self::SUCCESS;
        }

        $deleted = 0;
        $skipped = 0;

        Farmer::onlyTrashed()
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->chunkById(100, function ($farmers) use (&$deleted, &$skipped) {
                foreach ($farmers as $farmer) {
                    $farmer->loadCount([
                        'complaints as complaints_count' => fn ($q) => $q->withTrashed(),
                    ]);

                    // Interventions are historical and are kept by the foreign
                    // key with a NULL farmer_id. Complaints still block the
                    // cleanup so their historian link is not detached
                    // automatically.
                    if ($farmer->complaints_count > 0) {
                        $skipped++;

                        continue;
                    }

                    $farmer->forceDelete();
                    $deleted++;
                }
            });

        $this->info("Permanently deleted {$deleted} trashed farmer record(s).");

        if ($skipped > 0) {
            $this->warn("Skipped {$skipped} trashed farmer record(s) that still have related complaints.");
        }

        Log::info('farmers:purge-trashed completed.', [
            'deleted' => $deleted,
            'skipped_with_complaints' => $skipped,
        ]);

        return self::SUCCESS;
    }
}