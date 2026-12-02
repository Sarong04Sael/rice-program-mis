<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_list_entries', function (Blueprint $table) {
            $table->timestamp('archived_at')->nullable();
            $table->index('archived_at', 'mle_archived_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('master_list_entries', function (Blueprint $table) {
            $table->dropIndex('mle_archived_at_index');
            $table->dropColumn('archived_at');
        });
    }
};
