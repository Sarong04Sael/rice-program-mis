<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('program_beneficiaries', function (Blueprint $table) {
            $table->id();

            $table->foreignId('program_id')
                ->constrained('programs')->cascadeOnDelete();
            $table->foreignId('farmer_id')
                ->constrained('farmers')->restrictOnDelete();

            $table->foreignId('source_master_list_entry_id')->nullable()
                ->constrained('master_list_entries')->nullOnDelete();
            $table->foreignId('worksheet_id')->nullable()
                ->constrained('worksheets')->nullOnDelete();

            $table->string('status', 20)->default('active');
            $table->date('enrolled_at')->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('created_by')->nullable()
                ->constrained('users')->nullOnDelete();

            $table->timestamps();

            $table->unique(
                ['program_id', 'farmer_id'],
                'program_beneficiary_unique'
            );
            $table->index(['farmer_id', 'status'], 'pb_farmer_status_index');
            $table->index(['program_id', 'status'], 'pb_program_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_beneficiaries');
    }
};
