<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SiteTour extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'site_id',
        'shift_id',
        'name',
        'description',
        'scheduled_days',
        'is_continuous',
        'schedule_type',
        'specific_times',
        'max_duration',
        'tag_type',
        'tags',
        'assigned_guards',
        'interval',
        'open_time',
        'grace_time',
        'user_id',
    ];

    protected $casts = [
        'scheduled_days' => 'array',
        'specific_times' => 'array',
        'tags' => 'array',
        'max_duration' => 'array',
        'assigned_guards' => 'array',
        'is_continuous' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($siteTour) {
            if ($siteTour->isForceDeleting()) {
                // permanent delete: tour items (with their scans / images) go too
                foreach ($siteTour->items()->withTrashed()->get() as $item) {
                    $item->forceDelete();
                }
            } else {
                // soft delete: the tour items go to Trash with it
                foreach ($siteTour->items()->get() as $item) {
                    $item->delete();
                }
            }
        });

        static::restoring(function ($siteTour) {
            if (! $siteTour->deleted_at) {
                return;
            }

            $siteTour->items()->onlyTrashed()
                ->where('deleted_at', '>=', $siteTour->deleted_at->copy()->subMinute())
                ->get()
                ->each->restore();
        });
    }

    public function site()
    {
        return $this->belongsTo(Site::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function items()
    {
        return $this->hasMany(SiteTourItem::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class)->withTrashed();
    }
}
