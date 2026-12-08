<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds nfc_tags.sort_order (drag & drop order of check points inside a site) and
 * numbers the existing tags 1..n per site in their current (oldest first) order.
 * $connection = null -> default connection (migration); 'tenant' -> artisan command.
 */
class NfcSortOrderSchema
{
    public static function apply(?string $connection = null): bool
    {
        $schema = Schema::connection($connection);

        if (! $schema->hasTable('nfc_tags') || $schema->hasColumn('nfc_tags', 'sort_order')) {
            return false;
        }

        $schema->table('nfc_tags', function ($table) {
            $table->unsignedInteger('sort_order')->default(0);
        });

        $db = DB::connection($connection);

        $db->table('nfc_tags')
            ->orderBy('site_id')->orderBy('id')
            ->get(['id', 'site_id'])
            ->groupBy('site_id')
            ->each(function ($tags) use ($db) {
                foreach ($tags->values() as $index => $tag) {
                    $db->table('nfc_tags')->where('id', $tag->id)->update(['sort_order' => $index + 1]);
                }
            });

        return true;
    }

    public static function revert(?string $connection = null): void
    {
        $schema = Schema::connection($connection);

        if ($schema->hasTable('nfc_tags') && $schema->hasColumn('nfc_tags', 'sort_order')) {
            $schema->table('nfc_tags', fn ($table) => $table->dropColumn('sort_order'));
        }
    }
}
