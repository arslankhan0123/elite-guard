<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Availability extends Model
{
    use HasFactory, SoftDeletes;

    /** Shifts always offered in the weekly form (any other shift already used in the table is added to these). */
    public const DEFAULT_SHIFTS = [
        '9AM to 9PM Morning',
        '9PM to 9AM Night',
        '6PM to 6AM Night',
    ];

    protected $fillable = [
        'user_id',
        'date',
        'shift',
        'user_notes',
        'admin_notes',
        'status',
    ];

    /**
     * Get the user that owns the availability.
     */
    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Which grid column a shift belongs to: 'day' or 'night'.
     */
    public static function period(?string $shift): string
    {
        $shift = strtolower((string) $shift);

        if (str_contains($shift, 'night') || str_contains($shift, 'evening')) {
            return 'night';
        }
        if (str_contains($shift, 'morning') || str_contains($shift, 'afternoon') || str_contains($shift, 'day')) {
            return 'day';
        }

        // no word to go by: a shift starting between 3PM and 11PM is a night shift
        return preg_match('/^\s*(\d{1,2})(?::\d{2})?\s*pm/', $shift, $m) && (int) $m[1] >= 3 && (int) $m[1] <= 11
            ? 'night'
            : 'day';
    }
}
