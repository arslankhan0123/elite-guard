<?php

namespace App\Repositories;

use App\Models\Availability;
use App\Models\User;
use App\Models\WeeklyAvailability;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AvailabilityRepository
{
    /** A shift with fewer available guards than this is highlighted as "Low cover". */
    private const MIN_GUARDS = 4;

    /* ---------------------------------------------------------------------
     | Weekly availability: one record per employee, the same every week
     * ------------------------------------------------------------------- */

    /** Shifts offered in the weekly form: the defaults plus every shift already used by the employees. */
    public function shiftOptions(): array
    {
        $options = collect(Availability::DEFAULT_SHIFTS)
            ->merge(Availability::query()->distinct()->pluck('shift'))
            ->merge(WeeklyAvailability::pluck('shifts')->flatten())
            ->map(fn ($shift) => trim((string) $shift))
            ->filter()
            ->unique()
            ->groupBy(fn ($shift) => Availability::period($shift));

        return [
            'day'   => $options->get('day', collect())->values()->all(),
            'night' => $options->get('night', collect())->values()->all(),
        ];
    }

    /** Every active employee with his weekly availability (submitted or not). */
    public function allForAdmin(): Collection
    {
        $records = WeeklyAvailability::get()->keyBy('user_id');

        return User::whereHas('employee')
            ->where('status', true)
            ->with('candidate:id,user_id,designation')
            ->orderBy('name')
            ->get()
            ->map(function ($user) use ($records) {
                $record = $records->get($user->id);
                $slots  = [];

                foreach ($record?->shifts ?? [] as $day => $shifts) {
                    foreach ($shifts as $shift) {
                        $slots[$day][Availability::period($shift)][] = $shift;
                    }
                }

                return (object) [
                    'id'          => $user->id,
                    'name'        => $user->name,
                    'role'        => trim((string) $user->candidate?->designation) ?: 'Guard',
                    'status'      => $record?->status,
                    'user_notes'  => $record?->user_notes,
                    'admin_notes' => $record?->admin_notes,
                    'shifts'      => $record?->shifts ?? [],
                    'slots'       => $slots,
                ];
            });
    }

    /**
     * Everything the view admin.availabilities._grid needs.
     *
     * @param array $busy guards already assigned in the shown week: [user_id => ['monday' => ['site' => ..., 'draft' => bool]]]
     */
    public function gridData(array $busy = []): array
    {
        $guards = $this->allForAdmin();
        $totals = $this->totals($guards, $busy);

        return [
            'days'         => WeeklyAvailability::DAYS,
            'guards'       => $guards,
            'busy'         => $busy,
            'roles'        => $guards->pluck('role')->unique()->sort()->values(),
            'totals'       => $totals,
            'stats'        => [
                'total'     => $guards->count(),
                'submitted' => $guards->whereNotNull('status')->count(),
                'approved'  => $guards->where('status', 'approved')->count(),
                'pending'   => $guards->where('status', 'pending')->count(),
                'missing'   => $guards->whereNull('status')->count(),
                'low'       => collect($totals)->flatten()->filter(fn ($n) => $n < self::MIN_GUARDS)->count(),
            ],
            'minGuards'    => self::MIN_GUARDS,
            'shiftOptions' => $this->shiftOptions(),
        ];
    }

    /** Guards available per weekday and shift; rejected and already assigned ones are not counted. */
    public function totals(Collection $guards, array $busy = []): array
    {
        $counted = $guards->whereIn('status', ['approved', 'pending']);
        $totals  = [];

        foreach (array_keys(WeeklyAvailability::DAYS) as $day) {
            foreach (['day', 'night'] as $period) {
                $totals[$day][$period] = $counted->filter(fn ($guard) => ! empty($guard->slots[$day][$period]) && empty($busy[$guard->id][$day]))->count();
            }
        }

        return $totals;
    }

    /** Weekly availability of one employee for the API, or null when nothing was submitted. */
    public function getWeekly(int $userId): ?array
    {
        $record = WeeklyAvailability::where('user_id', $userId)->first();

        if (! $record) {
            return null;
        }

        $shifts = [];
        foreach ($this->cleanShifts($record->shifts ?? []) as $day => $names) {
            foreach ($names as $name) {
                $shifts[] = ['day' => $day, 'shift' => $name, 'period' => Availability::period($name)];
            }
        }

        return [
            'status'      => $record->status,
            'user_notes'  => $record->user_notes,
            'admin_notes' => $record->admin_notes,
            'shifts'      => $shifts,
            'updated_at'  => $record->updated_at?->toDateTimeString(),
        ];
    }

    /**
     * Create the weekly availability. Returns false when this employee already has one.
     *
     * @param array $shifts ['monday' => ['9AM to 9PM Morning', ...], ...]
     */
    public function createWeekly(int $userId, array $shifts, array $attributes): bool
    {
        if (WeeklyAvailability::where('user_id', $userId)->exists()) {
            return false;
        }

        try {
            WeeklyAvailability::create($attributes + ['user_id' => $userId, 'shifts' => $this->cleanShifts($shifts)]);
        } catch (UniqueConstraintViolationException $e) {
            return false; // submitted twice at the same moment
        }

        return true;
    }

    /** Update the weekly availability. Returns false when there is nothing to update. */
    public function updateWeekly(int $userId, array $shifts, array $attributes): bool
    {
        $record = WeeklyAvailability::where('user_id', $userId)->first();

        return $record ? $record->update($attributes + ['shifts' => $this->cleanShifts($shifts)]) : false;
    }

    /** Delete the weekly availability; afterwards a new one can be submitted. */
    public function deleteWeekly(int $userId): bool
    {
        return WeeklyAvailability::where('user_id', $userId)->delete() > 0;
    }

    /** All seven days in order, each with a list of unique shift names. */
    private function cleanShifts(array $shifts): array
    {
        $clean = [];
        foreach (array_keys(WeeklyAvailability::DAYS) as $day) {
            $clean[$day] = collect($shifts[$day] ?? [])
                ->map(fn ($shift) => trim((string) $shift))
                ->filter()
                ->unique()
                ->values()
                ->all();
        }

        return $clean;
    }

    /* ---------------------------------------------------------------------
     | Single-day API (used by the current mobile app version)
     * ------------------------------------------------------------------- */

    /**
     * Get all availabilities for the authenticated user (API).
     */
    public function getUserAvailabilities($status = null)
    {
        $user = Auth::user();

        $availabilities = Availability::where('user_id', $user->id)
            ->orderBy('date', 'desc') // ya 'asc' agar oldest pehle chahiye
            ->get();

        return [
            'status' => true,
            'message' => 'Availabilities retrieved successfully',
            'availabilities' => $availabilities,
        ];
    }

    private function dayExists(int $userId, $date, $shift, $exceptId = null): bool
    {
        return Availability::where('user_id', $userId)
            ->whereDate('date', Carbon::parse($date)->toDateString())
            ->where('shift', trim((string) $shift))
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->exists();
    }

    /**
     * Create a new availability (API).
     */
    public function createAvailability(array $data)
    {
        $user = Auth::user();

        if ($this->dayExists($user->id, $data['date'], $data['shift'])) {
            return [
                'status' => false,
                'message' => 'You have already submitted this shift for this date.',
                'code' => 422
            ];
        }

        $availability = DB::transaction(function () use ($user, $data) {
            // the admin page shows the weekly availability, so add this weekday + shift to it
            $weekly = WeeklyAvailability::firstOrNew(['user_id' => $user->id], ['status' => 'approved']);
            $shifts = $weekly->shifts ?? [];
            $shifts[strtolower(Carbon::parse($data['date'])->englishDayOfWeek)][] = $data['shift'];
            $weekly->shifts = $this->cleanShifts($shifts);
            $weekly->save();

            return Availability::create([
                'user_id' => $user->id,
                'date' => $data['date'],
                'shift' => trim($data['shift']),
                'user_notes' => $data['user_notes'] ?? null,
                'status' => 'approved'
            ]);
        });

        return [
            'status' => true,
            'message' => 'Availability submitted successfully',
            'availability' => $availability
        ];
    }

    /**
     * Update an availability (API).
     */
    public function updateAvailability($id, array $data)
    {
        $user = Auth::user();
        $availability = Availability::where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$availability) {
            return [
                'status' => false,
                'message' => 'Availability not found or access denied.',
                'code' => 404
            ];
        }

        if ($availability->status !== 'pending') {
            return [
                'status' => false,
                'message' => 'Only pending availabilities can be updated.',
                'code' => 422
            ];
        }

        $date  = $data['date'] ?? $availability->date;
        $shift = $data['shift'] ?? $availability->shift;

        if ($this->dayExists($user->id, $date, $shift, $availability->id)) {
            return [
                'status' => false,
                'message' => 'You have already submitted this shift for this date.',
                'code' => 422
            ];
        }

        $availability->update([
            'date' => $date,
            'shift' => trim($shift),
            'user_notes' => $data['user_notes'] ?? $availability->user_notes,
        ]);

        return [
            'status' => true,
            'message' => 'Availability updated successfully',
            'availability' => $availability
        ];
    }

    /**
     * Delete an availability (API).
     */
    public function deleteAvailability($id)
    {
        $user = Auth::user();
        $availability = Availability::where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$availability) {
            return [
                'status' => false,
                'message' => 'Availability not found or access denied.',
                'code' => 404
            ];
        }

        if ($availability->status !== 'pending') {
            return [
                'status' => false,
                'message' => 'Only pending availabilities can be deleted.',
                'code' => 422
            ];
        }

        $availability->delete();

        return [
            'status' => true,
            'message' => 'Availability deleted successfully'
        ];
    }
}
