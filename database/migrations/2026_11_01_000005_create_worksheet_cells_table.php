<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worksheet_cells', function (Blueprint $table) {
            $table->id();
            $table->foreignId('record_id')
                ->constrained('worksheet_records')->cascadeOnDelete();
            $table->foreignId('column_id')
                ->constrained('worksheet_columns')->cascadeOnDelete();
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(['record_id', 'column_id']);
            $table->index(['column_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('worksheet_cells');
    }
};
