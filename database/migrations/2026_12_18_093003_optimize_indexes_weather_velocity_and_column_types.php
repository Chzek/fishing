<?php

use Fishinglog\Services\WeatherTelemetryService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * DB-4, DB-5, DB-6, DB-7, DB-8 & DB-10:
     * - DB-4: Add records(deleted_at, caught) composite index & drop 7 strict left-prefix duplicate indexes.
     * - DB-5: Index remaining 9 synced tables (sync_status, updated_at), shrink sync_status to varchar(24),
     *         and align photos.sync_status default to 'pending_upstream'.
     * - DB-6: Add and backfill lake_daily_weather.pressure_velocity_3h so summary hydration skips hourly JSON.
     * - DB-7: Convert deprecated DOUBLE(M,D) columns to DECIMAL and backfill missing lakes.location POINTs.
     * - DB-8: Add FULLTEXT search indexes, covering notifications(notifiable_type, notifiable_id, read_at),
     *         and expeditions(deleted_at, start, finish).
     * - DB-10: Add PRIMARY KEY (email) on password_resets, align notifications.notifiable_id to char(36),
     *          and shrink records.client_id to varchar(64).
     */
    public function up(): void
    {
        $driver = DB::getDriverName();
        if ($driver !== 'mysql' && $driver !== 'mariadb') {
            return;
        }

        // ── DB-4: Composite soft-delete + caught sort index & redundant index pruning ──
        if (Schema::hasTable('records') && !$this->hasIndex('records', 'records_deleted_caught_idx')) {
            Schema::table('records', function (Blueprint $table): void {
                $table->index(['deleted_at', 'caught'], 'records_deleted_caught_idx');
            });
        }

        $redundantIndexes = [
            // [table, redundant_index, covering_index]
            ['records', 'records_caught_index', 'records_caught_lakes_anglers_idx'],
            ['records', 'records_anglers_id_foreign', 'records_anglers_caught_idx'],
            ['records', 'records_lakes_id_foreign', 'records_lakes_fish_breeds_idx'],
            ['records', 'records_fish_breeds_id_foreign', 'records_fish_breeds_length_idx'],
            ['angler_badges', 'angler_badges_anglers_id_index', 'angler_badges_anglers_id_badge_id_unique'],
            ['journal_entry_anglers', 'journal_entry_anglers_journal_entry_id_index', 'PRIMARY'],
            ['journal_entry_lakes', 'journal_entry_lakes_journal_entry_id_index', 'PRIMARY'],
        ];

        foreach ($redundantIndexes as [$table, $dropIdx, $coveringIdx]) {
            if (Schema::hasTable($table) && $this->hasIndex($table, $dropIdx) && $this->hasIndex($table, $coveringIdx)) {
                DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$dropIdx}`");
            }
        }

        // ── DB-5: Shrink sync_status to varchar(24), fix photos default, index remaining 9 synced tables ──
        $allSyncedTables = [
            'records',
            'lakes',
            'lures',
            'anglers',
            'expeditions',
            'photos',
            'fish_breeds',
            'fish_families',
            'lake_daily_weather',
            'users',
            'badges',
            'angler_badges',
            'crews',
            'posts',
            'fishing_zones',
            'fishing_rules',
            'journal_entries',
            'journal_pages',
        ];

        foreach ($allSyncedTables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'sync_status')) {
                DB::statement("ALTER TABLE `{$table}` MODIFY `sync_status` VARCHAR(24) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending_upstream'");
            }
        }

        $remainingSyncIndexTables = [
            'badges',
            'angler_badges',
            'crews',
            'posts',
            'fishing_zones',
            'fishing_rules',
            'fish_families',
            'journal_entries',
            'journal_pages',
        ];

        foreach ($remainingSyncIndexTables as $table) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            if (Schema::hasColumn($table, 'sync_status') && !$this->hasIndex($table, "{$table}_sync_status_idx")) {
                Schema::table($table, function (Blueprint $t) use ($table): void {
                    $t->index('sync_status', "{$table}_sync_status_idx");
                });
            }
            if (Schema::hasColumn($table, 'updated_at') && !$this->hasIndex($table, "{$table}_updated_at_idx")) {
                Schema::table($table, function (Blueprint $t) use ($table): void {
                    $t->index('updated_at', "{$table}_updated_at_idx");
                });
            }
        }

        // ── DB-6: Precomputed pressure_velocity_3h on lake_daily_weather ──
        if (Schema::hasTable('lake_daily_weather') && !Schema::hasColumn('lake_daily_weather', 'pressure_velocity_3h')) {
            Schema::table('lake_daily_weather', function (Blueprint $table): void {
                $table->decimal('pressure_velocity_3h', 6, 2)->nullable()->after('window_pressure_delta');
            });

            $service = app(WeatherTelemetryService::class);
            DB::table('lake_daily_weather')
                ->whereNull('pressure_velocity_3h')
                ->orderBy('id')
                ->chunk(100, function ($rows) use ($service): void {
                    foreach ($rows as $row) {
                        $hourly = is_string($row->hourly_telemetry)
                            ? json_decode($row->hourly_telemetry, true)
                            : null;
                        $delta = $row->window_pressure_delta !== null ? (float) $row->window_pressure_delta : null;
                        $intel = $service->calculatePressureVelocity(
                            is_array($hourly) ? $hourly : null,
                            $delta,
                            $row->pressure_trend
                        );

                        if ($intel['velocity_3h'] !== null) {
                            DB::table('lake_daily_weather')
                                ->where('id', $row->id)
                                ->update(['pressure_velocity_3h' => $intel['velocity_3h']]);
                        }
                    }
                });
        }

        // ── DB-7: Replace deprecated DOUBLE(M,D) with DECIMAL & backfill missing lakes.location ──
        if (Schema::hasTable('lakes')) {
            DB::statement('ALTER TABLE `lakes` MODIFY `latitude` DECIMAL(10,8) NULL, MODIFY `longitude` DECIMAL(11,8) NULL');
            if (Schema::hasColumn('lakes', 'location')) {
                // MySQL 8 SRID 4326 WKT uses (latitude longitude) axis order, matching matanyadaev/laravel-eloquent-spatial
                DB::statement("UPDATE `lakes` SET `location` = ST_GeomFromText(CONCAT('POINT(', `latitude`, ' ', `longitude`, ')'), 4326) WHERE `location` IS NULL AND `latitude` IS NOT NULL AND `longitude` IS NOT NULL");
            }
        }

        if (Schema::hasTable('records') && Schema::hasColumn('records', 'temperature')) {
            DB::statement('ALTER TABLE `records` MODIFY `temperature` DECIMAL(5,2) NULL');
        }

        // ── DB-8: FULLTEXT search indexes & covering notifications/expeditions indexes ──
        $fulltextDefs = [
            ['journal_entries', 'journal_entries_search_ft', ['title', 'body_markdown', 'highlights']],
            ['journal_pages', 'journal_pages_ocr_ft', ['raw_ocr_text']],
            ['lakes', 'lakes_search_ft', ['name', 'structure']],
            ['lures', 'lures_search_ft', ['name', 'brand', 'color']],
        ];

        foreach ($fulltextDefs as [$table, $idxName, $cols]) {
            if (Schema::hasTable($table) && !$this->hasIndex($table, $idxName)) {
                $colSql = implode(', ', array_map(static fn (string $c): string => "`{$c}`", $cols));
                DB::statement("ALTER TABLE `{$table}` ADD FULLTEXT INDEX `{$idxName}` ({$colSql})");
            }
        }

        if (Schema::hasTable('notifications')) {
            // DB-10: Align notifications.notifiable_id to char(36) matching users.id
            DB::statement('ALTER TABLE `notifications` MODIFY `notifiable_id` CHAR(36) COLLATE utf8mb4_unicode_ci NOT NULL');

            if (!$this->hasIndex('notifications', 'notifications_notifiable_read_idx')) {
                Schema::table('notifications', function (Blueprint $table): void {
                    $table->index(['notifiable_type', 'notifiable_id', 'read_at'], 'notifications_notifiable_read_idx');
                });
            }

            if ($this->hasIndex('notifications', 'notifications_notifiable_type_notifiable_id_index')) {
                DB::statement('ALTER TABLE `notifications` DROP INDEX `notifications_notifiable_type_notifiable_id_index`');
            }
        }

        if (Schema::hasTable('expeditions') && !$this->hasIndex('expeditions', 'expeditions_deleted_dates_idx')) {
            Schema::table('expeditions', function (Blueprint $table): void {
                $table->index(['deleted_at', 'start', 'finish'], 'expeditions_deleted_dates_idx');
            });
        }

        // ── DB-10: password_resets PRIMARY KEY & records.client_id sizing ──
        if (Schema::hasTable('password_resets') && !$this->hasIndex('password_resets', 'PRIMARY')) {
            // Keep latest token per email if any duplicates exist
            DB::statement(
                'DELETE p1 FROM password_resets p1 INNER JOIN password_resets p2 ON p1.email = p2.email AND COALESCE(p1.created_at, "1970-01-01") < COALESCE(p2.created_at, "1970-01-01")'
            );
            // If exact timestamp ties exist, clear duplicates cleanly via temp set
            $dupEmails = DB::select('SELECT email FROM password_resets GROUP BY email HAVING COUNT(*) > 1');
            foreach ($dupEmails as $d) {
                $keep = DB::table('password_resets')->where('email', $d->email)->first();
                DB::table('password_resets')->where('email', $d->email)->delete();
                if ($keep !== null) {
                    DB::table('password_resets')->insert((array) $keep);
                }
            }

            DB::statement('ALTER TABLE `password_resets` ADD PRIMARY KEY (`email`)');
            if ($this->hasIndex('password_resets', 'password_resets_email_index')) {
                DB::statement('ALTER TABLE `password_resets` DROP INDEX `password_resets_email_index`');
            }
        }

        if (Schema::hasTable('records') && Schema::hasColumn('records', 'client_id')) {
            DB::statement('ALTER TABLE `records` MODIFY `client_id` VARCHAR(64) COLLATE utf8mb4_unicode_ci NULL');
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();
        if ($driver !== 'mysql' && $driver !== 'mariadb') {
            return;
        }

        if (Schema::hasTable('records') && $this->hasIndex('records', 'records_deleted_caught_idx')) {
            Schema::table('records', function (Blueprint $table): void {
                $table->dropIndex('records_deleted_caught_idx');
            });
        }

        if (Schema::hasTable('expeditions') && $this->hasIndex('expeditions', 'expeditions_deleted_dates_idx')) {
            Schema::table('expeditions', function (Blueprint $table): void {
                $table->dropIndex('expeditions_deleted_dates_idx');
            });
        }

        foreach ([
            ['journal_entries', 'journal_entries_search_ft'],
            ['journal_pages', 'journal_pages_ocr_ft'],
            ['lakes', 'lakes_search_ft'],
            ['lures', 'lures_search_ft'],
        ] as [$table, $idx]) {
            if (Schema::hasTable($table) && $this->hasIndex($table, $idx)) {
                DB::statement("ALTER TABLE `{$table}` DROP INDEX `{$idx}`");
            }
        }

        if (Schema::hasTable('lake_daily_weather') && Schema::hasColumn('lake_daily_weather', 'pressure_velocity_3h')) {
            Schema::table('lake_daily_weather', function (Blueprint $table): void {
                $table->dropColumn('pressure_velocity_3h');
            });
        }
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        $rows = DB::select(
            'SELECT 1 FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1',
            [$table, $indexName]
        );

        return !empty($rows);
    }
};
