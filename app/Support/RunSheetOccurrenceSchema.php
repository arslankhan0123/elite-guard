<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Adds run_sheets.occurrence_no (1,2,3...) and run_sheets.occurrence ("1 of 5").
 * $connection = null -> default connection (migration); 'tenant' -> artisan command.
 */
class RunSheetOccurrenceSchema
{
    public static function apply(?string $connection = null): bool
    {
        $schema = Schema::connection($connection);

        if (! $schema->hasTable('run_sheets')) {
            return false;
        }

        $changed = false;

        if (! $schema->hasColumn('run_sheets', 'occurrence_no')) {
            $schema->table('run_sheets', fn ($table) => $table->unsignedSmallInteger('occurrence_no')->default(1));
            $changed = true;
        }

        if (! $schema->hasColumn('run_sheets', 'occurrence')) {
            $schema->table('run_sheets', fn ($table) => $table->string('occurrence', 20)->nullable());
            $changed = true;
        }

        return $changed;
    }

    public static function revert(?string $connection = null): void
    {
        $schema = Schema::connection($connection);

        foreach (['occurrence_no', 'occurrence'] as $column) {
            if ($schema->hasTable('run_sheets') && $schema->hasColumn('run_sheets', $column)) {
                $schema->table('run_sheets', fn ($table) => $table->dropColumn($column));
            }
        }
    }
}
