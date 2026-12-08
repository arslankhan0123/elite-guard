<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SiteTourItem extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'site_tour_id',
        'date',
        'start_time',
        'end_time',
        'type',
        'status',
        'reason',
        'user_id',
        'site_id',
    ];

    protected $casts = [
        // Tour items represent a calendar day, not a moment in time. Keeping the
        // serialized value date-only prevents midnight in the app timezone from
        // being converted to the previous UTC date in JSON responses.
        'date' => 'date:Y-m-d',
        'status' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        // images / scans are removed only when the item is deleted for good (soft delete keeps them for restore)
        static::forceDeleting(function ($item) {
            foreach ($item->images as $imageRecord) {
                Shift::deleteStorageFile($imageRecord->image_path);
                $imageRecord->delete();
            }

            foreach ($item->scans as $scanRecord) {
                Shift::deleteStorageFile($scanRecord->image);
                $scanRecord->delete();
            }
        });
    }

    public function siteTour()
    {
        return $this->belongsTo(SiteTour::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function site()
    {
        return $this->belongsTo(Site::class)->withTrashed();
    }

    public function scans()
    {
        return $this->hasMany(SiteTourItemScan::class, 'site_tour_item_id');
    }

    public function images()
    {
        return $this->hasMany(SiteTourItemImage::class, 'site_tour_item_id');
    }
}
