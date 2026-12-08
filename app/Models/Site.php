<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Site extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id',
        'name',
        'email',
        'phone',
        'city',
        'country',
        'address',
        'latitude',
        'longitude',
        'start_time',
        'end_time',
        'interval',
        'open_time',
        'grace_time',
        'status',
    ];

    protected $casts = [
        'status'    => 'boolean',
        'latitude'  => 'float',
        'longitude' => 'float',
        'interval'   => 'integer',
        'open_time'  => 'integer',
        'grace_time' => 'integer',
    ];

    public function company()
    {
        return $this->belongsTo(Company::class)->withTrashed();
    }

    public function nfcTags()
    {
        return $this->hasMany(NfcTag::class)->orderBy('sort_order')->orderBy('id');
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'site_user')->withPivot('assigned_at')->withTimestamps();
    }

    public function runSheets()
    {
        return $this->hasMany(RunSheet::class);
    }

    public function siteTours()
    {
        return $this->hasMany(SiteTour::class);
    }

    public function scans()
    {
        return $this->hasMany(SiteScan::class);
    }

    public function siteItems()
    {
        return $this->hasMany(SiteItem::class);
    }

    public function siteItemScans()
    {
        return $this->hasMany(SiteItemScan::class);
    }
}
