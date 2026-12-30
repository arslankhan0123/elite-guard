<?php

namespace App\Services;

use App\Models\Schedule;
use App\Models\ScheduleDraft;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Site;
use App\Models\User;
use App\Models\WeeklyAvailability;
use App\Notifications\ScheduleUpdatedNotification;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Planning on the Schedules page: site rows, "+ Assign" from the weekly availability, drafts and publishing.
 */
class ScheduleDraftService
{
    /**
     * Everything the Schedules page needs for one week.
     *
     * drafts:     the unpublished shifts
     * busy:       [user_id => ['monday' => ['site' => ..., 'draft' => bool], ...]]
     * candidates: ['2026-12-28' => [['id', 'name', 'role', 'time'], ...]]  (today and later only)
     */
    public function week(Carbon $weekStart): array
    {
        $dates    = $this->weekDates($weekStart);
        $drafts   = $this->drafts($dates);
        $assigned = $this->assignments($dates[0], $dates[6]);
        $busy     = [];

        foreach ($assigned as $userId => $items) {
            foreach ($items as $item) {
                if (in_array($item['date'], $dates, true)) {
                    $day = strtolower(Carbon::parse($item['date'])->englishDayOfWeek);
                    // a published shift wins over a draft of the same day
                    if (! isset($busy[$userId][$day]) || $busy[$userId][$day]['draft']) {
                        $busy[$userId][$day] = ['site' => $item['site'], 'draft' => $item['draft']];
                    }
                }
            }
        }

        $candidates = [];
        foreach ($dates as $date) {
            if ($date >= $this->now()->toDateString()) {
                $candidates[$date] = $this->candidates($date, $assigned)
                    ->map(fn ($c) => ['id' => $c['user']->id, 'name' => $c['user']->name, 'role' => $c['role'], 'time' => $c['label']])
                    ->values()->all();
            }
        }

        return ['drafts' => $drafts, 'busy' => $busy, 'candidates' => $candidates, 'addedSites' => $this->addedSites($weekStart)];
    }

    // ───────────── site rows added by hand (kept in the session until they get an assignment) ─────────────

    public function addSite(Carbon $weekStart, int $siteId): void
    {
        $key = $this->sessionKey($weekStart);
        session([$key => array_values(array_unique([...session($key, []), $siteId]))]);
    }

    public function removeSite(Carbon $weekStart, int $siteId): void
    {
        $key = $this->sessionKey($weekStart);
        session([$key => array_values(array_diff(session($key, []), [$siteId]))]);
    }

    private function addedSites(Carbon $weekStart): Collection
    {
        return Site::whereIn('id', session($this->sessionKey($weekStart), []))->get();
    }

    private function sessionKey(Carbon $weekStart): string
    {
        return 'schedule_sites_' . $weekStart->format('Y_m_d');
    }

    // ───────────── drafts ─────────────

    /** Plan a guard on a site. Returns null on success, otherwise the reason why it is not possible. */
    public function assign(int $userId, int $siteId, string $date): ?string
    {
        $date = Carbon::parse($date)->toDateString();

        if ($date < $this->now()->toDateString()) {
            return 'This day is already over.';
        }

        $taken = ScheduleDraft::where('site_id', $siteId)->whereDate('date', $date)->exists()
            || Shift::where('site_id', $siteId)->whereDate('date', $date)->whereHas('schedule')->exists();
        if ($taken) {
            return 'This site already has a guard on this day.';
        }

        $candidate = $this->candidates($date, $this->assignments($date, $date))
            ->first(fn ($c) => (int) $c['user']->id === $userId);
        if (! $candidate) {
            return 'This guard is not available on this day any more.';
        }

        try {
            ScheduleDraft::create([
                'user_id'    => $userId,
                'site_id'    => $siteId,
                'date'       => $date,
                'shift_name' => $candidate['shift_name'],
                'start_time' => $candidate['start']->format('H:i:s'),
                'end_time'   => $candidate['end']->format('H:i:s'),
                'created_by' => auth()->id(),
            ]);
        } catch (UniqueConstraintViolationException $e) {
            return 'This guard or this site was just assigned on this day by someone else.';
        }

        return null;
    }

