<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Schema Reconciliation (Production Hardening)
|--------------------------------------------------------------------------
|
| The live database predates the full migration history, so it is missing
| tables/indexes/constraints that a fresh install has (and vice versa).
| This migration brings a drifted install in line with the codebase WITHOUT
| touching existing records:
|
|   1. Recreates tables that exist in migrations but not on the live DB
|      (password_reset_tokens, sessions).
|   2. Adds the indexes the application queries every day so analytical
|      queries stay fast at 10k+ farmers / 50k+ interventions.
|   3. Hardens referential integrity (MySQL only — SQLite is skipped via
|      driver guard because ALTER TABLE ... DROP FOREIGN KEY is unsupported
|      there; fresh SQLite test DBs already match migration history).
|
| Every statement is guarded so this migration is a safe no-op on both fresh
| installs and already-correct databases.
*/

return new class extends Migration
{
    public function up(): void
    {
        $this->recreateMissingAuthTables();
        $this->addMissingIndexes();
        $this->hardenForeignKeys();
    }

    public function down(): void
    {
        // Intentionally leaves indexes/constraints in place; they only add
        // safety and speed. Reversal of a reconciliation is not meaningful.
    }

    private function recreateMissingAuthTables(): void
    {
        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }
    }

    private function addMissingIndexes(): void
    {
        $indexes = [
            'users'          => [
                ['users_agency_id_index', ['agency_id']],
                ['users_role_index', ['role']],
            ],
            'farmers'        => [
                ['farmers_sex_index', ['sex']],
                ['farmers_is_duplicate_index', ['is_duplicate']],
                ['farmers_created_at_index', ['created_at']],
            ],
            'interventions'  => [
                ['interventions_type_index', ['type']],
                ['interventions_funding_source_index', ['funding_source']],
                ['interventions_distribution_date_index', ['distribution_date']],
            ],
            'master_lists'   => [
                ['master_lists_status_index', ['status']],
                ['master_lists_uploaded_by_index', ['uploaded_by']],
            ],
            'system_logs'    => [
                ['system_logs_action_index', ['action']],
                ['system_logs_module_index', ['module']],
                ['system_logs_created_at_index', ['created_at']],
            ],
            'farmer_notifications' => [
                ['farmer_notifications_user_id_index', ['user_id']],
                ['farmer_notifications_is_read_index', ['is_read']],
            ],
        ];

        foreach ($indexes as $table => $defs) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($defs as [$name, $columns]) {
                if (Schema::hasIndex($table, $name)) {
                    continue;
                }

                Schema::table($table, function (Blueprint $table) use ($name, $columns) {
                    $table->index($columns, $name);
                });
            }
        }
    }

    private function hardenForeignKeys(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            // SQLite cannot ALTER an existing foreign key; fresh installs
            // already match the migration definitions.
            return;
        }

        // Deleting a user should never cascade into destroying their audit
        // trail or the master-list records they uploaded.
        $fks = [
            ['system_logs', 'system_logs_user_id_foreign', 'user_id', 'users', 'id'],
            ['master_lists', 'master_lists_uploaded_by_foreign', 'uploaded_by', 'users', 'id'],
        ];

        foreach ($fks as [$table, $fkName, $column, $refTable, $refColumn]) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            try {
                Schema::table($table, function (Blueprint $table) use ($fkName) {
                    $table->dropForeign($fkName);
                });
            } catch (\Throwable $e) {
                continue; // constraint not present live
            }

            Schema::table($table, function (Blueprint $table) use ($column, $refTable, $refColumn) {
                $table->foreign($column)
                    ->references($refColumn)
                    ->on($refTable)
                    ->nullOnDelete();
            });
        }

        // A barangay with farmer records must never be silently removed along
        // with the farmers bound to it.
        if (Schema::hasTable('farmers')) {
            try {
                Schema::table('farmers', function (Blueprint $table) {
                    $table->dropForeign('farmers_barangay_id_foreign');
                });
            } catch (\Throwable $e) {
                return;
            }

            Schema::table('farmers', function (Blueprint $table) {
                $table->foreign('barangay_id')
                    ->references('id')
                    ->on('barangays')
                    ->restrictOnDelete();
            });
        }
    }
};