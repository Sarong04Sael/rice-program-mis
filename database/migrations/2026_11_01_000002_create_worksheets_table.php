<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worksheets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')
                ->constrained('programs')->cascadeOnDelete();
            $table->string('name', 150);
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['program_id', 'name']);
            $table->index(['program_id', 'archived_at']);
            $table->index(['program_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('worksheets');
    }
};