    /**
     * Turn the drafts of the week into real shifts (same records as the shifts popup of the Employees page)
     * and notify the guards. A draft whose guard got another shift on that day meanwhile is left as draft.
     *
     * @return array{published: int, skipped: string[]}
     */
    public function publish(Carbon $weekStart): array
    {
        $dates    = $this->weekDates($weekStart);
        $skipped  = [];
        $notify   = [];

        $published = DB::transaction(function () use ($dates, $weekStart, &$skipped, &$notify) {
            $count = 0;

            foreach (ScheduleDraft::with(['user', 'site'])->whereBetween('date', [$dates[0], $dates[6]])->lockForUpdate()->get() as $draft) {
                $user = $draft->user;
                $date = Carbon::parse($draft->date)->toDateString();
                if (! $user || ! $draft->site) {
                    continue;
                }

                $hasShift = Shift::whereDate('date', $date)->whereHas('schedule', fn ($q) => $q->where('user_id', $user->id))->exists();
                if ($hasShift) {
                    $skipped[] = $user->name . ' (' . Carbon::parse($date)->format('D d M') . ')';
                    continue;
                }

                $schedule = Schedule::firstOrCreate(['user_id' => $user->id, 'week_start_date' => $weekStart->toDateString()]);
                $notify[$user->id] ??= ['user' => $user, 'schedule' => $schedule, 'isUpdate' => ! $schedule->wasRecentlyCreated];

                $schedule->shifts()->create([
                    'site_id'    => $draft->site_id,
                    'type'       => 'site',
                    'date'       => $date,
                    'shift_name' => $draft->shift_name,
                    'start_time' => $draft->start_time,
                    'end_time'   => $draft->end_time,
                ]);

                if (! $user->sites()->where('sites.id', $draft->site_id)->exists()) {
                    $user->sites()->attach($draft->site_id, ['assigned_at' => now()]);
                }

                $draft->delete();
                $count++;
            }

            return $count;
        });

        $label = $weekStart->format('d M') . ' - ' . $weekStart->copy()->addDays(6)->format('d M, Y');
        foreach ($notify as $item) {
            if (empty($item['user']->fcm_token)) {
                continue;
            }
            try {
                $item['user']->notify(new ScheduleUpdatedNotification($label, $item['isUpdate']));
                $item['schedule']->update(['is_notification_sent' => true]);
            } catch (\Throwable $e) {
                Log::error('Failed to send schedule FCM: ' . $e->getMessage());
            }
        }

        return ['published' => $published, 'skipped' => $skipped];
    }

    // ───────────── availability ─────────────

    /**
     * Guards who can work on the date: approved availability for that weekday and no shift or draft on it.
     * With several shifts on that day the next upcoming one is used.
     */
    private function candidates(string $date, array $assigned): Collection
    {
        $day = strtolower(Carbon::parse($date)->englishDayOfWeek);

        return $this->approvedAvailabilities()
            ->map(function ($record) use ($date, $day, $assigned) {
                $items = $assigned[$record->user_id] ?? [];
                if (collect($items)->contains('date', $date)) {
                    return null;
                }

                $option = $this->nextOption($record->shifts[$day] ?? [], $date, $items);

                return $option ? $option + [
                    'user' => $record->user,
                    'role' => trim((string) $record->user->candidate?->designation) ?: 'Guard',
                ] : null;
            })
            ->filter()
            ->sortBy(fn ($c) => mb_strtolower($c['user']->name));
    }

    private ?Collection $availabilities = null;

    private function approvedAvailabilities(): Collection
    {
        return $this->availabilities ??= WeeklyAvailability::where('status', 'approved')
            ->whereHas('user', fn ($q) => $q->whereNull('deleted_at')->where('status', true)->whereHas('employee'))
            ->with('user.candidate')
            ->get()
            ->toBase();
    }

