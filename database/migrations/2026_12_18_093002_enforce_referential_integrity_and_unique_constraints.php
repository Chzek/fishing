<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * DB-3:
     * 1. Clean orphaned FK references (fishing_rules.lake_id, lake_daily_weather.lakes_id, and defensive checks).
     * 2. Deduplicate crews(expeditions_id, anglers_id) and enforce UNIQUE constraints on crews & anglers.user_id.
     * 3. Backfill 1:1 fishing_rules.fish_breed_id links where species_name matches fish_breeds.name.
     * 4. Restore 15 missing foreign key constraints dropped during the UUID migration.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();
        if ($driver !== 'mysql' && $driver !== 'mariadb') {
            return;
        }

        // 1. Clean up orphaned child rows where the referenced parent no longer exists
        if (Schema::hasTable('fishing_rules') && Schema::hasTable('lakes')) {
            DB::statement('DELETE fr FROM fishing_rules fr LEFT JOIN lakes l ON fr.lake_id = l.id WHERE fr.lake_id IS NOT NULL AND l.id IS NULL');
        }
        if (Schema::hasTable('fishing_rules') && Schema::hasTable('fishing_zones')) {
            DB::statement('DELETE fr FROM fishing_rules fr LEFT JOIN fishing_zones fz ON fr.fishing_zone_id = fz.id WHERE fr.fishing_zone_id IS NOT NULL AND fz.id IS NULL');
        }
        if (Schema::hasTable('lake_daily_weather') && Schema::hasTable('lakes')) {
            DB::statement('DELETE w FROM lake_daily_weather w LEFT JOIN lakes l ON w.lakes_id = l.id WHERE w.lakes_id IS NOT NULL AND l.id IS NULL');
        }
        if (Schema::hasTable('crews') && Schema::hasTable('expeditions')) {
            DB::statement('DELETE c FROM crews c LEFT JOIN expeditions e ON c.expeditions_id = e.id WHERE c.expeditions_id IS NOT NULL AND e.id IS NULL');
        }
        if (Schema::hasTable('crews') && Schema::hasTable('anglers')) {
            DB::statement('DELETE c FROM crews c LEFT JOIN anglers a ON c.anglers_id = a.id WHERE c.anglers_id IS NOT NULL AND a.id IS NULL');
        }
        if (Schema::hasTable('posts') && Schema::hasTable('expeditions')) {
            DB::statement('DELETE p FROM posts p LEFT JOIN expeditions e ON p.expeditions_id = e.id WHERE p.expeditions_id IS NOT NULL AND e.id IS NULL');
        }

        // Null out any orphaned nullable FK references defensively before adding constraints
        $nullableRefs = [
            ['records', 'anglers_id', 'anglers'],
            ['records', 'lakes_id', 'lakes'],
            ['records', 'fish_breeds_id', 'fish_breeds'],
            ['records', 'lures_id', 'lures'],
            ['posts', 'anglers_id', 'anglers'],
            ['lakes', 'fishing_zone_id', 'fishing_zones'],
            ['anglers', 'user_id', 'users'],
            ['fish_breeds', 'fish_families_id', 'fish_families'],
            ['fishing_rules', 'fish_breed_id', 'fish_breeds'],
        ];

        foreach ($nullableRefs as [$table, $col, $refTable]) {
            if (Schema::hasTable($table) && Schema::hasTable($refTable) && Schema::hasColumn($table, $col)) {
                DB::statement("UPDATE `{$table}` t LEFT JOIN `{$refTable}` r ON t.`{$col}` = r.id SET t.`{$col}` = NULL WHERE t.`{$col}` IS NOT NULL AND r.id IS NULL");
            }
        }

        // 2. Deduplicate crews(expeditions_id, anglers_id), keeping the earliest entry
        if (Schema::hasTable('crews')) {
            $dupGroups = DB::select(
                'SELECT expeditions_id, anglers_id FROM crews WHERE expeditions_id IS NOT NULL AND anglers_id IS NOT NULL GROUP BY expeditions_id, anglers_id HAVING COUNT(*) > 1'
            );

            foreach ($dupGroups as $group) {
                $ids = DB::table('crews')
                    ->where('expeditions_id', $group->expeditions_id)
                    ->where('anglers_id', $group->anglers_id)
                    ->orderBy('created_at', 'asc')
                    ->orderBy('id', 'asc')
                    ->pluck('id')
                    ->all();

                if (count($ids) > 1) {
                    array_shift($ids); // keep the first row
                    DB::table('crews')->whereIn('id', $ids)->delete();
                }
            }

            if (!$this->hasIndex('crews', 'crews_expeditions_anglers_unique')) {
                Schema::table('crews', function (Blueprint $table): void {
                    $table->unique(['expeditions_id', 'anglers_id'], 'crews_expeditions_anglers_unique');
                });
            }
        }

        // Deduplicate anglers.user_id defensively and enforce 1:1 UNIQUE constraint
        if (Schema::hasTable('anglers')) {
            $dupUsers = DB::select(
                'SELECT user_id FROM anglers WHERE user_id IS NOT NULL GROUP BY user_id HAVING COUNT(*) > 1'
            );

            foreach ($dupUsers as $dup) {
                $ids = DB::table('anglers')
                    ->where('user_id', $dup->user_id)
                    ->orderBy('created_at', 'asc')
                    ->orderBy('id', 'asc')
                    ->pluck('id')
                    ->all();

                if (count($ids) > 1) {
                    array_shift($ids);
                    DB::table('anglers')->whereIn('id', $ids)->update(['user_id' => null]);
                }
            }

            if (!$this->hasIndex('anglers', 'anglers_user_id_unique')) {
                Schema::table('anglers', function (Blueprint $table): void {
                    $table->unique('user_id', 'anglers_user_id_unique');
                });
            }
        }

        // 3. Backfill 1:1 fishing_rules.fish_breed_id where species_name matches fish_breeds.name exactly
        if (Schema::hasTable('fishing_rules') && Schema::hasTable('fish_breeds')) {
            DB::statement(
                'UPDATE fishing_rules fr INNER JOIN fish_breeds fb ON fr.species_name = fb.name SET fr.fish_breed_id = fb.id WHERE fr.fish_breed_id IS NULL'
            );
        }

        // 4. Restore missing foreign key constraints idempotently
        $foreignKeys = [
            ['records', 'anglers_id', 'anglers', 'records_anglers_id_fk', 'SET NULL'],
            ['records', 'lakes_id', 'lakes', 'records_lakes_id_fk', 'SET NULL'],
            ['records', 'fish_breeds_id', 'fish_breeds', 'records_fish_breeds_id_fk', 'SET NULL'],
            ['records', 'lures_id', 'lures', 'records_lures_id_fk', 'SET NULL'],
            ['crews', 'expeditions_id', 'expeditions', 'crews_expeditions_id_fk', 'CASCADE'],
            ['crews', 'anglers_id', 'anglers', 'crews_anglers_id_fk', 'CASCADE'],
            ['posts', 'expeditions_id', 'expeditions', 'posts_expeditions_id_fk', 'CASCADE'],
            ['posts', 'anglers_id', 'anglers', 'posts_anglers_id_fk', 'SET NULL'],
            ['lakes', 'fishing_zone_id', 'fishing_zones', 'lakes_fishing_zone_id_fk', 'SET NULL'],
            ['anglers', 'user_id', 'users', 'anglers_user_id_fk', 'SET NULL'],
            ['fish_breeds', 'fish_families_id', 'fish_families', 'fish_breeds_fish_families_id_fk', 'SET NULL'],
            ['fishing_rules', 'fishing_zone_id', 'fishing_zones', 'fishing_rules_fishing_zone_id_fk', 'CASCADE'],
            ['fishing_rules', 'lake_id', 'lakes', 'fishing_rules_lake_id_fk', 'CASCADE'],
            ['fishing_rules', 'fish_breed_id', 'fish_breeds', 'fishing_rules_fish_breed_id_fk', 'SET NULL'],
            ['lake_daily_weather', 'lakes_id', 'lakes', 'lake_daily_weather_lakes_id_fk', 'CASCADE'],
        ];

        foreach ($foreignKeys as [$table, $col, $refTable, $fkName, $onDelete]) {
            if (
                Schema::hasTable($table)
                && Schema::hasTable($refTable)
                && Schema::hasColumn($table, $col)
                && !$this->hasForeignKeyOnColumn($table, $col)
            ) {
                DB::statement(
                    "ALTER TABLE `{$table}` ADD CONSTRAINT `{$fkName}` FOREIGN KEY (`{$col}`) REFERENCES `{$refTable}` (`id`) ON DELETE {$onDelete}"
                );
            }
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();
        if ($driver !== 'mysql' && $driver !== 'mariadb') {
            return;
        }

        $fkNames = [
            ['records', 'records_anglers_id_fk'],
            ['records', 'records_lakes_id_fk'],
            ['records', 'records_fish_breeds_id_fk'],
            ['records', 'records_lures_id_fk'],
            ['crews', 'crews_expeditions_id_fk'],
            ['crews', 'crews_anglers_id_fk'],
            ['posts', 'posts_expeditions_id_fk'],
            ['posts', 'posts_anglers_id_fk'],
            ['lakes', 'lakes_fishing_zone_id_fk'],
            ['anglers', 'anglers_user_id_fk'],
            ['fish_breeds', 'fish_breeds_fish_families_id_fk'],
            ['fishing_rules', 'fishing_rules_fishing_zone_id_fk'],
            ['fishing_rules', 'fishing_rules_lake_id_fk'],
            ['fishing_rules', 'fishing_rules_fish_breed_id_fk'],
            ['lake_daily_weather', 'lake_daily_weather_lakes_id_fk'],
        ];

        foreach ($fkNames as [$table, $fkName]) {
            if (Schema::hasTable($table) && $this->hasForeignKeyByName($table, $fkName)) {
                DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$fkName}`");
            }
        }

        if (Schema::hasTable('crews') && $this->hasIndex('crews', 'crews_expeditions_anglers_unique')) {
            Schema::table('crews', function (Blueprint $table): void {
                $table->dropUnique('crews_expeditions_anglers_unique');
            });
        }

        if (Schema::hasTable('anglers') && $this->hasIndex('anglers', 'anglers_user_id_unique')) {
            Schema::table('anglers', function (Blueprint $table): void {
                $table->dropUnique('anglers_user_id_unique');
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

    private function hasForeignKeyOnColumn(string $table, string $column): bool
    {
        $rows = DB::select(
            'SELECT 1 FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL LIMIT 1',
            [$table, $column]
        );

        return !empty($rows);
    }

    private function hasForeignKeyByName(string $table, string $constraintName): bool
    {
        $rows = DB::select(
            'SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = "FOREIGN KEY" LIMIT 1',
            [$table, $constraintName]
        );

        return !empty($rows);
    }
};
