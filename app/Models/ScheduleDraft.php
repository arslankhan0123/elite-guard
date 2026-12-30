<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A shift planned on the Schedules page but not published yet. It lives outside the shifts table,
 * so the app, the alerts and the reports never see it. Publishing turns it into a real Shift.
 */
class ScheduleDraft extends Model
{
    protected $fillable = [
        'user_id',
        'site_id',
        'date',
        'shift_name',
        'start_time',
        'end_time',
        'created_by',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function site()
    {
        return $this->belongsTo(Site::class);
    }
}