    private function nextOption(array $shifts, string $date, array $items): ?array
    {
        $now     = $this->now();
        $options = collect($shifts)
            ->map(fn ($shift) => $this->parseShift((string) $shift, $date))
            ->filter(fn ($o) => $o && $o['end']->gt($now))
            // e.g. a night shift of the day before that ends after this one starts
            ->reject(fn ($o) => collect($items)->contains(fn ($i) => $i['start'] && $o['start']->lt($i['end']) && $o['end']->gt($i['start'])))
            ->sortBy(fn ($o) => $o['start']->timestamp);

        // next one to start; if all have started already, the one that is still running
        return $options->first(fn ($o) => $o['start']->gte($now)) ?? $options->last();
    }

    /** "9AM to 9PM Morning" on a date => start, end, shift name. Null when the text has no times. */
    private function parseShift(string $shift, string $date): ?array
    {
        $time = '(\d{1,2})(?::(\d{2}))?\s*([ap])\.?m\.?';
        if (! preg_match("/{$time}\s*(?:to|-|–)\s*{$time}(.*)$/iu", $shift, $m)) {
            return null;
        }

        $tz    = $this->now()->getTimezone();
        $at    = fn ($h, $min, $ap) => Carbon::parse($date, $tz)->setTime(((int) $h % 12) + (strtolower($ap) === 'p' ? 12 : 0), (int) $min);
        $start = $at($m[1], $m[2], $m[3]);
        $end   = $at($m[4], $m[5], $m[6]);
        if ($end->lte($start)) {
            $end->addDay();
        }
        $name = trim($m[7]);

        return [
            'start'      => $start,
            'end'        => $end,
            'label'      => trim($shift),
            'shift_name' => $name !== '' ? $name . ' Shift' : 'Regular Shift',
        ];
    }

    // ───────────── helpers ─────────────

    /** Published shifts and drafts per user, one day wider than asked so that night shifts are seen as well. */
    private function assignments(string $from, string $to): array
    {
        $range = [Carbon::parse($from)->subDay()->toDateString(), Carbon::parse($to)->addDay()->toDateString()];
        $list  = [];

        $shifts = Shift::with(['schedule', 'site', 'weeklyRunSheet'])->whereBetween('date', $range)->whereHas('schedule')->get();
        foreach ($shifts as $shift) {
            $site = $shift->type === 'runsheet' || $shift->weekly_run_sheet_id
                ? 'Runsheet - ' . ($shift->weeklyRunSheet?->name ?? $shift->shift_name)
                : ($shift->site?->name ?? 'Shift');
            $list[$shift->schedule->user_id][] = $this->assignment($shift, $site, false);
        }

        foreach (ScheduleDraft::with('site')->whereBetween('date', $range)->get() as $draft) {
            $list[$draft->user_id][] = $this->assignment($draft, $draft->site?->name ?? 'Site', true);
        }

        return $list;
    }

    private function assignment($row, string $site, bool $isDraft): array
    {
        $date  = Carbon::parse($row->date)->toDateString();
        $tz    = $this->now()->getTimezone();
        $start = $row->start_time ? Carbon::parse("{$date} {$row->start_time}", $tz) : null;
        $end   = $start && $row->end_time ? Carbon::parse("{$date} {$row->end_time}", $tz) : null;
        if ($end && $end->lte($start)) {
            $end->addDay();
        }

        return ['date' => $date, 'site' => $site, 'draft' => $isDraft, 'start' => $end ? $start : null, 'end' => $end];
    }

    private function drafts(array $dates): Collection
    {
        return ScheduleDraft::with(['user.employee', 'site'])
            ->whereBetween('date', [$dates[0], $dates[6]])
            ->whereHas('user')
            ->whereHas('site')
            ->get();
    }

    private function weekDates(Carbon $weekStart): array
    {
        return collect(range(0, 6))->map(fn ($i) => $weekStart->copy()->addDays($i)->toDateString())->all();
    }

    private ?Carbon $now = null;

    /** Now in the company's timezone. */
    private function now(): Carbon
    {
        return $this->now ??= Carbon::now(Setting::get('timezone', config('app.timezone', 'UTC')));
    }
}
