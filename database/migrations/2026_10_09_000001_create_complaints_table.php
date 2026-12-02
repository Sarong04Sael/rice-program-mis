<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Farmer Complaints
|--------------------------------------------------------------------------
|
| Additive table for the Farmer Complaints Management module. It references
| the existing farmers/barangays/users master data without altering any of
| those tables. Complainant snapshot columns (name / RSBSA / barangay /
| contact) let a complaint be recorded even when no registered farmer is
| matched, so a second farmer master list is never created.
|
| farmer_id / barangay_id / user foreign keys all use nullOnDelete so that
| deleting a farmer or a user account never destroys complaint history.
|
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();

            $table->string('reference_number')->unique();

            // Optional link to the existing farmer registry (never duplicated).
            $table->foreignId('farmer_id')->nullable()
                ->constrained('farmers')->nullOnDelete();

            // Complainant snapshot — captured at registration time.
            $table->string('complainant_name');
            $table->string('complainant_rsbsa_number')->nullable();
            $table->foreignId('barangay_id')->nullable()
                ->constrained('barangays')->nullOnDelete();
            $table->string('contact_number')->nullable();

            $table->enum('category', [
                'Low Yield',
                'Seeds',
                'Fertilizer',
                'Machinery',
                'Irrigation',
                'Livestock',
                'Fisheries',
                'Technical Support',
                'Other',
                'Others',
            ]);

            // Free-text description captured when "Others" is the category.
            $table->string('category_other', 150)->nullable()->after('category');

            $table->text('description');
            $table->text('remarks')->nullable();

            $table->dateTime('reported_at');
            $table->foreignId('reported_by')->nullable()
                ->constrained('users')->nullOnDelete();

            // Case handling.
            $table->foreignId('assigned_to')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('investigator_assigned_at')->nullable();

            // Farmer verification against the registry.
            $table->enum('verification_status', ['Unverified', 'Verified'])
                ->default('Unverified');
            $table->foreignId('verified_by')->nullable()
                ->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();

            $table->enum('status', [
                'Pending',
                'Under Verification',
                'Under Investigation',
                'Resolved',
                'Referred',
                'Closed',
            ])->default('Pending');

            // Resolution / referral details.
            $table->text('resolution')->nullable();
            $table->date('resolution_date')->nullable();
            $table->text('resolution_remarks')->nullable();
            $table->string('referral_destination')->nullable();
            $table->text('referral_reason')->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('category');
            $table->index('reported_at');
            $table->index('assigned_to');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};
