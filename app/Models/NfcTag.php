<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NfcTag extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'site_id',
        'uid',
        'name',
        'type',
        'status',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    public function site()
    {
        return $this->belongsTo(Site::class)->withTrashed();
    }

    public function timeClocks()
    {
        return $this->hasMany(TimeClock::class, 'nfc_tag_id');
    }

    public function siteScans()
    {
        return $this->hasMany(SiteScan::class);
    }

    public function siteItemScans()
    {
        return $this->hasMany(SiteItemScan::class);
    }
}
