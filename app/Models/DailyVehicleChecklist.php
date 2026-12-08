<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DailyVehicleChecklist extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'site_id',
        'date',
        'time',
        'vehicle',
        'odometer_reading',
        'fuel',
        'assigned_site',
        'driver',
        'signature',
        'cosmetic_issues',
        'tires',
        'windows',
        'staff_care',
        'dash_lights_gauges',
        'documents',
        'engine',
        'oil_life_percentage',
        'equipment',
        'bwc_used_for_inspection',
        'issues_found',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function site()
    {
        return $this->belongsTo(Site::class)->withTrashed();
    }

    public function issueImages()
    {
        return $this->hasMany(DailyVehicleChecklistImage::class);
    }
}
