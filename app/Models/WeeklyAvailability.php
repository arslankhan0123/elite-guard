<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One record per employee (unique user_id): the Monday-Sunday pattern that repeats every week
 * until it is updated. shifts = ['monday' => ['9AM to 9PM Morning', ...], ...]
 */
class WeeklyAvailability extends Model
{
    public const DAYS = [
        'monday'    => 'Mon',
        'tuesday'   => 'Tue',
        'wednesday' => 'Wed',
        'thursday'  => 'Thu',
        'friday'    => 'Fri',
        'saturday'  => 'Sat',
        'sunday'    => 'Sun',
    ];

    protected $fillable = [
        'user_id',
        'shifts',
        'user_notes',
        'admin_notes',
        'status',
    ];

    protected $casts = [
        'shifts' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** Used in the header on every page, so a missing table (command not run yet) must not break it. */
    public static function pendingCount(): int
    {
        return (int) rescue(fn () => static::where('status', 'pending')->whereHas('user', fn ($q) => $q->whereNull('deleted_at'))->count(), 0, false);
    }
}
