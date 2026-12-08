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
        'sort_order',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    protected static function booted(): void
    {
        // a new check point goes to the end of its site's order
        static::creating(function (NfcTag $tag) {
            if (! $tag->sort_order && $tag->site_id) {
                $tag->sort_order = (int) static::withTrashed()->where('site_id', $tag->site_id)->max('sort_order') + 1;
            }
        });
    }

    /** Order set by drag & drop on the site's check points page (fallback: oldest first). */
    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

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
