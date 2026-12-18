<?php

namespace App\Models;


use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'schedule_id',
        'site_id',
        'type',
        'weekly_run_sheet_id',
        'date',
        'shift_name',
        'start_time',
        'end_time',
    ];

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($shift) {
            if ($shift->isForceDeleting()) {
                // removed for good (Trash > Delete Permanently): clean up every related record
                $shift->deleteAssociatedScansAndTours();
            } else {
                // soft delete: related tours / run sheets / attendance go to Trash together with the shift
                $shift->trashAssociated();
            }
        });

        static::restoring(function ($shift) {
            $shift->restoreAssociated();
        });
    }

    // ───────────── related records (tours, tour items, run sheets, attendance) ─────────────

    private function associatedTourItemsQuery()
    {
        $userId = $this->schedule?->user_id;

        if (! ($userId && $this->site_id && $this->date)) {
            return null;
        }

        return SiteTourItem::where('user_id', $userId)
            ->where('site_id', $this->site_id)
            ->where('date', $this->date);
    }

    private function associatedRunSheets(string $scope = 'active')
    {
        $userId = $this->schedule?->user_id;
        $scoped = fn () => match ($scope) {
            'all'     => RunSheet::withTrashed(),
            'trashed' => RunSheet::onlyTrashed(),
            default   => RunSheet::query(),
        };

        $runSheets = $scoped()->where('shift_id', $this->id)->get();

        if ($runSheets->isEmpty() && $userId && $this->site_id && $this->date) {
            $runSheets = $scoped()->where('user_id', $userId)
                ->where('site_id', $this->site_id)
                ->where('date', $this->date)
                ->get();
        }

        return $runSheets;
    }

    /** Soft delete everything that belongs to this shift. */
    public function trashAssociated(): void
    {
        foreach (SiteTour::where('shift_id', $this->id)->get() as $siteTour) {
            $siteTour->delete(); // its tour items follow
        }

        $this->associatedTourItemsQuery()?->get()->each->delete();

        $this->associatedRunSheets()->each->delete();

        $this->attendances()->get()->each->delete();
    }

    /** Bring back what trashAssociated() removed (only rows deleted together with the shift). */
    public function restoreAssociated(): void
    {
        if (! $this->deleted_at) {
            return;
        }

        $from = $this->deleted_at->copy()->subMinute();

        SiteTour::onlyTrashed()->where('shift_id', $this->id)->where('deleted_at', '>=', $from)->get()->each->restore();

        $this->associatedTourItemsQuery()?->onlyTrashed()->where('deleted_at', '>=', $from)->get()->each->restore();

        $this->associatedRunSheets('trashed')->filter(fn ($rs) => $rs->deleted_at >= $from)->each->restore();

        $this->attendances()->onlyTrashed()->where('deleted_at', '>=', $from)->get()->each->restore();
    }

    /**
     * Permanent clean-up of site tours, site tour items, scans, images, runsheet scans, and attendances for this shift.
     */
    public function deleteAssociatedScansAndTours(): void
    {
        $userId = $this->schedule?->user_id;

        // 1. Delete site tours linked by shift_id (their items are removed with them)
        foreach (SiteTour::withTrashed()->where('shift_id', $this->id)->get() as $siteTour) {
            $siteTour->forceDelete();
        }

        // 2. Delete standalone SiteTourItems matching user_id, site_id, and date
        $extra = $this->associatedTourItemsQuery();
        if ($extra) {
            foreach ($extra->withTrashed()->get() as $item) {
                $item->forceDelete();
            }
        }

        // 3. Delete WeeklyRunSheetScans (and images) for this shift/date/user
        if ($this->type === 'runsheet' || $this->weekly_run_sheet_id) {
            $runSheetScansQuery = WeeklyRunSheetScan::query();
            if ($this->weekly_run_sheet_id) {
                $runSheetScansQuery->where('weekly_run_sheet_id', $this->weekly_run_sheet_id);
            }
            if ($userId) {
                $runSheetScansQuery->where('user_id', $userId);
            }
            if ($this->date) {
                $runSheetScansQuery->where('date', $this->date);
            }

            $runSheetScans = $runSheetScansQuery->get();
            foreach ($runSheetScans as $rsScan) {
                self::deleteStorageFile($rsScan->image);
                $rsScan->delete();
            }
        }

        // 4. Delete RunSheet & RunSheetScan records matching shift_id or user_id/site_id/date
        if ($this->id) {
            foreach ($this->associatedRunSheets('all') as $rs) {
                foreach ($rs->scans as $scan) {
                    self::deleteStorageFile($scan->image);
                    $scan->delete();
                }
                foreach ($rs->images as $imageRecord) {
                    self::deleteStorageFile($imageRecord->image_path);
                    $imageRecord->delete();
                }
                $rs->forceDelete();
            }
        }

        // 5. Delete SiteScan / SiteItemScan records matching user_id, site_id, and date
        if ($userId && $this->site_id && $this->date) {
            $siteItemScans = SiteItemScan::where('user_id', $userId)
                ->where('site_id', $this->site_id)
                ->where('date', $this->date)
                ->get();

            foreach ($siteItemScans as $sis) {
                self::deleteStorageFile($sis->image);
                $sis->delete();
            }

            $siteScans = SiteScan::where('user_id', $userId)
                ->where('site_id', $this->site_id)
                ->where('date', $this->date)
                ->get();

            foreach ($siteScans as $ss) {
                self::deleteStorageFile($ss->image);
                $ss->delete();
            }
        }

        // 6. Delete ShiftAttendance records for this shift
        foreach ($this->attendances()->withTrashed()->get() as $attendance) {
            self::deleteStorageFile($attendance->clock_in_image);
            self::deleteStorageFile($attendance->clock_out_image);
            $attendance->forceDelete();
        }
    }

    /**
     * Helper to delete a file from public disk storage
     */
    public static function deleteStorageFile(?string $urlOrPath): void
    {
        if (empty($urlOrPath) || str_starts_with($urlOrPath, 'data:')) {
            return;
        }

        $parsedPath = rawurldecode(parse_url($urlOrPath, PHP_URL_PATH) ?: $urlOrPath);
        $path       = ltrim(str_replace('\\', '/', $parsedPath), '/');

        if ($path === '' || str_contains($path, '..')) {
            return;
        }

        $relativePath = str_starts_with($path, 'storage/') ? substr($path, 8) : $path;

        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($relativePath)) {
            \Illuminate\Support\Facades\Storage::disk('public')->delete($relativePath);
            return;
        }

        // file stored directly inside public/ (only inside the public folder)
        $full = realpath(public_path($path));
        $root = realpath(public_path());
        if ($full && $root && str_starts_with($full, $root . DIRECTORY_SEPARATOR) && is_file($full)) {
            @unlink($full);
        }
    }

    /**
     * Get the schedule that owns the shift.
     */
    public function schedule()
    {
        return $this->belongsTo(Schedule::class)->withTrashed();
    }

    /**
     * Get the site assigned in this shift.
     */
    public function site()
    {
        return $this->belongsTo(Site::class)->withTrashed();
    }

    /**
     * Get the weekly runsheet assigned in this shift.
     */
    public function weeklyRunSheet()
    {
        return $this->belongsTo(WeeklyRunSheet::class, 'weekly_run_sheet_id')->withTrashed();
    }

    /**
     * Get all attendance records for this shift.
     */
    public function attendances()
    {
        return $this->hasMany(ShiftAttendance::class);
    }
}
