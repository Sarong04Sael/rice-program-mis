<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('ai_duplicate_logs');

        // Clean up historical notification records tied to the removed
        // AI duplicate detection module so no dead links remain.
        DB::table('farmer_notifications')
            ->where('type', 'duplicate_detected')
            ->update([
                'title'   => '⚠ Duplicate Flagged',
                'message' => DB::raw("REPLACE(REPLACE(message, 'AI duplicate', 'duplicate'), 'AI ', '')"),
                'link'    => '/farmers?duplicate=1',
            ]);

        // Repoint system logs that referenced the removed AI modules.
        DB::table('system_logs')
            ->where('module', 'LIKE', '%AI%')
            ->orWhere('module', 'LIKE', '%assistant%')
            ->update([
                'module'      => 'General',
                'action'      => DB::raw("REPLACE(REPLACE(REPLACE(action, 'AI Assistant', 'System'), 'AI duplicate', 'duplicate'), 'AI ', '')"),
                'description' => DB::raw("REPLACE(REPLACE(REPLACE(description, 'AI Assistant', 'System'), 'AI duplicate', 'duplicate'), 'AI ', '')"),
            ]);
    }

    public function down(): void
    {
        Schema::create('ai_duplicate_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farmer_id')
                  ->constrained()->onDelete('cascade');
            $table->foreignId('matched_farmer_id')
                  ->nullable()
                  ->constrained('farmers')->onDelete('set null');
            $table->enum('confidence', ['high','medium','low','none'])
                  ->default('none');
            $table->text('reason')->nullable();
            $table->boolean('is_duplicate')->default(false);
            $table->boolean('resolved')->default(false);
            $table->foreignId('resolved_by')
                  ->nullable()
                  ->constrained('users')->onDelete('set null');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }
};