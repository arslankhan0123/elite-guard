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
        'tour_pattern',
    ];

    protected $casts = [
        'status' => 'boolean',
    ];

    /** Which site tour rounds (of a shift) this check point appears in. */
    public const TOUR_PATTERNS = [
        'all'        => 'All site tours (default)',
        'first_last' => 'First and last site tour',
        'even'       => 'Even site tours (2, 4, 6 ...)',
        'odd'        => 'Odd site tours (1, 3, 5 ...)',
        'every_3rd'  => 'Every 3rd site tour (3, 6, 9 ...)',
    ];

    /** Empty / unknown value falls back to "all". */
    public function setTourPatternAttribute($value): void
    {
        $this->attributes['tour_pattern'] = array_key_exists((string) $value, self::TOUR_PATTERNS) ? $value : 'all';
    }

    /** Short badge text, e.g. "Even tours". */
    public function tourPatternShort(): string
    {
        return match ($this->tour_pattern) {
            'first_last' => 'First & last tour',
            'even'       => 'Even tours',
            'odd'        => 'Odd tours',
            'every_3rd'  => 'Every 3rd tour',
            default      => 'All tours',
        };
    }

    /**
     * Does this check point belong to round $round (1-based) out of $total rounds?
     */
    public function appliesToRound(int $round, int $total): bool
    {
        return match ($this->tour_pattern) {
            'first_last' => $round === 1 || $round === $total,
            'even'       => $round % 2 === 0,
            'odd'        => $round % 2 === 1,
            'every_3rd'  => $round % 3 === 0,
            default      => true,
        };
    }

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
