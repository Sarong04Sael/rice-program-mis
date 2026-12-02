<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_lists', function (Blueprint $table) {
            $table->foreignId('program_id')->nullable()
                ->constrained('programs')->nullOnDelete();
            $table->foreignId('worksheet_id')->nullable()
                ->constrained('worksheets')->nullOnDelete();

            $table->string('source_type', 20)->default('csv');
            $table->string('checksum', 64)->nullable();

            $table->unsignedInteger('valid_records')->default(0);
            $table->unsignedInteger('invalid_records')->default(0);
            $table->unsignedInteger('matched_records')->default(0);
            $table->unsignedInteger('created_records')->default(0);
            $table->unsignedInteger('skipped_records')->default(0);

            $table->index('program_id', 'master_lists_program_index');
            $table->index('worksheet_id', 'master_lists_worksheet_index');
            $table->index('checksum', 'master_lists_checksum_index');
        });
    }

    public function down(): void
    {
        Schema::table('master_lists', function (Blueprint $table) {
            $table->dropIndex('master_lists_program_index');
            $table->dropIndex('master_lists_worksheet_index');
            $table->dropIndex('master_lists_checksum_index');
            $table->dropConstrainedForeignId('worksheet_id');
            $table->dropConstrainedForeignId('program_id');
            $table->dropColumn([
                'source_type',
                'checksum',
                'valid_records',
                'invalid_records',
                'matched_records',
                'created_records',
                'skipped_records',
            ]);
        });
    }
};
