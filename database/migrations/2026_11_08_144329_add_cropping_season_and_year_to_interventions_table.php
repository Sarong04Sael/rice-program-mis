<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interventions', function (Blueprint $table) {
            $table->string('cropping_season', 20)->nullable()->after('season');
            $table->unsignedSmallInteger('cropping_year')->nullable()->after('cropping_season');
        });
    }

    public function down(): void
    {
        Schema::table('interventions', function (Blueprint $table) {
            $table->dropColumn(['cropping_season', 'cropping_year']);
        });
    }
};
