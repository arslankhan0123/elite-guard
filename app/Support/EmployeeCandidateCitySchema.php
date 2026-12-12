<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Adds employee_candidates.city_id (nullable) -> links the employee to the City module.
 * $connection = null -> default connection (migration); 'tenant' -> artisan command.
 */
class EmployeeCandidateCitySchema
{
    public static function apply(?string $connection = null): bool
    {
        $schema = Schema::connection($connection);

        if (! $schema->hasTable('employee_candidates') || $schema->hasColumn('employee_candidates', 'city_id')) {
            return false;
        }

        $schema->table('employee_candidates', function ($table) {
            $table->unsignedBigInteger('city_id')->nullable()->index();
        });

        return true;
    }

    public static function revert(?string $connection = null): void
    {
        $schema = Schema::connection($connection);

        if ($schema->hasTable('employee_candidates') && $schema->hasColumn('employee_candidates', 'city_id')) {
            $schema->table('employee_candidates', function ($table) {
                $table->dropIndex(['city_id']);
                $table->dropColumn('city_id');
            });
        }
    }
}
