<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Schedule extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'week_start_date',
        'notes',
        'is_email_sent',
        'is_notification_sent',
    ];

    /**
     * Get the user assigned to this schedule.
     */
    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Get the shifts for this schedule.
     */
    public function shifts()
    {
        return $this->hasMany(Shift::class);
    }
}
