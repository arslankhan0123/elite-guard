<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Lets a quotation carry a manually typed customer (no saved customer record needed).
 * $connection = null -> default connection (migration); 'tenant' -> artisan command.
 */
class QuotationManualCustomerSchema
{
    private const COLUMNS = ['customer_name', 'customer_email', 'customer_phone', 'customer_address'];

    public static function apply(?string $connection = null): bool
    {
        $schema = Schema::connection($connection);

        if (! $schema->hasTable('quotations')) {
            return false;
        }

        $changed = false;

        foreach (self::COLUMNS as $column) {
            if ($schema->hasColumn('quotations', $column)) {
                continue;
            }

            $schema->table('quotations', function ($table) use ($column) {
                $column === 'customer_address'
                    ? $table->text($column)->nullable()
                    : $table->string($column)->nullable();
            });
            $changed = true;
        }

        return $changed;
    }

    public static function revert(?string $connection = null): void
    {
        $schema = Schema::connection($connection);

        foreach (self::COLUMNS as $column) {
            if ($schema->hasTable('quotations') && $schema->hasColumn('quotations', $column)) {
                $schema->table('quotations', fn ($table) => $table->dropColumn($column));
            }
        }
    }
}
