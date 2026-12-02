<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Complaints — "Others" category support
|--------------------------------------------------------------------------
|
| The registration form now offers four categories (Seeds, Fertilizer,
| Machinery, Others). When "Others" is chosen the free-text description is
| stored in a new nullable `category_other` column so the parent category
| stays filterable.
|
| `complaints.category` was created as an ENUM that already carries the
| legacy values (including "Other"). To stay backward compatible we keep
| every existing value and simply append "Others" — existing records are
| never rewritten and remain valid. SQLite already has the value from the
| base migration (fresh test databases), so the enum is only altered on
| MySQL, mirroring the driver-guarded approach used by the schema
| reconciliation migration.
|
*/
return new class extends Migration
{
    /** Every value the column must accept, legacy ones included. */
    private const CATEGORY_VALUES = [
        'Low Yield',
        'Seeds',
        'Fertilizer',
        'Machinery',
        'Irrigation',
        'Livestock',
        'Fisheries',
        'Technical Support',
        'Other',
        'Others',
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('complaints', 'category_other')) {
            Schema::table('complaints', function (Blueprint $table) {
                $table->string('category_other', 150)
                    ->nullable()
                    ->after('category');
            });
        }

        $this->setCategoryEnum(self::CATEGORY_VALUES);
    }

    public function down(): void
    {
        if (Schema::hasColumn('complaints', 'category_other')) {
            Schema::table('complaints', function (Blueprint $table) {
                $table->dropColumn('category_other');
            });
        }

        $this->setCategoryEnum(array_values(array_diff(
            self::CATEGORY_VALUES,
            ['Others']
        )));
    }

    /**
     * Rewrite the category ENUM on MySQL. SQLite (used by the test suite)
     * stores enums as a CHECK-constrained varchar that already includes every
     * value from the base migration, so no alteration is required there.
     */
    private function setCategoryEnum(array $values): void
    {
        if (DB::getDriverName() !== 'mysql' || ! Schema::hasTable('complaints')) {
            return;
        }

        $enum = implode(',', array_map(
            fn (string $value) => "'".str_replace("'", "''", $value)."'",
            $values
        ));

        DB::statement("ALTER TABLE complaints MODIFY `category` ENUM({$enum}) NOT NULL");
    }
};
