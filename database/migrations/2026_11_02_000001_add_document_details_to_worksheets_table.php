<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('worksheets', function (Blueprint $table) {
            $table->string('document_title', 255)->nullable()->after('name');
            $table->string('province', 150)->nullable()->after('document_title');
            $table->string('municipality', 150)->nullable()->after('province');
            $table->date('document_date')->nullable()->after('municipality');
            $table->string('revision_number', 100)->nullable()->after('document_date');
            $table->string('prepared_by', 150)->nullable()->after('revision_number');
            $table->text('remarks')->nullable()->after('prepared_by');
        });
    }

    public function down(): void
    {
        Schema::table('worksheets', function (Blueprint $table) {
            $table->dropColumn([
                'document_title',
                'province',
                'municipality',
                'document_date',
                'revision_number',
                'prepared_by',
                'remarks',
            ]);
        });
    }
};
