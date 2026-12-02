<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('worksheet_records', function (Blueprint $table) {
            $table->foreignId('farmer_id')->nullable()
                ->constrained('farmers')->nullOnDelete();
            $table->string('record_type', 20)->default('beneficiary');

            $table->index(
                ['worksheet_id', 'farmer_id'],
                'worksheet_records_farmer_index'
            );
            $table->index('record_type', 'worksheet_records_type_index');
        });

        Schema::table('interventions', function (Blueprint $table) {
            $table->foreignId('program_id')->nullable()
                ->constrained('programs')->nullOnDelete();
            $table->foreignId('worksheet_id')->nullable()
                ->constrained('worksheets')->nullOnDelete();

            $table->index('program_id', 'interventions_program_index');
            $table->index('worksheet_id', 'interventions_worksheet_index');
        });
    }

    public function down(): void
    {
        Schema::table('interventions', function (Blueprint $table) {
            $table->dropIndex('interventions_program_index');
            $table->dropIndex('interventions_worksheet_index');
            $table->dropConstrainedForeignId('worksheet_id');
            $table->dropConstrainedForeignId('program_id');
        });

        Schema::table('worksheet_records', function (Blueprint $table) {
            $table->dropIndex('worksheet_records_farmer_index');
            $table->dropIndex('worksheet_records_type_index');
            $table->dropConstrainedForeignId('farmer_id');
            $table->dropColumn('record_type');
        });
    }
};
