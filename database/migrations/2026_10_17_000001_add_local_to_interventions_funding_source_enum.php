<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Interventions — "Local" funding source support
|--------------------------------------------------------------------------
|
| The intervention form now offers three funding sources (National,
| Provincial, Local). `interventions.funding_source` was created as an ENUM
| carrying only the legacy values, so we append "Local" while preserving
| every existing value and record.
|
| SQLite (used by the test suite) stores enums as a CHECK-constrained
| varchar that already includes "Local" from the base migration (fresh test
| databases), so the enum is only altered on MySQL — mirroring the
| driver-guarded approach used by the complaints and schema-reconciliation
| migrations.
|
*/
return new class extends Migration
{
    /** Every value the column must accept, legacy ones included. */
    private const FUNDING_VALUES = ['National', 'Provincial', 'Local'];

    public function up(): void
    {
        $this->setFundingEnum(self::FUNDING_VALUES);
    }

    public function down(): void
    {
        $this->setFundingEnum(['National', 'Provincial']);
    }

    /**
     * Rewrite the funding_source ENUM on MySQL. Guarded so the migration is a
     * safe no-op on SQLite and on databases where the table is absent.
     */
    private function setFundingEnum(array $values): void
    {
        if (DB::getDriverName() !== 'mysql' || ! Schema::hasTable('interventions')) {
            return;
        }

        $enum = implode(',', array_map(
            fn (string $value) => "'".str_replace("'", "''", $value)."'",
            $values
        ));

        DB::statement("ALTER TABLE interventions MODIFY `funding_source` ENUM({$enum}) NOT NULL");
    }
};
