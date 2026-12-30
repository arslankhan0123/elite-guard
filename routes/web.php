<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DegreeController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NfcTagController;
use App\Http\Controllers\OrientationController;
use App\Http\Controllers\PaySlipController;
use App\Http\Controllers\TaxDocumentController;
use App\Http\Controllers\PolicyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\OpenShiftController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\TaxDocController;
use App\Http\Controllers\TimeClockController;
use App\Http\Controllers\FrontendController;
use App\Http\Controllers\NoticeBoardController;
use App\Http\Controllers\PostEscController;
use App\Http\Controllers\WeeklyRunSheetController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\QuotationController;
use App\Http\Controllers\TaxController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CustomerController;
use App\Models\Company;
use App\Models\Employee;
use App\Models\NfcTag;
use App\Models\Site;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/privacy-policy', [FrontendController::class, 'privacyPolicy'])->name('privacy-policy');
Route::get('/terms-conditions', [FrontendController::class, 'termsConditions'])->name('terms-conditions');
Route::get('/security-protocol', [FrontendController::class, 'securityProtocol'])->name('security-protocol');
Route::get('/career-portal', [FrontendController::class, 'careerPortal'])->name('career-portal');
Route::get('/operational-faq', [FrontendController::class, 'operationalFaq'])->name('operational-faq');
Route::get('/about', [FrontendController::class, 'about'])->name('about');
Route::get('/services', [FrontendController::class, 'services'])->name('services');
Route::get('/contact', [FrontendController::class, 'contact'])->name('contact');

Route::get('/architecture', function () {
    return view('architecture');
})->name('architecture');

