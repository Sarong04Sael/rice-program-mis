<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Complaint Updates (append-only history)
|--------------------------------------------------------------------------
|
| Every investigation finding, dated remark, action taken, assignment and
| status change is appended here. Rows are never updated or deleted by the
| application, which preserves the complaint's full investigation and
| status-change history.
|
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaint_updates', function (Blueprint $table) {
            $table->id();

            $table->foreignId('complaint_id')
                ->constrained('complaints')->cascadeOnDelete();

            // nullOnDelete: removing a user account must not erase case history.
            $table->foreignId('user_id')->nullable()
                ->constrained('users')->nullOnDelete();

            $table->enum('type', [
                'assignment',
                'finding',
                'remark',
                'action',
                'status_change',
                'resolution',
                'verification',
            ]);

            $table->text('notes')->nullable();
            $table->string('status_from')->nullable();
            $table->string('status_to')->nullable();
            $table->dateTime('occurred_at');

            $table->timestamps();

            $table->index('complaint_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaint_updates');
    }
};
