<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the role and agency_id columns to the users table.
     *
     * The original create_users_table migration (0001_01_01_000000) was shipped
     * without these columns, but the application code (User model, RoleMiddleware,
     * account management) already depends on them. This migration aligns the
     * migration history with the schema the application expects.
     *
     * Column existence is guarded so this migration is a no-op on databases where
     * the columns were already added (e.g. the existing live database).
     */
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        $hasRole   = Schema::hasColumn('users', 'role');
        $hasAgency = Schema::hasColumn('users', 'agency_id');

        if (!$hasRole || !$hasAgency) {
            Schema::table('users', function (Blueprint $table) use ($hasRole, $hasAgency) {
                if (!$hasRole) {
                    $table->enum('role', ['admin', 'staff'])->default('staff');
                }

                if (!$hasAgency) {
                    $table->unsignedBigInteger('agency_id')->nullable();
                }
            });
        }

        // Only attach the foreign-key constraint when we actually created the
        // column (fresh installs). Pre-existing databases already carry their
        // own schema and must remain untouched.
        if (!$hasAgency) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreign('agency_id')
                    ->references('id')
                    ->on('agencies')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('users')) {
            return;
        }

        if (Schema::hasColumn('users', 'agency_id')) {
            try {
                Schema::table('users', function (Blueprint $table) {
                    $table->dropForeign(['agency_id']);
                });
            } catch (\Throwable $e) {
                // No foreign-key constraint exists to drop.
            }
        }

        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'role')) {
                $table->dropColumn('role');
            }

            if (Schema::hasColumn('users', 'agency_id')) {
                $table->dropColumn('agency_id');
            }
        });
    }
};