Route::middleware(['auth', 'verified', 'superadmin'])->group(function () {
    Route::get('/dashboard', function () {
        $companyCount = \App\Models\Company::count();
        $siteCount = \App\Models\Site::count();
        $nfcCount = \App\Models\NfcTag::count();
        $employeeCount = \App\Models\Employee::count();
        $pendingOpenShiftClaimsCount = \App\Models\OpenShiftClaim::where('status', 'pending')->count();
        $pendingAvailCount = \App\Models\WeeklyAvailability::pendingCount();
        $todayAttendanceCount = \App\Models\ShiftAttendance::whereDate('clock_in_at', \Carbon\Carbon::today())->count();

        // System Health extra counts
        $dispatchCount = \App\Models\Dispatch::count();
        $openShiftCount = \App\Models\OpenShift::count();
        $availabilityCount = rescue(fn () => \App\Models\WeeklyAvailability::count(), 0, false);
        $runsheetCount = \App\Models\WeeklyRunSheet::count();
        $policyCount = \App\Models\Policy::count();
        $orientationCount = \App\Models\Orientation::count();
        $noticeBoardCount = \App\Models\NoticeBoard::count();
        $postEscCount = \App\Models\PostEsc::count();

        return view('dashboard', compact(
            'companyCount', 'siteCount', 'nfcCount', 'employeeCount', 
            'pendingOpenShiftClaimsCount', 'pendingAvailCount', 'todayAttendanceCount',
            'dispatchCount', 'openShiftCount', 'availabilityCount', 'runsheetCount',
            'policyCount', 'orientationCount', 'noticeBoardCount', 'postEscCount'
        ));
    })->name('dashboard');

    // ─── Daily Tours page (shift-wise, same data as dashboard's Daily Shift Site Tours) ───
    Route::get('/daily-tours', function () {
        $tz = \App\Models\Setting::get('timezone', config('app.timezone', 'UTC'));
        $dateParam     = request('date');
        $selectedDate  = $dateParam
            ? \Carbon\Carbon::parse($dateParam, $tz)
            : \Carbon\Carbon::now($tz);
        $selectedDateStr = $selectedDate->toDateString();

        // ─── Shared helpers (same tag rules as System Reports) ───
        // Shift window: an overnight shift runs from (date + start) to (date+1 + end).
        $shiftWindow = function ($shift, $startDateStr, $isOvernight) {
            if (! $shift->start_time || ! $shift->end_time) {
                return [null, null];
            }
            $ws = \Carbon\Carbon::parse($startDateStr . ' ' . $shift->start_time);
            $endDay = $isOvernight
                ? \Carbon\Carbon::parse($startDateStr)->addDay()->toDateString()
                : $startDateStr;
            return [$ws, \Carbon\Carbon::parse($endDay . ' ' . $shift->end_time)];
        };
        $rowStartAt = function ($row) {
            if (! $row->date) {
                return null;
            }
            $d = \Carbon\Carbon::parse($row->date)->toDateString();
            return \Carbon\Carbon::parse($d . ' ' . ($row->start_time ?: '00:00:00'));
        };
        // A tour belongs to a shift only if it STARTS inside the shift's window.
        $inWindow = function ($row, $ws, $we) use ($rowStartAt) {
            if (! $ws || ! $we || ! $row->start_time) {
                return true;
            }
            $at = $rowStartAt($row);
            return $at && $at->gte($ws) && $at->lt($we);
        };
        // One tour row. $requiredIds = tags selected on the site tour (null => all site tags).
        $buildTour = function ($row, $requiredIds = null, $round = null, $roundTotal = null) use ($tz) {
            $siteTags = $row->site?->nfcTags ?? collect();
            $required = (is_array($requiredIds) && count($requiredIds) > 0)
                ? $siteTags->filter(fn ($t) => in_array($t->id, $requiredIds))
                : $siteTags;
            // Each check point's tour pattern (all / first & last / even / odd / every 3rd) decides if it belongs to this round
            if ($round) {
                $required = $required->filter(fn ($t) => $t->appliesToRound($round, $roundTotal));
            }
            $requiredList = $required->pluck('id')->all();
            $totalTags    = count($requiredList);
            $scannedTags  = $row->scans
                ? $row->scans->pluck('nfc_tag_id')->unique()->filter(fn ($id) => in_array($id, $requiredList))->count()
                : 0;
            $tp = $totalTags > 0 ? round(($scannedTags / $totalTags) * 100) : 0;
            // Tour has ended? (an end time at/before the start time means it finishes after midnight)
            $tourEnded = false;
            if ($row->date && $row->end_time) {
                $dayStr  = \Carbon\Carbon::parse($row->date)->toDateString();
                $tStart  = \Carbon\Carbon::parse($dayStr . ' ' . ($row->start_time ?: '00:00:00'), $tz);
                $tEnd    = \Carbon\Carbon::parse($dayStr . ' ' . $row->end_time, $tz);
                if ($tEnd->lessThanOrEqualTo($tStart)) { $tEnd->addDay(); }
                $tourEnded = $tEnd->lt(\Carbon\Carbon::now($tz));
            }
            // 3 categories: Completed (all tags) / Partial (some tags) / Missed (no tags and the tour time is over).
            // A tour that has not reached its end time yet and has no scans is just "Pending".
            if ($totalTags === 0)               { $ts = 'No Tags'; }
            elseif ($scannedTags >= $totalTags) { $ts = 'Completed'; }
            elseif ($scannedTags > 0)           { $ts = 'Partial'; }
            elseif ($tourEnded)                 { $ts = 'Missed'; }
            else                                { $ts = 'Pending'; }
            $time = ($row->start_time && $row->end_time)
                ? \Carbon\Carbon::parse($row->start_time)->format('g:i A') . ' - ' . \Carbon\Carbon::parse($row->end_time)->format('g:i A')
                : '';
            return [
                'site_name'    => $row->site?->name ?? 'N/A',
                'time'         => $time,
                'date'         => $row->date ? \Carbon\Carbon::parse($row->date)->format('d M') : '',
                'total_tags'   => $totalTags,
                'scanned_tags' => $scannedTags,
                'percent'      => $tp,
                'status'       => $ts,
            ];
        };
        // Shift summary counted in TOURS: completed tours / total tours.
        $summarize = function ($tours) {
            $total   = $tours->count();
            $done    = $tours->where('status', 'Completed')->count();
            $partial = $tours->where('status', 'Partial')->count();
            $missed  = $tours->where('status', 'Missed')->count();
            $percent = $total > 0 ? round(($done / $total) * 100) : 0;
            if ($total === 0)                   { $status = 'No Items'; }
            elseif ($done >= $total)            { $status = 'Completed'; }
            elseif ($done > 0 || $partial > 0)  { $status = 'Partial'; }
            elseif ($missed > 0)                { $status = 'Missed'; }
            else                                { $status = 'Pending'; }
            return [$done, $total, $percent, $status];
        };

        $prevDateStr = \Carbon\Carbon::parse($selectedDateStr)->subDay()->toDateString();
        // Overnight = end time on/before start time (shift crosses midnight)
        $isOvernightShift = function ($shift) {
            return $shift->start_time && $shift->end_time
                && \Carbon\Carbon::parse($shift->end_time)->lessThanOrEqualTo(\Carbon\Carbon::parse($shift->start_time));
        };
        // Only shifts that START on the selected date (overnight shifts of the previous day are NOT shown here;
        // pick that earlier date to see them). An overnight shift of the selected date still shows its full tours.
        $keepShift = function ($shift) use ($selectedDateStr) {
            return \Carbon\Carbon::parse($shift->date)->toDateString() === $selectedDateStr;
        };

        $dailyShiftTours = collect();
        try {
            $dailyShifts = \App\Models\Shift::with(['site', 'schedule.user'])
                ->whereIn('date', [$prevDateStr, $selectedDateStr])
                ->where('type', 'site')
                ->whereNotNull('site_id')
                ->get()
                ->filter($keepShift)
                ->sortBy(fn ($sh) => \Carbon\Carbon::parse($sh->date)->toDateString() . ' ' . $sh->start_time)
                ->values();

            foreach ($dailyShifts as $shift) {
                $user = $shift->schedule?->user;
                $site = $shift->site;
                $shiftDate = \Carbon\Carbon::parse($shift->date)->toDateString();   // day the shift STARTS
                $carriedOver = $shiftDate !== $selectedDateStr;                          // started yesterday

                // Overnight shift? (end time is on/earlier than start time => crosses midnight)
                $isOvernight = false;
                if ($shift->start_time && $shift->end_time) {
                    $isOvernight = \Carbon\Carbon::parse($shift->end_time)
                        ->lessThanOrEqualTo(\Carbon\Carbon::parse($shift->start_time));
                }

                // Overnight shift: tours after midnight carry the next calendar date, so fetch
                // both days, then keep only tours that START inside this shift's window
                // (e.g. 7 PM today -> 7 AM tomorrow). Otherwise last night's tours (12 AM-7 AM
                // today) and tomorrow's day tours leak into this shift.
                $itemDates = [$shiftDate];
                if ($isOvernight) {
                    $itemDates[] = \Carbon\Carbon::parse($shiftDate)->addDay()->toDateString();
                }
                [$winStart, $winEnd] = $shiftWindow($shift, $shiftDate, $isOvernight);

                $items = \App\Models\SiteTourItem::with(['site.nfcTags', 'scans', 'siteTour'])
                    ->where('site_id', $shift->site_id)
                    ->whereIn('date', $itemDates)
                    ->get()
                    ->filter(fn ($it) => $inWindow($it, $winStart, $winEnd))
                    ->values();

                // Prefer the assigned guard's tours; if none are tied to that guard, keep the site's.
                if ($user) {
                    $mine = $items->where('user_id', $user->id)->values();
                    if ($mine->isNotEmpty()) {
                        $items = $mine;
                    }
                }
                $items = $items->sortBy(fn ($it) => optional($rowStartAt($it))->timestamp ?? 0)->values();

                // Tags required = tags chosen on the site tour (same as System Reports).
                // Round number (1..N) of every site tour of this shift - rounds where none of the site's
                // check points apply (see each check point's tour pattern) have nothing to scan and are left out.
                $nRounds = $items->count();
                $tours = $items->values()
                    ->map(fn ($it, $i) => [$it, $i + 1])
                    ->filter(function ($p) use ($nRounds) {
                        $siteTags = $p[0]->site?->nfcTags ?? collect();
                        return $siteTags->isEmpty() || $siteTags->contains(fn ($t) => $t->appliesToRound($p[1], $nRounds));
                    })
                    ->map(fn ($p) => $buildTour($p[0], $p[0]->siteTour?->tags, $p[1], $nRounds))
                    ->values();
                [$scannedItems, $totalItems, $percent, $status] = $summarize($tours);

                $timeRange = 'N/A';
                if ($shift->start_time && $shift->end_time) {
                    $sTime = \Carbon\Carbon::parse($shift->start_time)->format('g:i A');
                    $eTime = \Carbon\Carbon::parse($shift->end_time)->format('g:i A');
                    $timeRange = "{$sTime} \u{2013} {$eTime}";
                }

                $dailyShiftTours->push([
                    'shift_id'     => $shift->id,
                    'shift_name'   => $shift->shift_name ?: 'Regular Shift',
                    'site_name'    => $site?->name ?? 'N/A',
                    'guard_name'   => $user?->name ?? 'Unassigned',
                    'time_range'   => $timeRange,
                    'is_overnight' => $isOvernight,
                    'carried_over' => $carriedOver,
                    'start_date'   => \Carbon\Carbon::parse($shiftDate)->format('d M'),
                    'end_date'     => $isOvernight ? \Carbon\Carbon::parse($shiftDate)->addDay()->format('d M') : null,
                    'scanned'      => $scannedItems,
                    'total'        => $totalItems,
                    'percent'      => $percent,
                    'status'       => $status,
                    'tours'        => $tours,
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('shift_site_tours_page error: ' . $e->getMessage(), [
                'file' => $e->getFile(), 'line' => $e->getLine(),
            ]);
            $dailyShiftTours = collect();
        }

        // ─── Daily Shift Runsheets (type = 'runsheet') for the same date ───
        $dailyShiftRunsheets = collect();
        try {
            // Shift-first: take runsheet-type shifts whose shift.date is the selected
            // date, then pull ALL that shift's run_sheet tours by shift_id - regardless
            // of each tour's own date - so overnight tours that rolled over to the next
            // day are still counted under the shift's start date.
            $runsheetShifts = \App\Models\Shift::with(['schedule.user', 'site'])
                ->whereIn('date', [$prevDateStr, $selectedDateStr])
                ->where(function ($q) {
                    $q->where('type', 'runsheet')->orWhereNotNull('weekly_run_sheet_id');
                })
                ->get()
                ->filter($keepShift)
                ->sortBy(fn ($sh) => \Carbon\Carbon::parse($sh->date)->toDateString() . ' ' . $sh->start_time)
                ->values();

            foreach ($runsheetShifts as $shift) {
                $shiftDate   = \Carbon\Carbon::parse($shift->date)->toDateString();
                $carriedOver = $shiftDate !== $selectedDateStr;
                $rows = \App\Models\RunSheet::with(['scans', 'site.nfcTags', 'user'])
                    ->where('shift_id', $shift->id)
                    ->get();

                // Fallback for runsheet tours not linked by shift_id: guard + shift window
                if ($rows->isEmpty() && $shift->schedule?->user_id) {
                    $rsDates = [$shiftDate, \Carbon\Carbon::parse($shiftDate)->addDay()->toDateString()];
                    [$rsWs, $rsWe] = $shiftWindow($shift, $shiftDate, $isOvernightShift($shift));
                    $rows = \App\Models\RunSheet::with(['scans', 'site.nfcTags', 'user'])
                        ->where('user_id', $shift->schedule->user_id)
                        ->whereNull('shift_id')
                        ->whereIn('date', $rsDates)
                        ->get()
                        ->filter(fn ($r) => $inWindow($r, $rsWs, $rsWe))
                        ->values();
                }

                // Chronological order across both days of an overnight shift
                $rows = $rows->sort(function ($a, $b) use ($rowStartAt) {
                    $c = (optional($rowStartAt($a))->timestamp ?? 0) <=> (optional($rowStartAt($b))->timestamp ?? 0);
                    return $c !== 0 ? $c : ((int) $a->sequence) <=> ((int) $b->sequence);
                })->values();

                $user = $shift->schedule?->user ?? $rows->first()?->user;

                // Each run_sheet row is a tour; completed = every site tag scanned
                $rsTours = $rows->map(function ($r) use ($buildTour) {
                    $t = $buildTour($r);
                    $t['sequence'] = $r->sequence;
                    return $t;
                })->values();
                [$rsScanned, $rsTotal, $rsPercent, $rsStatus] = $summarize($rsTours);

                // Overnight: shift end on/before start, or its tours span two dates
                $dateSpan = $rows->map(fn ($r) => \Carbon\Carbon::parse($r->date)->toDateString())->unique();
                $isOvernightRs = $dateSpan->count() > 1;
                if (! $isOvernightRs && $shift->start_time && $shift->end_time) {
                    $isOvernightRs = \Carbon\Carbon::parse($shift->end_time)
                        ->lessThanOrEqualTo(\Carbon\Carbon::parse($shift->start_time));
                }

                $rsTimeRange = 'N/A';
                if ($shift->start_time && $shift->end_time) {
                    $sTime = \Carbon\Carbon::parse($shift->start_time)->format('g:i A');
                    $eTime = \Carbon\Carbon::parse($shift->end_time)->format('g:i A');
                    $rsTimeRange = "{$sTime} \u{2013} {$eTime}";
                }

                // A runsheet can span several sites; show the single name or a count
                $siteNames = $rows->map(fn ($r) => $r->site?->name)->filter()->unique()->values();
                if ($siteNames->count() > 1) {
                    $rsSiteName = 'Multiple (' . $siteNames->count() . ' sites)';
                } elseif ($siteNames->count() === 1) {
                    $rsSiteName = $siteNames->first();
                } else {
                    $rsSiteName = $shift->site?->name ?? 'N/A';
                }

                $rsName = $rows->first()?->run_sheet_name ?: ($shift->shift_name ?: 'Runsheet');

                $dailyShiftRunsheets->push([
                    'shift_id'     => $shift->id,
                    'shift_name'   => $rsName,
                    'site_name'    => $rsSiteName,
                    'guard_name'   => $user?->name ?? 'Unassigned',
                    'time_range'   => $rsTimeRange,
                    'is_overnight' => $isOvernightRs,
                    'end_date'     => $isOvernightRs
                        ? ($dateSpan->count() > 1
                            ? \Carbon\Carbon::parse($rows->map(fn ($r) => \Carbon\Carbon::parse($r->date))->max())->format('d M')
                            : \Carbon\Carbon::parse($shiftDate)->addDay()->format('d M'))
                        : null,
                    'carried_over' => $carriedOver,
                    'start_date'   => \Carbon\Carbon::parse($shiftDate)->format('d M'),
                    'scanned'      => $rsScanned,
                    'total'        => $rsTotal,
                    'percent'      => $rsPercent,
                    'status'       => $rsStatus,
                    'tours'        => $rsTours,
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('daily_tours_runsheets error: ' . $e->getMessage(), [
                'file' => $e->getFile(), 'line' => $e->getLine(),
            ]);
            $dailyShiftRunsheets = collect();
        }

        return view('admin.shift-site-tours.index', compact('dailyShiftTours', 'dailyShiftRunsheets', 'selectedDate'));
    })->name('daily-tours.index');

    // ─── Admin Notifications ────────────────────────────────────────
    // An Admin only sees the notification types he has permission for (missed_clock_in / missed_clock_out)
    Route::get('/notifications', function (\Illuminate\Http\Request $request) {
        $limit = max(1, min((int) $request->query('limit', 50), 100));
        $notifications = \App\Models\AdminNotification::visibleTo($request->user())->orderByDesc('created_at')->take($limit)->get();
        $unreadCount   = \App\Models\AdminNotification::visibleTo($request->user())->whereNull('read_at')->count();
        return response()->json(['notifications' => $notifications, 'unread_count' => $unreadCount]);
    })->name('notifications.list');

    Route::get('/notifications/all', function (\Illuminate\Http\Request $request) {
        $notifications = \App\Models\AdminNotification::visibleTo($request->user())->orderByDesc('created_at')->paginate(50);
        $unreadCount   = \App\Models\AdminNotification::visibleTo($request->user())->whereNull('read_at')->count();
        return view('admin.notifications.index', compact('notifications', 'unreadCount'));
    })->name('notifications.all');

    Route::post('/notifications/{id}/read', function (\Illuminate\Http\Request $request, $id) {
        $n = \App\Models\AdminNotification::visibleTo($request->user())->findOrFail($id);
        $n->markAsRead();
        return response()->json(['success' => true]);
    })->name('notifications.read');

    Route::post('/notifications/read-all', function (\Illuminate\Http\Request $request) {
        \App\Models\AdminNotification::visibleTo($request->user())->whereNull('read_at')->update(['read_at' => now()]);
        return response()->json(['success' => true]);
    })->name('notifications.readAll');
    // ─── Panic alert TEST (permission: panic-test.list via IsSuperAdmin middleware) ───
    Route::post('/panic-test/send', function (\Illuminate\Http\Request $request) {
        abort_unless($request->user() && $request->user()->hasAdminPermission('panic-test', 'list'), 403);

        $sender = $request->user();
        $users  = \App\Models\User::whereNotNull('fcm_token')->where('id', '!=', $sender->id)->get();
        $sent = 0; $failed = 0;

        foreach ($users as $u) {
            try {
                \Illuminate\Support\Facades\Notification::send($u, new \App\Notifications\PanicTestNotification($sender->name));
                $sent++;
            } catch (\Throwable $e) {
                $failed++;
                \Illuminate\Support\Facades\Log::error('Panic TEST failed', ['user_id' => $u->id, 'error' => $e->getMessage()]);
            }
        }

        \Illuminate\Support\Facades\Log::info('Panic TEST triggered', ['by' => $sender->id, 'sent' => $sent, 'failed' => $failed]);

        return response()->json([
            'status' => true,
            'message' => "Test alert sent to {$sent} user(s)" . ($failed ? ", {$failed} failed." : '.'),
        ]);
    })->name('panic-test.send');

    // ────────────────────────────────────────────────────────────────

    Route::get('/dashboard/live-data', function () {
        // Capture any stray PHP warnings/notices so they don't corrupt JSON
        ob_start();
        set_error_handler(function ($errno, $errstr, $errfile, $errline) {
            throw new \ErrorException($errstr, 0, $errno, $errfile, $errline);
        });

        try {

        $attendances = \App\Models\ShiftAttendance::with(['user', 'shift.site'])
            ->orderByRaw('COALESCE(clock_out_at, clock_in_at) DESC')
            ->limit(8)
            ->get()
            ->map(function ($att) {
                return [
                    'user_name' => $att->user?->name ?? 'N/A',
                    'site_name' => $att->shift?->site?->name ?? 'N/A',
                    'type' => $att->clock_out_at ? 'Checked Out' : 'Checked In',
                    'time' => $att->clock_out_at 
                        ? \Carbon\Carbon::parse($att->clock_out_at)->format('g:i A') 
                        : \Carbon\Carbon::parse($att->clock_in_at)->format('g:i A'),
                    'date' => \Carbon\Carbon::parse($att->clock_in_at)->format('d-M'),
                ];
            });

        $startDate = \Carbon\Carbon::now()->subDays(7)->format('Y-m-d');
        $endDate = \Carbon\Carbon::now()->format('Y-m-d');

        $merged = collect();

        // 1. Site Tour Items (with scans recorded)
        $tourItems = \App\Models\SiteTourItem::with(['siteTour', 'scans.nfcTag', 'user', 'site'])
            ->whereHas('scans')
            ->get();

        foreach ($tourItems as $item) {
            $siteTags = \App\Models\NfcTag::where('site_id', $item->site_id)->ordered()->get();
            $tourTagIds = $item->siteTour?->tags;
            $requiredTags = !empty($tourTagIds) && is_array($tourTagIds) 
                ? $siteTags->whereIn('id', $tourTagIds) 
                : $siteTags;

            $requiredTagIds = $requiredTags->pluck('id')->toArray();
            
            $validScans = $item->scans
                ->whereIn('nfc_tag_id', $requiredTagIds)
                ->unique('nfc_tag_id')
                ->sortBy('time');

            $scannedTagIds = $validScans->pluck('nfc_tag_id')->toArray();
            $requiredCount = count($requiredTagIds);
            $scannedCount = count($scannedTagIds);

            if ($scannedCount === 0) {
                continue;
            }
            
            $lastScan = $validScans->last();
            $latestScanTime = ($lastScan && $lastScan->created_at)
                ? \Carbon\Carbon::parse($lastScan->created_at)->format('Y-m-d H:i:s')
                : ($lastScan ? $lastScan->date . ' ' . $lastScan->time : null);

            $status = $requiredCount > 0 && $scannedCount >= $requiredCount
                ? 'Completed'
                : 'Partial';

            $merged->push([
                'tour_type' => 'Site Tour',
                'tour_name' => $item->siteTour?->name ?? 'Site Tour',
                'site_name' => $item->site?->name ?? 'N/A',
                'user_name' => $item->user?->name ?? 'N/A',
                'progress' => "{$scannedCount}/{$requiredCount}",
                'scanned_count' => $scannedCount,
                'required_count' => $requiredCount,
                'status' => $status,
                'latest_scan_time' => $latestScanTime,
                'scheduled_time' => $item->date . ' ' . ($item->start_time ?: '00:00:00'),
            ]);
        }

        // 2a. Daily Runsheets (RunSheet model & run_sheet_scans table, with scans)
        $dailyRunSheets = \App\Models\RunSheet::with(['site.nfcTags', 'scans', 'user'])
            ->whereHas('scans')
            ->get();

        $processedRunSheetShiftIds = [];

        foreach ($dailyRunSheets as $rs) {
            if ($rs->shift_id && $rs->site_id) {
                $processedRunSheetShiftIds[] = $rs->shift_id . '_' . $rs->site_id;
            }

            $requiredTags = $rs->site?->nfcTags ?? collect();
            $requiredTagIds = $requiredTags->pluck('id')->toArray();

            $validScans = $rs->scans
                ->whereIn('nfc_tag_id', $requiredTagIds)
                ->unique('nfc_tag_id')
                ->sortBy('time');

            $scannedTagIds = $validScans->pluck('nfc_tag_id')->toArray();
            $requiredCount = count($requiredTagIds);
            $scannedCount = count($scannedTagIds);

            if ($scannedCount === 0) {
                continue;
            }

            $lastScan = $validScans->last();
            $latestScanTime = ($lastScan && $lastScan->created_at)
                ? \Carbon\Carbon::parse($lastScan->created_at)->format('Y-m-d H:i:s')
                : ($lastScan ? $lastScan->date . ' ' . $lastScan->time : null);

            $status = $requiredCount > 0 && $scannedCount >= $requiredCount
                ? 'Completed'
                : 'Partial';

            $merged->push([
                'tour_type' => 'Runsheet Tour',
                'tour_name' => $rs->run_sheet_name ?: 'Runsheet Tour',
                'site_name' => $rs->site?->name ?? 'N/A',
                'user_name' => $rs->user?->name ?? 'N/A',
                'progress' => "{$scannedCount}/{$requiredCount}",
                'scanned_count' => $scannedCount,
                'required_count' => $requiredCount,
                'status' => $status,
                'latest_scan_time' => $latestScanTime,
                'scheduled_time' => $rs->date . ' ' . ($rs->start_time ?: '00:00:00'),
            ]);
        }

        // 2b. Weekly Runsheet Shifts (WeeklyRunSheet model & weekly_run_sheet_scans table, with scans)
        $runsheetShifts = \App\Models\Shift::with(['schedule.user', 'weeklyRunSheet'])
            ->where('type', 'runsheet')
            ->whereBetween('date', [$startDate, $endDate])
            ->get();

        foreach ($runsheetShifts as $shift) {
            $user = $shift->schedule?->user;
            $dateStrForScans = \Carbon\Carbon::parse($shift->date)->format('Y-m-d');
            $weeklyRunSheet = \App\Models\WeeklyRunSheet::with(['entries.site.nfcTags', 'entries.scans' => function($q) use ($dateStrForScans) {
                $q->where('date', $dateStrForScans);
            }])->find($shift->weekly_run_sheet_id);

            if (!$weeklyRunSheet) continue;

            $dayOfWeek = \Carbon\Carbon::parse($shift->date)->dayOfWeekIso;
            $entries = $weeklyRunSheet->entries->where('day_of_week', $dayOfWeek);

            foreach ($entries as $entry) {
                $key = $shift->id . '_' . $entry->site_id;
                if (in_array($key, $processedRunSheetShiftIds)) {
                    continue;
                }

                $entryStart = $entry->start_time ?: $weeklyRunSheet->getDayStartTime($dayOfWeek);
                $entryEnd = $entry->end_time ?: $weeklyRunSheet->getDayEndTime($dayOfWeek);

                $requiredTags = $entry->site?->nfcTags ?? collect();
                $requiredTagIds = $requiredTags->pluck('id')->toArray();

                $scans = $entry->scans;
                $validScans = $scans
                    ->whereIn('nfc_tag_id', $requiredTagIds)
                    ->unique('nfc_tag_id')
                    ->sortBy('time');

                $scannedTagIds = $validScans->pluck('nfc_tag_id')->toArray();
                $requiredCount = count($requiredTagIds);
                $scannedCount = count($scannedTagIds);

                if ($scannedCount === 0) {
                    continue;
                }

                $lastScan = $validScans->last();
                $latestScanTime = ($lastScan && $lastScan->created_at)
                    ? \Carbon\Carbon::parse($lastScan->created_at)->format('Y-m-d H:i:s')
                    : ($lastScan ? $lastScan->date . ' ' . $lastScan->time : null);

                $status = $requiredCount > 0 && $scannedCount >= $requiredCount
                    ? 'Completed'
                    : 'Partial';

                $merged->push([
                    'tour_type' => 'Runsheet Tour',
                    'tour_name' => $entry->tour_name ?: ($weeklyRunSheet->name ?? 'Runsheet Tour'),
                    'site_name' => $entry->site?->name ?? 'N/A',
                    'user_name' => $user?->name ?? 'N/A',
                    'progress' => "{$scannedCount}/{$requiredCount}",
                    'scanned_count' => $scannedCount,
                    'required_count' => $requiredCount,
                    'status' => $status,
                    'latest_scan_time' => $latestScanTime,
                    'scheduled_time' => $shift->date . ' ' . ($entryStart ?: '00:00:00'),
                ]);
            }
        }

        // 3. Site Items Checkpoints (with scans)
        $siteItems = \App\Models\SiteItem::with(['site.nfcTags', 'scans.nfcTag', 'user', 'site'])
            ->whereHas('scans')
            ->get();

        foreach ($siteItems as $sItem) {
            $requiredTags = $sItem->site?->nfcTags ?? collect();
            $requiredTagIds = $requiredTags->pluck('id')->toArray();

            $validScans = $sItem->scans
                ->whereIn('nfc_tag_id', $requiredTagIds)
                ->unique('nfc_tag_id')
                ->sortBy('time');

            $scannedTagIds = $validScans->pluck('nfc_tag_id')->toArray();
            $requiredCount = count($requiredTagIds);
            $scannedCount = count($scannedTagIds);

            if ($scannedCount === 0) {
                continue;
            }

            $lastScan = $validScans->last();
            $latestScanTime = ($lastScan && $lastScan->created_at)
                ? \Carbon\Carbon::parse($lastScan->created_at)->format('Y-m-d H:i:s')
                : ($lastScan ? $lastScan->date . ' ' . $lastScan->time : null);

            $status = $requiredCount > 0 && $scannedCount >= $requiredCount
                ? 'Completed'
                : 'Partial';

            $merged->push([
                'tour_type' => 'Site Checkpoint Tour',
                'tour_name' => $sItem->type ?? 'Checkpoint Patrol',
                'site_name' => $sItem->site?->name ?? 'N/A',
                'user_name' => $sItem->user?->name ?? 'N/A',
                'progress' => "{$scannedCount}/{$requiredCount}",
                'scanned_count' => $scannedCount,
                'required_count' => $requiredCount,
                'status' => $status,
                'latest_scan_time' => $latestScanTime,
                'scheduled_time' => $sItem->date . ' ' . ($sItem->start_time ?: '00:00:00'),
            ]);
        }

        $sorted = $merged->sort(function($a, $b) {
            $aScan = $a['latest_scan_time'];
            $bScan = $b['latest_scan_time'];

            if ($aScan && $bScan) {
                return strcmp($bScan, $aScan);
            }
            if ($aScan) return -1;
            if ($bScan) return 1;

            return strcmp($b['scheduled_time'], $a['scheduled_time']);
        })->values();

        $tours = $sorted->take(5);

        // Fetch Recent Reports (5 recent)
        $recentReports = collect();

        foreach (\App\Models\ReportIncidentForm::with('user', 'site')->latest()->take(5)->get() as $inc) {
            $recentReports->push([
                'id' => $inc->id,
                'type_key' => 'incident',
                'type_name' => 'Incident Report',
                'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
                'user_name' => $inc->user?->name ?? 'N/A',
                'site_name' => $inc->site?->name ?? 'N/A',
                'date' => $inc->created_at ? $inc->created_at->format('d-M g:i A') : 'N/A',
                'created_at' => $inc->created_at,
            ]);
        }

        foreach (\App\Models\ReportSecurityGuardDisciplinaryForm::with('user', 'site')->latest()->take(5)->get() as $disc) {
            $recentReports->push([
                'id' => $disc->id,
                'type_key' => 'disciplinary',
                'type_name' => 'Disciplinary Report',
                'badge_class' => 'bg-warning-subtle text-warning border border-warning-subtle',
                'user_name' => $disc->user?->name ?? 'N/A',
                'site_name' => $disc->site?->name ?? 'N/A',
                'date' => $disc->created_at ? $disc->created_at->format('d-M g:i A') : 'N/A',
                'created_at' => $disc->created_at,
            ]);
        }

        foreach (\App\Models\ReportGeneralForm::with('user', 'site')->latest()->take(5)->get() as $gen) {
            $recentReports->push([
                'id' => $gen->id,
                'type_key' => 'general',
                'type_name' => 'General Report',
                'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'user_name' => $gen->user?->name ?? 'N/A',
                'site_name' => $gen->site?->name ?? 'N/A',
                'date' => $gen->created_at ? $gen->created_at->format('d-M g:i A') : 'N/A',
                'created_at' => $gen->created_at,
            ]);
        }

        foreach (\App\Models\ReportDailyShiftForm::with(['user', 'shift.site'])->latest()->take(5)->get() as $ds) {
            $recentReports->push([
                'id' => $ds->id,
                'type_key' => 'daily-shift',
                'type_name' => 'Daily Shift Report',
                'badge_class' => 'bg-info-subtle text-info border border-info-subtle',
                'user_name' => $ds->user?->name ?? 'N/A',
                'site_name' => $ds->shift?->site?->name ?? 'N/A',
                'date' => $ds->created_at ? $ds->created_at->format('d-M g:i A') : 'N/A',
                'created_at' => $ds->created_at,
            ]);
        }

        foreach (\App\Models\FireWatchReport::with('user', 'site')->latest()->take(5)->get() as $fw) {
            $recentReports->push([
                'id' => $fw->id,
                'type_key' => 'fire-watch',
                'type_name' => 'Fire Watch Report',
                'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle',
                'user_name' => $fw->user?->name ?? 'N/A',
                'site_name' => $fw->site?->name ?? 'N/A',
                'date' => $fw->created_at ? $fw->created_at->format('d-M g:i A') : 'N/A',
                'created_at' => $fw->created_at,
            ]);
        }

        $reports = $recentReports->sortByDesc('created_at')->take(5)->values();

        // Fetch Recent Forms (5 recent)
        $recentForms = collect();

        foreach (\App\Models\DailyVehicleChecklist::with('user', 'site')->latest()->take(5)->get() as $chk) {
            $recentForms->push([
                'id' => $chk->id,
                'type_key' => 'vehicle-checklist',
                'type_name' => 'Vehicle Checklist',
                'badge_class' => 'bg-success-subtle text-success border border-success-subtle',
                'user_name' => $chk->user?->name ?? 'N/A',
                'site_name' => $chk->site?->name ?? 'N/A',
                'date' => $chk->created_at ? $chk->created_at->format('d-M g:i A') : 'N/A',
                'created_at' => $chk->created_at,
            ]);
        }

        foreach (\App\Models\Assessment::with('user')->latest()->take(5)->get() as $ass) {
            $recentForms->push([
                'id' => $ass->id,
                'type_key' => 'assessments',
                'type_name' => 'Guard Assessment',
                'badge_class' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'user_name' => $ass->user?->name ?? 'N/A',
                'site_name' => 'N/A',
                'date' => $ass->created_at ? $ass->created_at->format('d-M g:i A') : 'N/A',
                'created_at' => $ass->created_at,
            ]);
        }

        foreach (\App\Models\ShiftAdjustmentForm::with('user')->latest()->take(5)->get() as $adj) {
            $recentForms->push([
                'id' => $adj->id,
                'type_key' => 'shift-adjustment',
                'type_name' => 'Shift Adjustment',
                'badge_class' => 'bg-warning-subtle text-warning border border-warning-subtle',
                'user_name' => $adj->user?->name ?? 'N/A',
                'site_name' => 'N/A',
                'date' => $adj->created_at ? $adj->created_at->format('d-M g:i A') : 'N/A',
                'created_at' => $adj->created_at,
            ]);
        }

        foreach (\App\Models\RequestForm::with('user')->latest()->take(5)->get() as $reqForm) {
            $recentForms->push([
                'id' => $reqForm->id,
                'type_key' => 'request-form',
                'type_name' => 'Request Form',
                'badge_class' => 'bg-info-subtle text-info border border-info-subtle',
                'user_name' => $reqForm->user?->name ?? 'N/A',
                'site_name' => 'N/A',
                'date' => $reqForm->created_at ? $reqForm->created_at->format('d-M g:i A') : 'N/A',
                'created_at' => $reqForm->created_at,
            ]);
        }

        $forms = $recentForms->sortByDesc('created_at')->take(5)->values();

        // Compute weekly site tour totals and the number of tour items scanned.
        $timezone = config('app.timezone', 'UTC');
        $requestedDate = request('date')
            ? \Carbon\Carbon::parse(request('date'), $timezone)->startOfDay()
            : \Carbon\Carbon::now($timezone)->startOfDay();
        $weekStart = $requestedDate->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
        $weekEnd = $weekStart->copy()->endOfWeek(\Carbon\Carbon::SUNDAY);
        $siteTourItems = \App\Models\SiteTourItem::with('scans')
            ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->get();
        $totalSiteTourItems = $siteTourItems->count();
        $scannedSiteTourItems = $siteTourItems->filter(fn($item) => $item->scans->isNotEmpty())->count();

        $runSheets = \App\Models\RunSheet::with('scans')
            ->whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->get();
        $totalRunsheetEntries = $runSheets->count();
        $scannedRunsheetEntries = $runSheets->filter(fn($runSheet) => $runSheet->scans->isNotEmpty())->count();

        // Include weekly runsheet entries that are tracked directly by entry scans.
        $weeklyRunSheetScans = \App\Models\WeeklyRunSheetScan::whereBetween('date', [$weekStart->toDateString(), $weekEnd->toDateString()])->get();
        $weeklyEntriesByDate = $weeklyRunSheetScans->groupBy(fn($scan) => $scan->date->format('Y-m-d'));
        for ($day = $weekStart->copy(); $day->lte($weekEnd); $day->addDay()) {
            $dayScans = $weeklyEntriesByDate->get($day->toDateString(), collect());
            $dayEntryIds = $dayScans->pluck('weekly_run_sheet_entry_id')->unique();
            $totalRunsheetEntries += $dayEntryIds->count();
            $scannedRunsheetEntries += $dayEntryIds->count();
        }
        $isCurrentWeek = $weekStart->isSameWeek(\Carbon\Carbon::now($timezone), \Carbon\Carbon::MONDAY);

        // ============================================================
        // Daily Shift Site Tours
        // Shifts for selected date that are site tours (not runsheets).
        // For each shift, count SiteTourItems and how many have >= 1 scan.
        // ============================================================
        $selectedDateStr = $requestedDate->toDateString();
        $dailyShiftTours = collect();

        try {
            $dailyShifts = \App\Models\Shift::with(['site', 'schedule.user'])
                ->where('date', $selectedDateStr)
                ->where('type', 'site')
                ->whereNotNull('site_id')
                ->get();

            foreach ($dailyShifts as $shift) {
                $user = $shift->schedule?->user;
                $site = $shift->site;

                // Total site tour items for this user+site+date
                $totalItems = \App\Models\SiteTourItem::where('site_id', $shift->site_id)
                    ->where('date', $selectedDateStr)
                    ->when($user, fn($q) => $q->where('user_id', $user->id))
                    ->count();

                // Items with at least 1 scan = "completed" items
                $scannedItems = \App\Models\SiteTourItem::where('site_id', $shift->site_id)
                    ->where('date', $selectedDateStr)
                    ->when($user, fn($q) => $q->where('user_id', $user->id))
                    ->whereHas('scans')
                    ->count();

                $percent = $totalItems > 0 ? round(($scannedItems / $totalItems) * 100) : 0;

                if ($totalItems === 0) {
                    $status = 'No Items';
                } elseif ($scannedItems === 0) {
                    $status = 'Not Started';
                } elseif ($scannedItems >= $totalItems) {
                    $status = 'Completed';
                } else {
                    $status = 'In Progress';
                }

                $timeRange = 'N/A';
                if ($shift->start_time && $shift->end_time) {
                    $s = \Carbon\Carbon::parse($shift->start_time)->format('g:i A');
                    $e = \Carbon\Carbon::parse($shift->end_time)->format('g:i A');
                    $timeRange = "{$s} – {$e}";
                }

                $dailyShiftTours->push([
                    'shift_id'      => $shift->id,
                    'shift_name'    => $shift->shift_name ?: 'Regular Shift',
                    'site_name'     => $site?->name ?? 'N/A',
                    'guard_name'    => $user?->name ?? 'Unassigned',
                    'time_range'    => $timeRange,
                    'scanned'       => $scannedItems,
                    'total'         => $totalItems,
                    'percent'       => $percent,
                    'status'        => $status,
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('daily_shift_tours error: ' . $e->getMessage(), [
                'file' => $e->getFile(), 'line' => $e->getLine(),
            ]);
            $dailyShiftTours = collect();
        }

        // ============================================================
        // Daily Shift Runsheets
        // Shifts where type = 'runsheet' OR weekly_run_sheet_id IS NOT NULL
        // Count RunSheet items (per shift+date) and how many have >= 1 scan
        // ============================================================
        $dailyShiftRunsheets = collect();

        try {
            // Fetch runsheet-type shifts for this date
            $runsheetShifts = \App\Models\Shift::with(['site', 'schedule.user'])
                ->where('date', $selectedDateStr)
                ->where('type', 'runsheet')
                ->whereNotNull('site_id')
                ->get();

            foreach ($runsheetShifts as $shift) {
                $user = $shift->schedule?->user;
                $site = $shift->site;

                // All RunSheet rows for this shift
                $rsQuery = \App\Models\RunSheet::where('shift_id', $shift->id)
                    ->where('date', $selectedDateStr);
                $rsTotal = $rsQuery->count();

                // Items with at least 1 scan
                $rsScanned = (clone $rsQuery)->whereHas('scans')->count();

                $rsPercent = $rsTotal > 0 ? round(($rsScanned / $rsTotal) * 100) : 0;

                if ($rsTotal === 0) {
                    $rsStatus = 'No Items';
                } elseif ($rsScanned === 0) {
                    $rsStatus = 'Not Started';
                } elseif ($rsScanned >= $rsTotal) {
                    $rsStatus = 'Completed';
                } else {
                    $rsStatus = 'In Progress';
                }

                $rsTimeRange = 'N/A';
                if ($shift->start_time && $shift->end_time) {
                    $s = \Carbon\Carbon::parse($shift->start_time)->format('g:i A');
                    $e = \Carbon\Carbon::parse($shift->end_time)->format('g:i A');
                    $rsTimeRange = "{$s} – {$e}";
                }

                $dailyShiftRunsheets->push([
                    'shift_id'   => $shift->id,
                    'shift_name' => $shift->shift_name ?: 'Regular Shift',
                    'site_name'  => $site?->name ?? 'N/A',
                    'guard_name' => $user?->name ?? 'Unassigned',
                    'time_range' => $rsTimeRange,
                    'scanned'    => $rsScanned,
                    'total'      => $rsTotal,
                    'percent'    => $rsPercent,
                    'status'     => $rsStatus,
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('daily_shift_runsheets error: ' . $e->getMessage(), [
                'file' => $e->getFile(), 'line' => $e->getLine(),
            ]);
            $dailyShiftRunsheets = collect();
        }

        ob_end_clean();
        restore_error_handler();
        return response()->json([
            'attendances'       => $attendances,
            'tours'             => $tours,
            'reports'           => $reports,
            'forms'             => $forms,
            'daily_shift_tours'     => $dailyShiftTours->values(),
            'daily_shift_runsheets' => $dailyShiftRunsheets->values(),
            'stats'             => [
                'selected_date'       => $weekStart->toDateString(),
                'selected_week_label' => $weekStart->format('d M') . ' – ' . $weekEnd->format('d M Y'),
                'is_current_week'     => $isCurrentWeek,
                'site_tours_total'    => $totalSiteTourItems,
                'site_tours_scanned'  => $scannedSiteTourItems,
                'runsheets_total'     => $totalRunsheetEntries,
                'runsheets_scanned'   => $scannedRunsheetEntries,
            ],
        ]);

        } catch (\Throwable $outerErr) {
            ob_end_clean();
            restore_error_handler();
            \Illuminate\Support\Facades\Log::error('live-data route error: ' . $outerErr->getMessage(), [
                'file' => $outerErr->getFile(), 'line' => $outerErr->getLine(),
            ]);
            return response()->json(['error' => 'Server error', 'message' => $outerErr->getMessage()], 500);
        }
    })->name('dashboard.live-data');

    Route::group(['prefix' => '/company'], function () {
        Route::get('/', [CompanyController::class, 'index'])->name('companies.index');
        Route::get('/create', [CompanyController::class, 'create'])->name('companies.create');
        Route::post('/store', [CompanyController::class, 'store'])->name('companies.store');
        Route::get('/edit/{company_id}', [CompanyController::class, 'edit'])->name('companies.edit');
        Route::post('/update/{company_id}', [CompanyController::class, 'update'])->name('companies.update');
        Route::get('/delete/{company_id}', [CompanyController::class, 'delete'])->name('companies.delete');
    });

    Route::group(['prefix' => '/sites'], function () {
        Route::get('/', [SiteController::class, 'index'])->name('sites.index');
        Route::get('/create', [SiteController::class, 'create'])->name('sites.create');
        Route::post('/store', [SiteController::class, 'store'])->name('sites.store');
        Route::get('/edit/{site_id}', [SiteController::class, 'edit'])->name('sites.edit');
        Route::post('/update/{site_id}', [SiteController::class, 'update'])->name('sites.update');
        Route::get('/delete/{site_id}', [SiteController::class, 'delete'])->name('sites.delete');
        Route::get('/{site_id}/scan-report', [SiteController::class, 'scanReport'])->name('sites.scan-report');
        Route::get('/{site_id}/scan-report/export/{format}', [SiteController::class, 'exportScanReport'])
            ->where('format', 'pdf|csv')
            ->name('sites.scan-report.export');
        Route::get('/{site_id}/nfc-tags', [SiteController::class, 'nfcTags'])->name('sites.nfcTags');
        Route::get('/tours', [SiteController::class, 'allTours'])->name('sites.tours.all');
        Route::get('/tours/{id}/report/pdf', [SiteController::class, 'tourReportPdf'])->name('sites.tours.report.pdf');
        Route::get('/{site_id}/tours', [SiteController::class, 'tours'])->name('sites.tours');
        Route::post('/tours/store', [SiteController::class, 'storeTour'])->name('sites.tours.store');
        Route::post('/tours/update/{id}', [SiteController::class, 'updateTour'])->name('sites.tours.update');
        Route::get('/tours/delete/{id}', [SiteController::class, 'deleteTour'])->name('sites.tours.delete');
        Route::delete('/tours/delete-week/{site_id}', [SiteController::class, 'deleteWeekTours'])->name('sites.tours.deleteWeek');
    });

    Route::resource('/run-sheets', WeeklyRunSheetController::class)
        ->parameters(['run-sheets' => 'weeklyRunSheet'])
        ->names('weekly-run-sheets');

    Route::group(['prefix' => '/nfc'], function () {
        Route::get('/', [NfcTagController::class, 'index'])->name('nfc.index');
        Route::get('/create', [NfcTagController::class, 'create'])->name('nfc.create');
        Route::post('/store', [NfcTagController::class, 'store'])->name('nfc.store');
        Route::post('/store-ajax', [NfcTagController::class, 'storeAjax'])->name('nfc.storeAjax');
        Route::get('/edit/{nfc_id}', [NfcTagController::class, 'edit'])->name('nfc.edit');
        Route::post('/update/{nfc_id}', [NfcTagController::class, 'update'])->name('nfc.update');
        Route::post('/update-ajax/{nfc_id}', [NfcTagController::class, 'updateAjax'])->name('nfc.updateAjax');
        Route::post('/update-tour-pattern/{nfc_id}', [NfcTagController::class, 'updateTourPattern'])->name('nfc.updateTourPattern');
        Route::post('/update-order', [NfcTagController::class, 'updateOrder'])->name('nfc.update-order');
        Route::get('/delete/{nfc_id}', [NfcTagController::class, 'delete'])->name('nfc.delete');
        Route::delete('/delete-ajax/{nfc_id}', [NfcTagController::class, 'deleteAjax'])->name('nfc.deleteAjax');
    });

    Route::group(['prefix' => '/schedules'], function () {
        Route::get('/', [ScheduleController::class, 'index'])->name('schedules.index');
        Route::post('/store', [ScheduleController::class, 'store'])->name('schedules.store');
        Route::post('/update', [ScheduleController::class, 'update'])->name('schedules.update');
        Route::get('/delete/{id}', [ScheduleController::class, 'destroy'])->name('schedules.delete');
        Route::get('/ajax/{user_id}', [ScheduleController::class, 'getAjaxSchedule'])->name('schedules.ajax');
        // planning on the Schedules page (drafts are not visible to the guards until they are published)
        Route::post('/sites', [\App\Http\Controllers\ScheduleDraftController::class, 'addSite'])->name('schedules.sites.store');
        Route::delete('/sites', [\App\Http\Controllers\ScheduleDraftController::class, 'removeSite'])->name('schedules.sites.destroy');
        Route::post('/drafts', [\App\Http\Controllers\ScheduleDraftController::class, 'store'])->name('schedules.drafts.store');
        Route::post('/drafts/publish', [\App\Http\Controllers\ScheduleDraftController::class, 'publish'])->name('schedules.drafts.update');
        Route::delete('/drafts/{id}', [\App\Http\Controllers\ScheduleDraftController::class, 'destroy'])->name('schedules.drafts.destroy');
    });

    Route::post('/employee-run-sheets/update', [\App\Http\Controllers\RunSheetController::class, 'update'])->name('run-sheets.update');

    Route::group(['prefix' => '/open-shifts'], function () {
        Route::get('/', [OpenShiftController::class, 'index'])->name('open-shifts.index');
        Route::get('/create', [OpenShiftController::class, 'create'])->name('open-shifts.create');
        Route::post('/store', [OpenShiftController::class, 'store'])->name('open-shifts.store');
        Route::get('/edit/{id}', [OpenShiftController::class, 'edit'])->name('open-shifts.edit');
        Route::post('/update/{id}', [OpenShiftController::class, 'update'])->name('open-shifts.update');
        Route::get('/delete/{id}', [OpenShiftController::class, 'delete'])->name('open-shifts.delete');
        Route::get('/claims', [OpenShiftController::class, 'claims'])->name('open-shifts.claims');
        Route::post('/claims/{id}/approve', [OpenShiftController::class, 'approveClaim'])->name('open-shifts.approve');
        Route::post('/claims/{id}/reject', [OpenShiftController::class, 'rejectClaim'])->name('open-shifts.reject');
    });

    Route::group(['prefix' => '/availabilities'], function () {
        Route::get('/', [AvailabilityController::class, 'index'])->name('availabilities.index');
        Route::get('/export', [AvailabilityController::class, 'export'])->name('availabilities.export');
        Route::post('/week', [AvailabilityController::class, 'store'])->name('availabilities.store');
        Route::put('/week', [AvailabilityController::class, 'update'])->name('availabilities.update');
        Route::delete('/week', [AvailabilityController::class, 'destroy'])->name('availabilities.destroy');
        Route::post('/remind', [AvailabilityController::class, 'remind'])->name('availabilities.update.remind');
    });

    Route::group(['prefix' => '/time-clocks'], function () {
        Route::get('/', [TimeClockController::class, 'index'])->name('time-clocks.index');
    });

    Route::group(['prefix' => '/attendance'], function () {
        Route::get('/', [\App\Http\Controllers\AttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/export/pdf', [\App\Http\Controllers\AttendanceController::class, 'exportPdf'])->name('attendance.export.pdf');
        Route::post('/export/excel', [\App\Http\Controllers\AttendanceController::class, 'exportExcel'])->name('attendance.export.excel');
        Route::post('/update-adjustment', [\App\Http\Controllers\AttendanceController::class, 'updateAdjustment'])->name('attendance.updateAdjustment');
        Route::get('/delete/{attendance_id}', [\App\Http\Controllers\AttendanceController::class, 'delete'])->name('attendance.delete');
        Route::post('/bulk-delete', [\App\Http\Controllers\AttendanceController::class, 'bulkDelete'])->name('attendance.bulkDelete');
    });

    Route::group(['prefix' => '/profile'], function () {
        Route::group(['prefix' => '/policies'], function () {
            Route::get('/', [PolicyController::class, 'index'])->name('policies.index');
            Route::get('/create', [PolicyController::class, 'create'])->name('policies.create');
            Route::post('/store', [PolicyController::class, 'store'])->name('policies.store');
            Route::get('/edit/{id}', [PolicyController::class, 'edit'])->name('policies.edit');
            Route::post('/update/{id}', [PolicyController::class, 'update'])->name('policies.update');
            Route::get('/delete/{id}', [PolicyController::class, 'delete'])->name('policies.delete');
            Route::get('/{id}/signed', [PolicyController::class, 'signedPolicies'])->name('policies.signed');
        });

        Route::group(['prefix' => '/orientations'], function () {
            Route::get('/', [OrientationController::class, 'index'])->name('orientations.index');
            Route::get('/create', [OrientationController::class, 'create'])->name('orientations.create');
            Route::post('/store', [OrientationController::class, 'store'])->name('orientations.store');
            Route::get('/edit/{id}', [OrientationController::class, 'edit'])->name('orientations.edit');
            Route::post('/update/{id}', [OrientationController::class, 'update'])->name('orientations.update');
            Route::get('/delete/{id}', [OrientationController::class, 'delete'])->name('orientations.delete');
            Route::get('/{id}/attempts', [OrientationController::class, 'attempts'])->name('orientations.attempts');
            Route::get('/{id}/attempts/{attempt_id}', [OrientationController::class, 'showAttempt'])->name('orientations.showAttempt');
        });

        Route::group(['prefix' => '/employee'], function () {
            Route::get('/', [EmployeeController::class, 'index'])->name('employees.index');
            Route::get('/create', [EmployeeController::class, 'create'])->name('employees.create');
            Route::post('/store', [EmployeeController::class, 'store'])->name('employees.store');
            Route::get('/edit/{id}', [EmployeeController::class, 'edit'])->name('employees.edit');
            Route::get('/show/{id}', [EmployeeController::class, 'show'])->name('employees.show');
            Route::post('/update/{id}', [EmployeeController::class, 'update'])->name('employees.update');
            Route::get('/delete/{id}', [EmployeeController::class, 'delete'])->name('employees.delete');
            Route::post('/assign-sites/{user_id}', [EmployeeController::class, 'assignSites'])->name('employees.assignSites');
            Route::post('/assign-weekly-run-sheets/{user_id}', [EmployeeController::class, 'assignWeeklyRunSheets'])->name('employees.assignWeeklyRunSheets');
            Route::post('/update-offer-letter', [EmployeeController::class, 'updateOfferLetter'])->name('employees.updateOfferLetter');
            Route::post('/update-pay-slip', [EmployeeController::class, 'updatePaySlip'])->name('employees.updatePaySlip');
            Route::get('/check-pay-slip', [EmployeeController::class, 'checkPaySlip'])->name('employees.checkPaySlip');
            Route::post('/{id}/update-profile-picture', [EmployeeController::class, 'updateProfilePicture'])->name('employees.updateProfilePicture');
            Route::post('/{id}/delete-profile-picture', [EmployeeController::class, 'deleteProfilePicture'])->name('employees.deleteProfilePicture');
            Route::group(['prefix' => '/pay-slips'], function () {
                Route::get('/', [PaySlipController::class, 'index'])->name('pay-slips.index');
            });
        });

        Route::group(['prefix' => '/tax-docs'], function () {
            Route::get('/', [TaxDocumentController::class, 'index'])->name('tax-docs.index');
            Route::get('/create', [TaxDocumentController::class, 'create'])->name('tax-docs.create');
            Route::post('/store', [TaxDocumentController::class, 'store'])->name('tax-docs.store');
            Route::get('/edit/{id}', [TaxDocumentController::class, 'edit'])->name('tax-docs.edit');
            Route::post('/update/{id}', [TaxDocumentController::class, 'update'])->name('tax-docs.update');
            Route::get('/delete/{id}', [TaxDocumentController::class, 'delete'])->name('tax-docs.delete');
        });

        Route::group(['prefix' => '/numbers'], function () {
            Route::get('/', [\App\Http\Controllers\NumberController::class, 'index'])->name('numbers.index');
            Route::get('/create', [\App\Http\Controllers\NumberController::class, 'create'])->name('numbers.create');
            Route::post('/store', [\App\Http\Controllers\NumberController::class, 'store'])->name('numbers.store');
            Route::get('/edit/{id}', [\App\Http\Controllers\NumberController::class, 'edit'])->name('numbers.edit');
            Route::post('/update/{id}', [\App\Http\Controllers\NumberController::class, 'update'])->name('numbers.update');
            Route::get('/delete/{id}', [\App\Http\Controllers\NumberController::class, 'delete'])->name('numbers.delete');
        });

        Route::group(['prefix' => '/reports'], function () {
            Route::get('/', [ReportController::class, 'index'])->name('reports.index');
        });

        Route::group(['prefix' => '/forms'], function () {
            Route::get('/assessments', [\App\Http\Controllers\FormsController::class, 'assessments'])->name('forms.assessments');
            Route::get('/daily-vehicle-checklist', [\App\Http\Controllers\FormsController::class, 'dailyVehicleChecklist'])->name('forms.daily-vehicle-checklist');
        });

        Route::group(['prefix' => '/security-reports'], function () {
            // Route::get('/all', [\App\Http\Controllers\Admin\UnifiedReportController::class, 'index'])->name('reports.all');
            Route::get('/disciplinary', [\App\Http\Controllers\Admin\SecurityReportController::class, 'disciplinary'])->name('security-reports.disciplinary');
            Route::get('/incident', [\App\Http\Controllers\Admin\SecurityReportController::class, 'incident'])->name('security-reports.incident');
            Route::get('/general', [\App\Http\Controllers\Admin\SecurityReportController::class, 'general'])->name('security-reports.general');
            Route::get('/daily-shift', [\App\Http\Controllers\Admin\SecurityReportController::class, 'dailyShift'])->name('security-reports.daily-shift');
        });
    });

    Route::group(['prefix' => '/security-reports'], function () {
        Route::get('/all', [\App\Http\Controllers\Admin\UnifiedReportController::class, 'index'])->name('reports.all');
        Route::get('/show/{type}/{id}', [\App\Http\Controllers\Admin\UnifiedReportController::class, 'show'])->name('reports.show');
        Route::get('/edit/{type}/{id}', [\App\Http\Controllers\Admin\UnifiedReportController::class, 'edit'])->name('reports.edit');
        Route::put('/update/{type}/{id}', [\App\Http\Controllers\Admin\UnifiedReportController::class, 'update'])->name('reports.update');
        Route::delete('/delete/{type}/{id}', [\App\Http\Controllers\Admin\UnifiedReportController::class, 'destroy'])->name('reports.destroy');
        Route::delete('/bulk-delete/{type}', [\App\Http\Controllers\Admin\UnifiedReportController::class, 'bulkDestroy'])->name('reports.bulk-destroy');
        Route::get('/download/{type}/{id}', [\App\Http\Controllers\Admin\UnifiedReportController::class, 'downloadPdf'])->name('reports.download');
    });

    Route::group(['prefix' => '/chronological-reports'], function () {
        Route::get('/', [\App\Http\Controllers\Admin\ChronologicalReportController::class, 'index'])->name('chronological-reports.index');
        Route::get('/pdf', [\App\Http\Controllers\Admin\ChronologicalReportController::class, 'exportPdf'])->name('chronological-reports.pdf');
        Route::delete('/delete', [\App\Http\Controllers\Admin\ChronologicalReportController::class, 'destroy'])->name('chronological-reports.destroy');
    });

    Route::group(['prefix' => '/notice-board'], function () {
        Route::get('/', [NoticeBoardController::class, 'index'])->name('notice-board.index');
        Route::get('/create', [NoticeBoardController::class, 'create'])->name('notice-board.create');
        Route::post('/store', [NoticeBoardController::class, 'store'])->name('notice-board.store');
        Route::get('/edit/{id}', [NoticeBoardController::class, 'edit'])->name('notice-board.edit');
        Route::post('/update/{id}', [NoticeBoardController::class, 'update'])->name('notice-board.update');
        Route::get('/delete/{id}', [NoticeBoardController::class, 'destroy'])->name('notice-board.delete');
    });

    Route::group(['prefix' => '/dispatches'], function () {
        Route::get('/', [\App\Http\Controllers\DispatchController::class, 'index'])->name('dispatches.index');
        Route::get('/create', [\App\Http\Controllers\DispatchController::class, 'create'])->name('dispatches.create');
        Route::post('/store', [\App\Http\Controllers\DispatchController::class, 'store'])->name('dispatches.store');
        Route::get('/show/{id}', [\App\Http\Controllers\DispatchController::class, 'show'])->name('dispatches.show');
        Route::get('/edit/{id}', [\App\Http\Controllers\DispatchController::class, 'edit'])->name('dispatches.edit');
        Route::post('/update/{id}', [\App\Http\Controllers\DispatchController::class, 'update'])->name('dispatches.update');
        Route::get('/delete/{id}', [\App\Http\Controllers\DispatchController::class, 'destroy'])->name('dispatches.delete');
    });

    Route::group(['prefix' => '/post-esc'], function () {
        Route::get('/', [PostEscController::class, 'index'])->name('post-esc.index');
        Route::get('/create', [PostEscController::class, 'create'])->name('post-esc.create');
        Route::post('/store', [PostEscController::class, 'store'])->name('post-esc.store');
        Route::get('/edit/{id}', [PostEscController::class, 'edit'])->name('post-esc.edit');
        Route::post('/update/{id}', [PostEscController::class, 'update'])->name('post-esc.update');
        Route::get('/download/{id}', [PostEscController::class, 'download'])->name('post-esc.download');
        Route::get('/delete/{id}', [PostEscController::class, 'destroy'])->name('post-esc.delete');
    });

    Route::group(['prefix' => '/invoices'], function () {
        Route::get('/', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/create', [InvoiceController::class, 'create'])->name('invoices.create');
        Route::post('/store', [InvoiceController::class, 'store'])->name('invoices.store');
        Route::get('/show/{id}', [InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('/edit/{id}', [InvoiceController::class, 'edit'])->name('invoices.edit');
        Route::post('/update/{id}', [InvoiceController::class, 'update'])->name('invoices.update');
        Route::post('/duplicate/{id}', [InvoiceController::class, 'duplicate'])->name('invoices.duplicateCreate');
        Route::get('/delete/{id}', [InvoiceController::class, 'destroy'])->name('invoices.delete');
        Route::get('/download-pdf/{id}', [InvoiceController::class, 'downloadPdf'])->name('invoices.downloadPdf');
        Route::get('/export-excel', [InvoiceController::class, 'exportExcel'])->name('invoices.exportExcel');
        Route::get('/export-pdf', [InvoiceController::class, 'exportPdf'])->name('invoices.exportPdf');
        Route::get('/send-email/{id}', [InvoiceController::class, 'sendEmail'])->name('invoices.sendEmail');
        Route::get('/sites-by-company/{company_id}', [InvoiceController::class, 'getSitesByCompany'])->name('invoices.sitesByCompany');
        Route::get('/next-number', [InvoiceController::class, 'getNextInvoiceNumber'])->name('invoices.nextNumber');
    });

    Route::group(['prefix' => '/quotations'], function () {
        Route::get('/', [QuotationController::class, 'index'])->name('quotations.index');
        Route::get('/create', [QuotationController::class, 'create'])->name('quotations.create');
        Route::post('/store', [QuotationController::class, 'store'])->name('quotations.store');
        Route::get('/show/{id}', [QuotationController::class, 'show'])->name('quotations.show');
        Route::get('/edit/{id}', [QuotationController::class, 'edit'])->name('quotations.edit');
        Route::post('/update/{id}', [QuotationController::class, 'update'])->name('quotations.update');
        Route::get('/delete/{id}', [QuotationController::class, 'destroy'])->name('quotations.delete');
        Route::get('/download-pdf/{id}', [QuotationController::class, 'downloadPdf'])->name('quotations.downloadPdf');
        Route::get('/send-email/{id}', [QuotationController::class, 'sendEmail'])->name('quotations.sendEmail');
        Route::get('/sites-by-company/{company_id}', [QuotationController::class, 'getSitesByCompany'])->name('quotations.sitesByCompany');
        Route::get('/next-number', [QuotationController::class, 'getNextQuotationNumber'])->name('quotations.nextNumber');
    });

    Route::group(['prefix' => '/customers'], function () {
        Route::get('/', [CustomerController::class, 'index'])->name('customers.index');
        Route::post('/store', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('/show/{id}', [CustomerController::class, 'show'])->name('customers.show');
        Route::put('/update/{id}', [CustomerController::class, 'update'])->name('customers.update');
        Route::delete('/delete/{id}', [CustomerController::class, 'destroy'])->name('customers.delete');
    });

    Route::group(['prefix' => '/taxes'], function () {
        Route::get('/', [TaxController::class, 'index'])->name('taxes.index');
        Route::post('/store', [TaxController::class, 'store'])->name('taxes.store');
        Route::post('/store-ajax', [TaxController::class, 'storeAjax'])->name('taxes.storeAjax');
        Route::post('/update/{id}', [TaxController::class, 'update'])->name('taxes.update');
        Route::get('/delete/{id}', [TaxController::class, 'destroy'])->name('taxes.delete');
    });

    Route::group(['prefix' => '/products'], function () {
        Route::get('/', [ProductController::class, 'index'])->name('products.index');
        Route::post('/store', [ProductController::class, 'store'])->name('products.store');
        Route::post('/store-ajax', [ProductController::class, 'storeAjax'])->name('products.storeAjax');
        Route::post('/update/{id}', [ProductController::class, 'update'])->name('products.update');
        Route::get('/delete/{id}', [ProductController::class, 'destroy'])->name('products.delete');
        Route::get('/get-ajax', [ProductController::class, 'getProductsAjax'])->name('products.getAjax');
    });

    // ─── Inventory > City (tenant DB) ───
    Route::group(['prefix' => '/inventory/cities'], function () {
        Route::get('/', [\App\Http\Controllers\CityController::class, 'index'])->name('cities.index');
        Route::get('/create', [\App\Http\Controllers\CityController::class, 'create'])->name('cities.create');
        Route::post('/store', [\App\Http\Controllers\CityController::class, 'store'])->name('cities.store');
        Route::get('/edit/{id}', [\App\Http\Controllers\CityController::class, 'edit'])->name('cities.edit');
        Route::post('/update/{id}', [\App\Http\Controllers\CityController::class, 'update'])->name('cities.update');
        Route::get('/delete/{id}', [\App\Http\Controllers\CityController::class, 'delete'])->name('cities.delete');
    });

    // ─── Inventory > Uniform (tenant DB) ───
    Route::group(['prefix' => '/inventory/uniforms'], function () {
        Route::get('/', [\App\Http\Controllers\UniformController::class, 'index'])->name('uniforms.index');
        Route::get('/create', [\App\Http\Controllers\UniformController::class, 'create'])->name('uniforms.create');
        Route::post('/store', [\App\Http\Controllers\UniformController::class, 'store'])->name('uniforms.store');
        Route::get('/edit/{id}', [\App\Http\Controllers\UniformController::class, 'edit'])->name('uniforms.edit');
        Route::post('/update/{id}', [\App\Http\Controllers\UniformController::class, 'update'])->name('uniforms.update');
        Route::get('/delete/{id}', [\App\Http\Controllers\UniformController::class, 'delete'])->name('uniforms.delete');
    });

    // ─── Inventory > Uniform Assignments (tenant DB; deducts uniform stock) ───
    Route::group(['prefix' => '/inventory/assignments'], function () {
        Route::get('/', [\App\Http\Controllers\UniformAssignmentController::class, 'index'])->name('uniform-assignments.index');
        Route::get('/create', [\App\Http\Controllers\UniformAssignmentController::class, 'create'])->name('uniform-assignments.create');
        Route::post('/store', [\App\Http\Controllers\UniformAssignmentController::class, 'store'])->name('uniform-assignments.store');
        Route::get('/show/{id}', [\App\Http\Controllers\UniformAssignmentController::class, 'show'])->name('uniform-assignments.show');
        Route::get('/edit/{id}', [\App\Http\Controllers\UniformAssignmentController::class, 'edit'])->name('uniform-assignments.edit');
        Route::post('/update/{id}', [\App\Http\Controllers\UniformAssignmentController::class, 'update'])->name('uniform-assignments.update');
        Route::get('/delete/{id}', [\App\Http\Controllers\UniformAssignmentController::class, 'delete'])->name('uniform-assignments.delete');
    });

    // ─── Trash: every soft deleted record, restore or delete permanently (tenant DB) ───
    Route::group(['prefix' => '/trash'], function () {
        Route::get('/', [\App\Http\Controllers\TrashController::class, 'index'])->name('trash.index');
        Route::post('/restore/{module}/{id}', [\App\Http\Controllers\TrashController::class, 'restore'])->name('trash.restore');
        Route::delete('/delete/{module}/{id}', [\App\Http\Controllers\TrashController::class, 'destroy'])->name('trash.destroy');
        Route::delete('/delete-all', [\App\Http\Controllers\TrashController::class, 'deleteAll'])->name('trash.deleteAll');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/timezone', [ProfileController::class, 'updateTimezone'])->name('profile.timezone.update');
    Route::post('/profile/company-settings', [ProfileController::class, 'updateCompanySettings'])->name('profile.company-settings.update');
    Route::post('/profile/smtp-settings', [ProfileController::class, 'updateSmtpSettings'])->name('profile.smtp-settings.update');
    Route::post('/profile/smtp-test', [ProfileController::class, 'sendSmtpTest'])->middleware('throttle:5,1')->name('profile.smtp-settings.test');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';
