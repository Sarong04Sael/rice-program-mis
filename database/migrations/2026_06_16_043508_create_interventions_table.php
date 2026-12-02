<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interventions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farmer_id')->constrained()->onDelete('cascade');
            $table->foreignId('agency_id')->constrained()->onDelete('cascade');
            $table->enum('type', ['Seeds', 'Fertilizer', 'Machinery', 'Training']);
            $table->enum('funding_source', ['National', 'Provincial', 'Local']);
            $table->string('description')->nullable();
            $table->date('distribution_date');
            $table->string('season')->nullable(); // Wet/Dry season
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interventions');
    }
};
