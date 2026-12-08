<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SiteItem extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'site_id',
        'start_time',
        'status',
        'type',
        'user_id',
        'reason',
        'end_time',
        'date',
        'app_date',
        'app_time',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'app_date' => 'date:Y-m-d',
        'status' => 'boolean',
    ];

    public function site()
    {
        return $this->belongsTo(Site::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function scans()
    {
        return $this->hasMany(SiteItemScan::class);
    }
}
