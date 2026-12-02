<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('system_logs', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable()->after('ip_address');
        });

        if (! Schema::hasIndex('system_logs', 'system_logs_archived_at_index')) {
            Schema::table('system_logs', function (Blueprint $table) {
                $table->index('archived_at', 'system_logs_archived_at_index');
            });
        }
    }

    public function down(): void
    {
        Schema::table('system_logs', function (Blueprint $table) {
            $table->dropIndex('system_logs_archived_at_index');
            $table->dropColumn('archived_at');
        });
    }
};