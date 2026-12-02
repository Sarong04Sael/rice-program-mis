<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_list_entries', function (Blueprint $table) {
            $table->string('sex_raw', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('master_list_entries', function (Blueprint $table) {
            $table->string('sex_raw', 20)->nullable()->change();
        });
    }
};
