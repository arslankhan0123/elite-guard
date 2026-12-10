<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Adds weekly_run_sheet_entries.quantity (how many times the same tour is done; default 1).
 * $connection = null -> default connection (migration); 'tenant' -> artisan command.
 */
class RunSheetEntryQuantitySchema
{
    public static function apply(?string $connection = null): bool
    {
        $schema = Schema::connection($connection);

        if (! $schema->hasTable('weekly_run_sheet_entries')) {
            return false;
        }

        if ($schema->hasColumn('weekly_run_sheet_entries', 'quantity')) {
            return false;
        }

        $schema->table('weekly_run_sheet_entries', fn ($table) => $table->unsignedSmallInteger('quantity')->default(1));

        return true;
    }

    public static function revert(?string $connection = null): void
    {
        $schema = Schema::connection($connection);

        if ($schema->hasTable('weekly_run_sheet_entries') && $schema->hasColumn('weekly_run_sheet_entries', 'quantity')) {
            $schema->table('weekly_run_sheet_entries', fn ($table) => $table->dropColumn('quantity'));
        }
    }
}
