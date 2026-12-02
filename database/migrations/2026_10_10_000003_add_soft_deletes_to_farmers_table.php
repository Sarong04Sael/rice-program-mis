<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Soft deletes for farmers
|--------------------------------------------------------------------------
|
| Deletions from the Farmer Records module now move a record to the Trash
| instead of destroying it, so it can be restored (with Undo) or reviewed
| before the scheduled permanent cleanup after 30 days. This is additive and
| does not touch any existing table.
|
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farmers', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('farmers', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};