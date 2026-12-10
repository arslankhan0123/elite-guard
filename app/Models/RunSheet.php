<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class RunSheet extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'site_id',
        'shift_id',
        'weekly_run_sheet_entry_id',
        'date',
        'run_sheet_name',
        'start_time',
        'end_time',
        'duration',
        'job_type',
        'sequence',
        'runsheet_status',
        'occurrence_no',
        'occurrence',
    ];

    /**
     * Get the user that owns the run sheet.
     */
    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /**
     * Get the site assigned in this run sheet.
     */
    public function site()
    {
        return $this->belongsTo(Site::class)->withTrashed();
    }

    /**
     * Get the shift assigned in this run sheet.
     */
    public function shift()
    {
        return $this->belongsTo(Shift::class)->withTrashed();
    }

    /**
     * Get the weekly run sheet entry associated with this run sheet.
     */
    public function weeklyRunSheetEntry()
    {
        return $this->belongsTo(WeeklyRunSheetEntry::class, 'weekly_run_sheet_entry_id');
    }

    /**
     * Get the scans recorded for this run sheet.
     */
    public function scans()
    {
        return $this->hasMany(RunSheetScan::class);
    }

    /**
     * Get the images recorded for this run sheet.
     */
    public function images()
    {
        return $this->hasMany(RunSheetImage::class);
    }
}
