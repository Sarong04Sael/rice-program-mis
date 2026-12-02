<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('worksheet_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worksheet_id')
                ->constrained('worksheets')->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index(['worksheet_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('worksheet_records');
    }
};
