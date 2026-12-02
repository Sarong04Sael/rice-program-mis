<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('farmers', function (Blueprint $table) {
            $table->id();
            $table->string('rsbsa_number')->unique()->nullable(); // Registry System for Basic Sectors in Agriculture
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('suffix')->nullable();
            $table->enum('sex', ['Male', 'Female']);
            $table->date('birthdate')->nullable();
            $table->string('contact_number')->nullable();
            $table->foreignId('barangay_id')->constrained()->onDelete('cascade');
            $table->text('farm_location')->nullable();
            $table->decimal('farm_area', 8, 2)->nullable(); // in hectares
            $table->boolean('is_duplicate')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('farmers');
    }
};