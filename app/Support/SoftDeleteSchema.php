<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Adds the deleted_at column to every soft-deletable table (idempotent).
 * $connection = null  -> current default connection (used by the migration)
 * $connection = 'tenant' -> used by the tenants:add-soft-deletes command
 */
class SoftDeleteSchema
{
    public static function tables(): array
    {
        $tables = collect(config('trash.modules', []))
            ->map(fn ($cfg) => (new $cfg['model'])->getTable())
            ->merge(config('trash.extra_tables', []))
            ->unique()
            ->values();

        return $tables->all();
    }

    /** @return array<string> tables that were changed */
    public static function apply(?string $connection = null): array
    {
        $schema  = $connection ? Schema::connection($connection) : Schema::getFacadeRoot();
        $changed = [];

        foreach (self::tables() as $table) {
            if ($schema->hasTable($table) && ! $schema->hasColumn($table, 'deleted_at')) {
                $schema->table($table, fn ($t) => $t->softDeletes());
                $changed[] = $table;
            }
        }

        return $changed;
    }

    public static function revert(?string $connection = null): void
    {
        $schema = $connection ? Schema::connection($connection) : Schema::getFacadeRoot();

        foreach (self::tables() as $table) {
            if ($schema->hasTable($table) && $schema->hasColumn($table, 'deleted_at')) {
                $schema->table($table, fn ($t) => $t->dropSoftDeletes());
            }
        }
    }
}
