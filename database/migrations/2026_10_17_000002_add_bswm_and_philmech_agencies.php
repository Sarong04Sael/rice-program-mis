<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Agencies — BSWM & PHILMECH
|--------------------------------------------------------------------------
|
| The intervention form now offers two additional agencies. Agencies live in
| the `agencies` reference table (name + abbreviation), so this migration
| seeds the new rows idempotently: each agency is inserted only when neither
| its abbreviation nor its full name already exists, so re-running it (or a
| pre-existing record) never creates duplicates and existing agencies are
| left untouched.
|
| The migration only acts on an already-seeded database. On a fresh install
| the table is still empty when migrations run (seeders run afterwards), so
| this is skipped and AgencySeeder — which now lists all six agencies in the
| original order — populates the table, keeping DA as id 1.
|
*/
return new class extends Migration
{
    private const AGENCIES = [
        [
            'name' => 'Bureau of Soils and Water Management',
            'abbreviation' => 'BSWM',
        ],
        [
            'name' => 'Philippine Center for Postharvest Development and Mechanization',
            'abbreviation' => 'PHILMECH',
        ],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('agencies') || DB::table('agencies')->doesntExist()) {
            return;
        }

        foreach (self::AGENCIES as $agency) {
            $exists = DB::table('agencies')
                ->where('abbreviation', $agency['abbreviation'])
                ->orWhere('name', $agency['name'])
                ->exists();

            if ($exists) {
                continue;
            }

            DB::table('agencies')->insert([
                'name' => $agency['name'],
                'abbreviation' => $agency['abbreviation'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('agencies')) {
            return;
        }

        // Only remove the agencies added here, and never when an intervention
        // still references them (the foreign key would block it anyway).
        foreach (self::AGENCIES as $agency) {
            $inUse = Schema::hasTable('interventions') && DB::table('interventions')
                ->join('agencies', 'interventions.agency_id', '=', 'agencies.id')
                ->where('agencies.abbreviation', $agency['abbreviation'])
                ->exists();

            if ($inUse) {
                continue;
            }

            DB::table('agencies')
                ->where('abbreviation', $agency['abbreviation'])
                ->where('name', $agency['name'])
                ->delete();
        }
    }
};
