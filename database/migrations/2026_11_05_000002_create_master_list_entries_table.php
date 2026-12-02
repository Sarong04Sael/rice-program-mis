<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_list_entries', function (Blueprint $table) {
            $table->id();

            $table->foreignId('master_list_id')
                ->constrained('master_lists')->cascadeOnDelete();
            $table->foreignId('worksheet_id')->nullable()
                ->constrained('worksheets')->nullOnDelete();

            $table->string('sheet_name', 100)->nullable();
            $table->unsignedInteger('row_number');
            $table->string('row_type', 20)->default('beneficiary');

            $table->string('first_name', 150)->nullable();
            $table->string('middle_name', 150)->nullable();
            $table->string('last_name', 150)->nullable();
            $table->string('suffix', 20)->nullable();

            $table->string('rsbsa_number', 50)->nullable();
            $table->string('rsbsa_status', 20)->default('missing');

            $table->string('barangay_name', 150)->nullable();
            $table->foreignId('barangay_id')->nullable()
                ->constrained('barangays')->nullOnDelete();

            $table->string('fca', 255)->nullable();
            $table->date('birthdate')->nullable();

            $table->string('farm_area_raw', 50)->nullable();
            $table->decimal('farm_area', 10, 4)->nullable();

            $table->string('sex_raw', 20)->nullable();
            $table->string('sex', 20)->nullable();

            $table->boolean('is_4ps')->nullable();
            $table->boolean('is_ip')->nullable();
            $table->boolean('is_arb')->nullable();
            $table->boolean('is_pwd')->nullable();
            $table->boolean('is_sc')->nullable();

            $table->decimal('quantity', 12, 2)->nullable();
            $table->date('date_received')->nullable();
            $table->string('geotag', 255)->nullable();

            $table->json('raw_payload')->nullable();

            $table->foreignId('farmer_id')->nullable()
                ->constrained('farmers')->nullOnDelete();
            $table->string('match_status', 20)->default('pending');
            $table->text('match_notes')->nullable();
            $table->timestamp('matched_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['master_list_id', 'sheet_name', 'row_number'],
                'mle_batch_sheet_row_unique'
            );
            $table->index('rsbsa_number', 'mle_rsbsa_index');
            $table->index(
                ['last_name', 'first_name', 'birthdate'],
                'mle_identity_index'
            );
            $table->index('match_status', 'mle_match_status_index');
            $table->index('row_type', 'mle_row_type_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_list_entries');
    }
};
