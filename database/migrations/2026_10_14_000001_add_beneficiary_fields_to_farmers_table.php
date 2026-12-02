<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('farmers', function (Blueprint $table) {
            $table->string('fca')->nullable()->after('farm_area');
            $table->boolean('is_4ps')->default(false)->after('fca');
            $table->boolean('is_ip')->default(false)->after('is_4ps');
            $table->boolean('is_arb')->default(false)->after('is_ip');
            $table->boolean('is_pwd')->default(false)->after('is_arb');
            $table->boolean('is_sc')->default(false)->after('is_pwd');
        });
    }

    public function down(): void
    {
        Schema::table('farmers', function (Blueprint $table) {
            $table->dropColumn([
                'fca',
                'is_4ps',
                'is_ip',
                'is_arb',
                'is_pwd',
                'is_sc',
            ]);
        });
    }
};
