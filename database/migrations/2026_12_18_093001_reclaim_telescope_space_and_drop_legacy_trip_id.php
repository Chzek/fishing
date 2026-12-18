<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * DB-1 & DB-2 (Option A):
     * 1. Truncate historical Laravel Telescope diagnostic tables (reclaims ~1.24 GB tablespace while
     *    keeping empty tables intact for local Sail /telescope usage).
     * 2. Drop vestigial integer records.trip_id column (expeditions associate catches by start..finish date window).
     */
    public function up(): void
    {
        // DB-1: Reclaim Telescope tablespace safely without dropping tables needed in local dev
        $telescopeTables = ['telescope_entries_tags', 'telescope_entries', 'telescope_monitoring'];
        $existingTelescope = array_filter($telescopeTables, static fn (string $t): bool => Schema::hasTable($t));

        if (!empty($existingTelescope)) {
            Schema::disableForeignKeyConstraints();
            try {
                foreach ($existingTelescope as $table) {
                    DB::statement("TRUNCATE TABLE `{$table}`");
                }
            } finally {
                Schema::enableForeignKeyConstraints();
            }
        }

        // DB-2 Option A: Drop legacy int trip_id column and its index from records
        if (Schema::hasTable('records') && Schema::hasColumn('records', 'trip_id')) {
            if ($this->hasIndex('records', 'records_trip_id_idx')) {
                Schema::table('records', function (Blueprint $table): void {
                    $table->dropIndex('records_trip_id_idx');
                });
            }

            Schema::table('records', function (Blueprint $table): void {
                $table->dropColumn('trip_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('records') && !Schema::hasColumn('records', 'trip_id')) {
            Schema::table('records', function (Blueprint $table): void {
                $table->integer('trip_id')->nullable()->after('caught');
                $table->index('trip_id', 'records_trip_id_idx');
            });
        }
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        $driver = DB::getDriverName();
        if ($driver !== 'mysql' && $driver !== 'mariadb') {
            return false;
        }

        $rows = DB::select(
            'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
            [$table, $indexName]
        );

        return !empty($rows);
    }
};
