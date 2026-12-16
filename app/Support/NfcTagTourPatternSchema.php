<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Adds nfc_tags.tour_pattern (default 'all') - which site tour rounds this check point appears in.
 * $connection = null -> default connection (migration); 'tenant' -> artisan command.
 */
class NfcTagTourPatternSchema
{
    public static function apply(?string $connection = null): bool
    {
        $schema = Schema::connection($connection);

        if (! $schema->hasTable('nfc_tags') || $schema->hasColumn('nfc_tags', 'tour_pattern')) {
            return false;
        }

        $schema->table('nfc_tags', function ($table) {
            $table->string('tour_pattern', 20)->default('all');
        });

        return true;
    }

    public static function revert(?string $connection = null): void
    {
        $schema = Schema::connection($connection);

        if ($schema->hasTable('nfc_tags') && $schema->hasColumn('nfc_tags', 'tour_pattern')) {
            $schema->table('nfc_tags', function ($table) {
                $table->dropColumn('tour_pattern');
            });
        }
    }
}
