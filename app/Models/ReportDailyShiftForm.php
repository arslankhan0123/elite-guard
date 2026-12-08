<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ReportDailyShiftForm extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'shift_id',
        'security_company',
        'security_guard',
        'date',
        'shift_time',
        'location',
        'client',
        'weather_conditions',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class)->withTrashed();
    }

    public function patrolEntries()
    {
        return $this->hasMany(ReportDailyShiftFormPatrolEntry::class);
    }
}
