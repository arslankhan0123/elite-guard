<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Adds invoices.last_emailed_at / invoices.last_emailed_to (when and to whom the invoice was last emailed).
 * $connection = null -> default connection (migration); 'tenant' -> artisan command.
 */
class InvoiceEmailLogSchema
{
    public static function apply(?string $connection = null): bool
    {
        $schema = Schema::connection($connection);

        if (! $schema->hasTable('invoices')) {
            return false;
        }

        $changed = false;

        if (! $schema->hasColumn('invoices', 'last_emailed_at')) {
            $schema->table('invoices', fn ($table) => $table->timestamp('last_emailed_at')->nullable());
            $changed = true;
        }

        if (! $schema->hasColumn('invoices', 'last_emailed_to')) {
            $schema->table('invoices', fn ($table) => $table->string('last_emailed_to')->nullable());
            $changed = true;
        }

        return $changed;
    }

    public static function revert(?string $connection = null): void
    {
        $schema = Schema::connection($connection);

        foreach (['last_emailed_at', 'last_emailed_to'] as $column) {
            if ($schema->hasTable('invoices') && $schema->hasColumn('invoices', $column)) {
                $schema->table('invoices', fn ($table) => $table->dropColumn($column));
            }
        }
    }
}
