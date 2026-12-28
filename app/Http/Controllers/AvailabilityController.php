<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\WeeklyAvailability;
use App\Notifications\AvailabilityReminderNotification;
use App\Repositories\AvailabilityRepository;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AvailabilityController extends Controller
{
    /** A shift with fewer available guards than this is highlighted as "Low cover". */
    private const MIN_GUARDS = 4;

    protected $availabilityRepo;

    public function __construct(AvailabilityRepository $availabilityRepo)
    {
        $this->availabilityRepo = $availabilityRepo;
    }

    /**
     * Weekly availability grid: all employees x Monday-Sunday (Admin). It is the same for every week.
     */
    public function index()
    {
        $guards = $this->availabilityRepo->allForAdmin();
        $totals = $this->totals($guards);

        $stats = [
            'total'     => $guards->count(),
            'submitted' => $guards->whereNotNull('status')->count(),
            'approved'  => $guards->where('status', 'approved')->count(),
            'pending'   => $guards->where('status', 'pending')->count(),
            'missing'   => $guards->whereNull('status')->count(),
            'low'       => collect($totals)->flatten()->filter(fn ($n) => $n < self::MIN_GUARDS)->count(),
        ];

        return view('admin.availabilities.index', [
            'days'         => WeeklyAvailability::DAYS,
            'guards'       => $guards,
            'roles'        => $guards->pluck('role')->unique()->sort()->values(),
            'totals'       => $totals,
            'stats'        => $stats,
            'minGuards'    => self::MIN_GUARDS,
            'shiftOptions' => $this->availabilityRepo->shiftOptions(),
        ]);
    }

    /**
     * Create the weekly availability of an employee. Only once: afterwards it can only be updated.
     */
    public function store(Request $request)
    {
        [$userId, $shifts, $attributes] = $this->validated($request);

        if (! $this->availabilityRepo->createWeekly($userId, $shifts, $attributes)) {
            return back()->with('error', 'This employee already has a weekly availability. Please edit it instead.');
        }

        return back()->with('success', 'Weekly availability added successfully.');
    }

    /**
     * Update the weekly availability (shifts, status and admin notes).
     */
    public function update(Request $request)
    {
        [$userId, $shifts, $attributes] = $this->validated($request);

        if (! $this->availabilityRepo->updateWeekly($userId, $shifts, $attributes)) {
            return back()->with('error', 'No weekly availability found for this employee.');
        }

        return back()->with('success', 'Weekly availability updated successfully.');
    }

    /**
     * Delete the weekly availability of an employee.
     */
    public function destroy(Request $request)
    {
        $data = $request->validate(['user_id' => 'required|integer']);

        $this->availabilityRepo->deleteWeekly((int) $data['user_id']);

        return back()->with('success', 'Weekly availability deleted successfully.');
    }

    /**
     * Push notification to every employee who has not submitted his availability yet.
     */
    public function remind()
    {
        $missing = $this->availabilityRepo->allForAdmin()->whereNull('status');
        $sent    = 0;

        foreach (User::whereIn('id', $missing->pluck('id'))->whereNotNull('fcm_token')->where('fcm_token', '!=', '')->get() as $user) {
            try {
                $user->notify(new AvailabilityReminderNotification());
                $sent++;
            } catch (\Throwable $e) {
                Log::error("Failed to send availability reminder to user {$user->id}: " . $e->getMessage());
            }
        }

        $notSent = $missing->count() - $sent;
        $message = "Reminder sent to {$sent} guard(s)."
            . ($notSent > 0 ? " {$notSent} could not be reached (not logged in to the app, or sending failed)." : '');

        return back()->with($sent > 0 ? 'success' : 'error', $message);
    }

    /**
     * Download the grid as a CSV file (opens in Excel).
     */
    public function export()
    {
        $guards = $this->availabilityRepo->allForAdmin();
        $totals = $this->totals($guards);

        return response()->streamDownload(function () use ($guards, $totals) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            $header = ['Guard', 'Role'];
            $footer = ['Guards available', ''];
            foreach (WeeklyAvailability::DAYS as $day => $label) {
                foreach (['day', 'night'] as $period) {
                    $header[] = $label . ' ' . ucfirst($period);
                    $footer[] = $totals[$day][$period];
                }
            }
            fputcsv($out, [...$header, 'Status']);

            // a leading = + - @ would be run as a formula by Excel
            $safe = fn ($text) => preg_match('/^[=+\-@]/', $text) ? "'" . $text : $text;

            foreach ($guards as $guard) {
                $line = [$safe($guard->name), $safe($guard->role)];
                foreach (array_keys(WeeklyAvailability::DAYS) as $day) {
                    foreach (['day', 'night'] as $period) {
                        $shifts = $guard->slots[$day][$period] ?? [];
                        $line[] = $guard->status === null ? '-' : ($shifts ? $safe(implode(' / ', $shifts)) : 'No');
                    }
                }
                fputcsv($out, [...$line, $guard->status ? ucfirst($guard->status) : 'Missing']);
            }

            fputcsv($out, $footer);
            fclose($out);
        }, 'guard-availability.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Guards available per weekday and shift; rejected ones are not counted. */
    private function totals($guards): array
    {
        $counted = $guards->whereIn('status', ['approved', 'pending']);
        $totals  = [];

        foreach (array_keys(WeeklyAvailability::DAYS) as $day) {
            foreach (['day', 'night'] as $period) {
                $totals[$day][$period] = $counted->filter(fn ($guard) => ! empty($guard->slots[$day][$period]))->count();
            }
        }

        return $totals;
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'user_id'     => 'required|exists:users,id',
            'shifts'      => 'nullable|array',
            'shifts.*'    => 'array',
            'shifts.*.*'  => 'string|max:255',
            'status'      => 'required|in:pending,approved,rejected',
            'admin_notes' => 'nullable|string|max:2000',
        ]);

        return [
            (int) $data['user_id'],
            $data['shifts'] ?? [],
            ['status' => $data['status'], 'admin_notes' => $data['admin_notes'] ?? null],
        ];
    }
}
