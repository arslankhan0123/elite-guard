<?php

namespace App\Repositories;

use App\Models\ReportDailyShiftForm;
use App\Models\ReportDailyShiftFormPatrolEntry;
use App\Models\Shift;
use App\Models\SiteTourItem;
use App\Models\SiteTourItemScan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SiteTourItemRepository
{
    // Get site tour items assigned to a specific user
    public function getUserSiteTourItems($user, $start_date = null, $end_date = null, $shift_id = null)
    {
        $query = SiteTourItem::where('user_id', $user->id)
            ->with(['site.nfcTags', 'siteTour.shift']);
            
        // If a specific shift_id is provided, filter strictly by that shift.
        // This prevents overnight-shift tours from leaking into the next shift's results.
        if ($shift_id) {
            $query->whereHas('siteTour', function ($q) use ($shift_id) {
                $q->where('shift_id', $shift_id);
            });

            // Still respect date bounds if provided, for extra safety
            if ($start_date && $end_date) {
                // For overnight shifts the item date may be start_date - 1 or end_date + 1, so widen by 1 day
                $rangeStart = \Carbon\Carbon::parse($start_date)->subDay()->toDateString();
                $rangeEnd   = \Carbon\Carbon::parse($end_date)->addDay()->toDateString();
                $query->whereBetween('date', [$rangeStart, $rangeEnd]);
            }
        } else {
            // Fallback: date-based filtering with overnight shift support
            if ($start_date && $end_date) {
                $yesterday = \Carbon\Carbon::parse($start_date)->subDay()->toDateString();
                $query->where(function ($q) use ($start_date, $end_date, $yesterday) {
                    $q->whereBetween('date', [$start_date, $end_date])
                      ->orWhere(function ($sub) use ($yesterday) {
                          $sub->where('date', $yesterday)
                              ->whereHas('siteTour.shift', function ($shiftQuery) {
                                  $shiftQuery->whereColumn('end_time', '<', 'start_time');
                              });
                      });
                });
            } elseif ($start_date) {
                $yesterday = \Carbon\Carbon::parse($start_date)->subDay()->toDateString();
                $query->where(function ($q) use ($start_date, $yesterday) {
                    $q->where('date', '>=', $start_date)
                      ->orWhere(function ($sub) use ($yesterday) {
                          $sub->where('date', $yesterday)
                              ->whereHas('siteTour.shift', function ($shiftQuery) {
                                  $shiftQuery->whereColumn('end_time', '<', 'start_time');
                              });
                      });
                });
            } elseif ($end_date) {
                $query->where('date', '<=', $end_date);
            }
        }

        $items = $query->orderBy('date', 'asc')
            ->orderBy('start_time', 'asc')
            ->get();
            
        $itemIds = $items->pluck('id')->toArray();
        $scans = \App\Models\SiteTourItemScan::whereIn('site_tour_item_id', $itemIds)
            ->where('user_id', $user->id)
            ->get()
            ->groupBy('site_tour_item_id');

        // Round number of every item inside its site tour (shift): 1..N ordered by date + start time.
        // Used by each check point's "tour pattern" (all / first & last / even / odd / every 3rd).
        $roundMap = [];
        $tourIds  = $items->pluck('site_tour_id')->unique()->filter()->values();
        if ($tourIds->isNotEmpty()) {
            $allRounds = SiteTourItem::whereIn('site_tour_id', $tourIds)
                ->orderBy('date')->orderBy('start_time')->orderBy('id')
                ->get(['id', 'site_tour_id'])
                ->groupBy('site_tour_id');

            foreach ($allRounds as $rounds) {
                $total = $rounds->count();
                foreach ($rounds->values() as $i => $r) {
                    $roundMap[$r->id] = ['round' => $i + 1, 'total' => $total];
                }
            }
        }
        $skipIds = []; // rounds where none of the site's check points apply -> nothing to scan

        foreach ($items as $item) {
            // Calculate new start and end times based on siteTour's open_time and grace_time
            $openTime = 0;
            $graceTime = 0;
            if ($item->siteTour) {
                $openTime = (int) ($item->siteTour->open_time ?? 0);
                $graceTime = (int) ($item->siteTour->grace_time ?? 0);
            }

            if ($item->start_time) {
                $startTimeObj = \Carbon\Carbon::parse($item->start_time);
                $newStart = $startTimeObj->copy()->subMinutes($openTime)->format('H:i:s');
                $newEnd = $startTimeObj->copy()->addMinutes($graceTime)->format('H:i:s');

                $item->setAttribute('new_start_time', $newStart);
                $item->setAttribute('new_end_time', $newEnd);
            } else {
                $item->setAttribute('new_start_time', null);
                $item->setAttribute('new_end_time', null);
            }

            $totalTags = 0;
            $scannedTagsCount = 0;

            if ($item->site && $item->site->relationLoaded('nfcTags')) {
                $itemScans = isset($scans[$item->id]) ? $scans[$item->id]->keyBy('nfc_tag_id') : collect();

                $round      = $roundMap[$item->id]['round'] ?? 1;
                $roundTotal = $roundMap[$item->id]['total'] ?? 1;
                $item->setAttribute('round_number', $round);
                $item->setAttribute('round_total', $roundTotal);

                // Only the check points whose tour pattern matches this round
                $siteTags = $item->site->nfcTags->filter(fn ($tag) => $tag->appliesToRound($round, $roundTotal))->values();
                if ($siteTags->isEmpty() && $item->site->nfcTags->isNotEmpty()) {
                    $skipIds[$item->id] = true;
                }

                $totalTags = $siteTags->count();
                $scannedTagsCount = $itemScans->only($siteTags->pluck('id')->all())->count();

                // Clone the site and tags so they don't overwrite each other across different tour items
                $siteClone = clone $item->site;
                $nfcTagsClone = $siteTags->map(function ($tag) use ($itemScans) {
                    $clonedTag = clone $tag;
                    $clonedTag->setAttribute('is_scanned', $itemScans->has($clonedTag->id));
                    return $clonedTag;
                });
                
                $siteClone->setRelation('nfcTags', $nfcTagsClone);
                $item->setRelation('site', $siteClone);
            }

            $item->setAttribute('total_tags', $totalTags);
            $item->setAttribute('scanned_tags_count', $scannedTagsCount);
        }
        
        if ($skipIds) {
            $items = $items->reject(fn ($item) => isset($skipIds[$item->id]))->values();
        }

        // Extract shift info once (all items share the same SiteTour -> Shift)
        $shiftInfo = null;
        $firstShift = $items->first()?->siteTour?->shift ?? null;
        if ($firstShift) {
            $shiftInfo = [
                'id'         => $firstShift->id,
                'shift_name' => $firstShift->shift_name,
                'start_time' => $firstShift->start_time,
                'end_time'   => $firstShift->end_time,
            ];
        }

        // Extract SiteTour info once (open_time & grace_time are same for all items)
        $siteTourInfo = null;
        $firstSiteTour = $items->first()?->siteTour ?? null;
        
        $totalItems = $items->count();
        $scannedItems = $items->filter(function ($item) {
            return $item->getAttribute('scanned_tags_count') > 0;
        })->count();

        if ($firstSiteTour) {
            $siteTourInfo = [
                'id'            => $firstSiteTour->id,
                'name'          => $firstSiteTour->name,
                'open_time'     => $firstSiteTour->open_time,
                'grace_time'    => $firstSiteTour->grace_time,
                'total_items'   => $totalItems,
                'scanned_items' => $scannedItems,
            ];
        }

        return [
            'status'                  => true,
            'message'                 => 'Assigned site tour items retrieved successfully',
            'shift'                   => $shiftInfo,
            'site_tour'               => $siteTourInfo,
            'total_site_tour_items'   => $totalItems,
            'scanned_site_tour_items' => $scannedItems,
            'site_tour_items'         => $items,
        ];
    }
    
    public function storeScan($request, $user)
    {
        $data = $request->only([
            'site_tour_item_id',
            'nfc_tag_id',
            'site_id',
        ]);
        
        $data['date'] = \Carbon\Carbon::now(config('app.timezone', 'UTC'))->format('Y-m-d');
        $data['time'] = \Carbon\Carbon::now(config('app.timezone', 'UTC'))->toTimeString();
        $data['user_id'] = $user->id;

        $uploadedImages = [];

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('documents/SiteTourScans', 'public');
            $data['image'] = Storage::disk('public')->url($path);
        }

        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $file) {
                if ($file->isValid()) {
                    $path = $file->store('documents/SiteTourScans', 'public');
                    $uploadedImages[] = Storage::disk('public')->url($path);
                }
            }
        }

        $scan = DB::transaction(function () use ($data, $request, $uploadedImages, $user) {
            $siteTourItem = SiteTourItem::findOrFail($data['site_tour_item_id']);
            if ($request->exists('reason')) {
                $siteTourItem->update([
                    'reason' => $request->input('reason'),
                ]);
            }

            $scanRecord = SiteTourItemScan::create($data);

            foreach ($uploadedImages as $imageUrl) {
                \App\Models\SiteTourItemImage::create([
                    'site_tour_item_id' => $data['site_tour_item_id'],
                    'image_path' => $imageUrl,
                ]);
            }

            // Only when the app sends a summary: feed the guard's Daily Shift Report (summary + patrol time slot)
            if ($request->filled('summary')) {
                $this->syncDailyShiftReport($siteTourItem, $user, $request->input('summary'));
            }

            return $scanRecord;
        });

        $scan->load('siteTourItem.images');

        return [
            'status' => true,
            'message' => 'NFC tag scanned and saved successfully',
            'data' => $scan
        ];
    }

    /**
     * Create / update the Daily Shift Report form of this user + shift and add a new
     * patrol entry (tour point time range + the guard's summary) for this scan.
     *
     *  - one ReportDailyShiftForm per user + shift (updated on later scans, never duplicated)
     *  - a NEW patrol entry on every scan (time range and summary differ each time)
     *  - weather_conditions is left untouched (null on create)
     */
    private function syncDailyShiftReport(SiteTourItem $item, $user, ?string $summary): void
    {
        $item->loadMissing('siteTour');

        // site_tour_item -> site_tour_id -> site_tour -> shift_id -> shift
        $shiftId = $item->siteTour?->shift_id;
        $shift   = $shiftId ? Shift::with('site.company')->find($shiftId) : null;

        if (! $shift) {
            Log::warning('[ScanSummary] No shift found for site_tour_item ' . $item->id . ', daily shift report skipped.');
            return;
        }

        $site        = $shift->site;
        $companyName = $site?->company?->name;
        $shiftTime   = implode(' - ', array_filter([$shift->start_time, $shift->end_time]));

        $form = ReportDailyShiftForm::updateOrCreate(
            ['user_id' => $user->id, 'shift_id' => $shift->id],
            [
                'security_company' => $companyName ?? '',
                'client'           => $companyName ?? '',
                'security_guard'   => $user->name,
                'date'             => $shift->date,
                'shift_time'       => $shiftTime,
                'location'         => $site?->address ?: ($site?->name ?? ''),
            ]
        );

        ReportDailyShiftFormPatrolEntry::create([
            'report_daily_shift_form_id' => $form->id,
            'time_range' => implode(' - ', array_filter([$item->start_time, $item->end_time])) ?: null,
            'summary'    => $summary,
        ]);
    }
}
