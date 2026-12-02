<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interventions', function (Blueprint $table) {
            $table->dropForeign(['farmer_id']);
        });

        Schema::table('interventions', function (Blueprint $table) {
            $table->unsignedBigInteger('farmer_id')->nullable()->change();
        });

        Schema::table('interventions', function (Blueprint $table) {
            $table->foreign('farmer_id')
                ->references('id')
                ->on('farmers')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('interventions')->whereNull('farmer_id')->exists()) {
            throw new \RuntimeException(
                'Cannot roll back while interventions have a NULL farmer_id. Re-link or remove those records first.'
            );
        }

        Schema::table('interventions', function (Blueprint $table) {
            $table->dropForeign(['farmer_id']);
        });

        Schema::table('interventions', function (Blueprint $table) {
            $table->unsignedBigInteger('farmer_id')->nullable(false)->change();
        });

        Schema::table('interventions', function (Blueprint $table) {
            $table->foreign('farmer_id')
                ->references('id')
                ->on('farmers')
                ->cascadeOnDelete();
        });
    }
};
