<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

/**
 * Creates schedule_drafts (shifts planned on the Schedules page, not published yet).
 * $connection = null -> default connection (migration); 'tenant' -> artisan command.
 */
class ScheduleDraftSchema
{
    public static function apply(?string $connection = null): bool
    {
        $schema = Schema::connection($connection);

        if (! $schema->hasTable('shifts') || $schema->hasTable('schedule_drafts')) {
            return false;
        }

        $schema->create('schedule_drafts', function ($table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('site_id')->constrained('sites')->cascadeOnDelete();
            $table->date('date');
            $table->string('shift_name');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'date']); // a guard is planned once per day
            $table->unique(['site_id', 'date']); // one draft per cell of the schedule
        });

        return true;
    }

    public static function revert(?string $connection = null): void
    {
        Schema::connection($connection)->dropIfExists('schedule_drafts');
    }
}
