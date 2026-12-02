<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Soft deletes for complaints
|--------------------------------------------------------------------------
|
| Admin-only deletion archives a complaint instead of destroying it, so the
| investigation and status-change history is always preserved. This is
| additive and does not touch any existing table.
|
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('complaints', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
