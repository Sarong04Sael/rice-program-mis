<?php

namespace App\Console\Commands;

use App\Models\Worksheet;
use App\Services\Import\WorksheetBeneficiaryLinker;
use Illuminate\Console\Command;

class LinkWorksheetBeneficiaries extends Command
{
    protected $signature = 'rice:link-worksheet-beneficiaries
        {worksheet : Worksheet ID}
        {--dry-run : Count matches without writing anything}';

    protected $description = 'Link worksheet rows to farmer records and program memberships by RSBSA';

    public function handle(): int
    {
        $worksheet = Worksheet::query()->find((int) $this->argument('worksheet'));

        if (! $worksheet) {
            $this->error('Worksheet not found.');

            return self::FAILURE;
        }

        $summary = app(WorksheetBeneficiaryLinker::class)
            ->link($worksheet, (bool) $this->option('dry-run'));

        $this->info($summary['dry_run'] ? 'Dry run complete.' : 'Worksheet linking complete.');

        $this->table(['Metric', 'Count'], [
            ['Rows', $summary['total']],
            ['Newly linked', $summary['linked']],
            ['Already linked', $summary['already_linked']],
            ['Unlinked', $summary['unlinked']],
            ['Footer rows', $summary['footers']],
            ['Memberships created', $summary['memberships_created']],
        ]);

        return self::SUCCESS;
    }
}
