<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farmers', function (Blueprint $table) {
            // Imported RSBSA masterlists do not always carry a sex value.
            // Manual entry stays required through StoreFarmerRequest; only the
            // storage layer is relaxed so source rows are never discarded or
            // silently assigned a fabricated demographic.
            $table->enum('sex', ['Male', 'Female'])->nullable()->change();

            $table->string('rsbsa_status', 20)->default('unverified')->after('rsbsa_number');
            $table->string('profile_status', 20)->default('complete')->after('is_duplicate');

            // Official extracts carry four decimal places and occasionally
            // expose floating-point artefacts (e.g. 0.42249999999999999).
            $table->decimal('farm_area', 10, 4)->nullable()->change();

            $table->index('rsbsa_status', 'farmers_rsbsa_status_index');
            $table->index('profile_status', 'farmers_profile_status_index');
        });
    }

    public function down(): void
    {
        // Restore a non-null enum safely before shrinking the column.
        DB::table('farmers')->whereNull('sex')->update(['sex' => 'Male']);

        Schema::table('farmers', function (Blueprint $table) {
            $table->dropIndex('farmers_rsbsa_status_index');
            $table->dropIndex('farmers_profile_status_index');
            $table->dropColumn(['rsbsa_status', 'profile_status']);
            $table->enum('sex', ['Male', 'Female'])->nullable(false)->change();
            $table->decimal('farm_area', 8, 2)->nullable()->change();
        });
    }
};
