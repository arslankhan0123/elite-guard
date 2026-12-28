<?php

namespace App\Support;

use App\Models\WeeklyAvailability;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Creates weekly_availabilities: one record per employee, a Monday-Sunday pattern that repeats every week.
 * It is filled from the latest week each employee submitted in availabilities (those rows are not changed).
 * $connection = null -> default connection (migration); 'tenant' -> artisan command.
 */
class WeeklyAvailabilitySchema
{
    private const TABLE = 'weekly_availabilities';

    public static function apply(?string $connection = null): bool
    {
        $schema = Schema::connection($connection);

        if (! $schema->hasTable('availabilities') || $schema->hasColumn(self::TABLE, 'shifts')) {
            return false;
        }

        // first version of this table had one record per week: take its data along, then rebuild it
        $oldWeeks = $schema->hasTable(self::TABLE) ? DB::connection($connection)->table(self::TABLE)->get() : collect();
        $records  = self::latestWeeks($connection, $oldWeeks);

        $schema->dropIfExists(self::TABLE);
        $schema->create(self::TABLE, function ($table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->json('shifts'); // {"monday": ["9AM to 9PM Morning"], ...}
            $table->text('user_notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->string('status', 20)->default('pending'); // pending, approved, rejected
            $table->timestamps();
        });

        foreach (array_chunk($records, 500) as $chunk) {
            DB::connection($connection)->table(self::TABLE)->insert($chunk);
        }

        return true;
    }

    private static function latestWeeks(?string $connection, $oldWeeks): array
    {
        $query = DB::connection($connection)->table('availabilities')->orderBy('date')->orderBy('id');

        if (Schema::connection($connection)->hasColumn('availabilities', 'deleted_at')) {
            $query->whereNull('deleted_at');
        }

        $weeks  = [];
        $monday = fn ($date) => Carbon::parse($date)->startOfWeek(Carbon::MONDAY)->toDateString();

        foreach ($query->get() as $row) {
            $weeks[$row->user_id][$monday($row->date)]['rows'][] = $row;
        }
        foreach ($oldWeeks as $old) {
            $weeks[$old->user_id][$monday($old->week_start_date)]['record'] = $old;
        }

        $records = [];
        foreach ($weeks as $userId => $userWeeks) {
            ksort($userWeeks);
            $latest = end($userWeeks);
            $rows   = collect($latest['rows'] ?? []);
            $old    = $latest['record'] ?? null;

            $shifts = array_fill_keys(array_keys(WeeklyAvailability::DAYS), []);
            foreach ($rows as $row) {
                $day   = strtolower(Carbon::parse($row->date)->englishDayOfWeek);
                $shift = trim($row->shift);
                if ($shift !== '' && ! in_array($shift, $shifts[$day], true)) {
                    $shifts[$day][] = $shift;
                }
            }

            $records[] = [
                'user_id'     => $userId,
                'shifts'      => json_encode($shifts),
                'user_notes'  => $old?->user_notes ?? ($rows->pluck('user_notes')->filter()->unique()->implode("\n") ?: null),
                'admin_notes' => $old?->admin_notes ?? ($rows->pluck('admin_notes')->filter()->unique()->implode("\n") ?: null),
                'status'      => $old?->status ?? ($rows->contains('status', 'pending')
                    ? 'pending'
                    : ($rows->contains('status', 'approved') ? 'approved' : 'rejected')),
                'created_at'  => now(),
                'updated_at'  => now(),
            ];
        }

        return $records;
    }

    public static function revert(?string $connection = null): void
    {
        Schema::connection($connection)->dropIfExists(self::TABLE);
    }
}
