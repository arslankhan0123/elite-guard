<?php

namespace App\Services;

use App\Models\AdminNotification;
use App\Models\RunSheet;
use App\Models\SiteTourItem;
use App\Models\SiteTourItemScan;
use App\Models\User;
use App\Notifications\MissedCheckpointsNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * "Missed checkpoints" alert, checked every time the guard scans (site tour or run sheet).
 *
 * The scan APIs only accept a scan inside the round's own time window, so a round that is over can
 * no longer be scanned. When a scan comes in we look at the guard's EARLIER rounds of the same tour
 * (or run sheets of the same shift) whose time is over and compare:
 *     total check points shown in the app   vs   check points really scanned
 * If some are missing, ONE alert is sent for them (each round is reported only once):
 *   - the guard gets a push
 *   - SuperAdmins get bell + push + email
 *   - Admins with the "Missed Checkpoints" permission get bell + push (no email)
 */
class MissedCheckpointsService
{
    /** @param string $kind 'site_tour' | 'run_sheet'   @param int $currentId site_tour_item_id | run_sheet_id just scanned */
    public function checkAfterScan(string $kind, int $currentId): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        // runs after the response was sent, never breaks the scan API
        app()->terminating(function () use ($kind, $currentId, $user) {
            try {
                $result = $kind === 'run_sheet'
                    ? $this->runSheetMissed($currentId, $user)
                    : $this->siteTourMissed($currentId, $user);

                if ($result && $result['missed'] > 0) {
                    $this->notify($user, $result);
                }
            } catch (\Throwable $e) {
                Log::error('[MissedCheckpointsService] ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
            }
        });
    }

    // ───────────────────────── site tour ─────────────────────────

    private function siteTourMissed(int $currentId, $user): ?array
    {
        $tz  = config('app.timezone', 'UTC');
        $now = Carbon::now($tz);

        $current = SiteTourItem::with('siteTour')->find($currentId);
        if (! $current || ! $current->site_tour_id) {
            return null;
        }

        // round number of every item inside the tour (same rule as the app list)
        $rounds   = SiteTourItem::where('site_tour_id', $current->site_tour_id)
            ->orderBy('date')->orderBy('start_time')->orderBy('id')->get(['id']);
        $roundTotal = $rounds->count();
        $roundOf    = [];
        foreach ($rounds->values() as $i => $r) {
            $roundOf[$r->id] = $i + 1;
        }

        $items = SiteTourItem::with('site.nfcTags')
            ->where('site_tour_id', $current->site_tour_id)
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentId)
            ->get();

        $scans = SiteTourItemScan::whereIn('site_tour_item_id', $items->pluck('id'))
            ->where('user_id', $user->id)->get()->groupBy('site_tour_item_id');

        $lines = [];
        $missedSum = 0;
        $totalSum  = 0;
        $siteName  = $current->site?->name ?? optional($items->first()?->site)->name;

        foreach ($items as $item) {
            if (empty($item->date) || empty($item->start_time) || empty($item->end_time) || ! $item->site) {
                continue;
            }
            $date  = Carbon::parse($item->date)->format('Y-m-d');
            $start = Carbon::parse($date . ' ' . Carbon::parse($item->start_time)->format('H:i:s'), $tz);
            $end   = Carbon::parse($date . ' ' . Carbon::parse($item->end_time)->format('H:i:s'), $tz);
            if ($end->lessThanOrEqualTo($start)) {
                $end->addDay();
            }
            if ($end->gt($now)) {
                continue; // round not over yet
            }

            $round = $roundOf[$item->id] ?? 1;
            $tags  = $item->site->nfcTags->filter(fn ($t) => $t->appliesToRound($round, $roundTotal));
            if ($tags->isEmpty()) {
                continue;
            }

            $scannedIds = isset($scans[$item->id]) ? $scans[$item->id]->pluck('nfc_tag_id')->unique() : collect();
            $scanned    = $tags->pluck('id')->intersect($scannedIds)->count();
            $missed     = $tags->count() - $scanned;
            if ($missed <= 0) {
                continue;
            }

            if (! Cache::add($this->key('st', $item->id), 1, now()->addDays(3))) {
                continue; // already reported
            }

            $lines[]    = 'Round ' . $round . ' (' . $start->format('g:i A') . ' - ' . $end->format('g:i A') . '): scanned ' . $scanned . ' of ' . $tags->count();
            $missedSum += $missed;
            $totalSum  += $tags->count();
        }

        if (! $lines) {
            return null;
        }

        return [
            'kind'    => 'site_tour',
            'name'    => $current->siteTour?->name ?: 'Site Tour',
            'site'    => $siteName ?: 'N/A',
            'missed'  => $missedSum,
            'total'   => $totalSum,
            'details' => implode("\n", $lines),
            'shift_id' => $current->siteTour?->shift_id,
        ];
    }

    // ───────────────────────── run sheet ─────────────────────────

    private function runSheetMissed(int $currentId, $user): ?array
    {
        $tz  = config('app.timezone', 'UTC');
        $now = Carbon::now($tz);

        $current = RunSheet::find($currentId);
        if (! $current) {
            return null;
        }

        $query = RunSheet::with(['site.nfcTags', 'scans'])
            ->where('user_id', $user->id)
            ->where('id', '!=', $currentId);
        if ($current->shift_id) {
            $query->where('shift_id', $current->shift_id);
        } else {
            $query->whereNull('shift_id')->where('date', $current->date);
        }

        $lines = [];
        $missedSum = 0;
        $totalSum  = 0;
        $sites     = [];

        foreach ($query->get() as $rs) {
            if (empty($rs->date) || empty($rs->start_time) || empty($rs->end_time) || ! $rs->site) {
                continue;
            }
            $date  = Carbon::parse($rs->date)->format('Y-m-d');
            $start = Carbon::parse($date . ' ' . Carbon::parse($rs->start_time)->format('H:i:s'), $tz);
            $end   = Carbon::parse($date . ' ' . Carbon::parse($rs->end_time)->format('H:i:s'), $tz);
            if ($end->lessThanOrEqualTo($start)) {
                $end->addDay(); // window wraps past midnight
            }
            if ($end->gt($now)) {
                continue;
            }

            $total = $rs->site->nfcTags->count(); // what the app shows as total_tags
            if ($total === 0) {
                continue;
            }
            $scanned = $rs->scans->pluck('nfc_tag_id')->unique()->count();
            $missed  = $total - $scanned;
            if ($missed <= 0) {
                continue;
            }

            if (! Cache::add($this->key('rs', $rs->id), 1, now()->addDays(3))) {
                continue;
            }

            $label      = ($rs->run_sheet_name ?: 'Run Sheet') . ' - ' . ($rs->site->name ?? 'Site');
            $lines[]    = $label . ' (' . $start->format('g:i A') . ' - ' . $end->format('g:i A') . '): scanned ' . $scanned . ' of ' . $total;
            $sites[]    = $rs->site->name ?? 'Site';
            $missedSum += $missed;
            $totalSum  += $total;
        }

        if (! $lines) {
            return null;
        }

        return [
            'kind'    => 'run_sheet',
            'name'    => 'Run Sheet',
            'site'    => implode(', ', array_unique($sites)),
            'missed'  => $missedSum,
            'total'   => $totalSum,
            'details' => implode("\n", $lines),
            'shift_id' => $current->shift_id,
        ];
    }

    // ───────────────────────── notify ─────────────────────────

    private function notify($user, array $r): void
    {
        $now     = Carbon::now(config('app.timezone', 'UTC'));
        $tagBase = 'missed_cp_' . $user->id . '_' . $now->timestamp;
        $summary = "{$user->name} missed {$r['missed']} of {$r['total']} checkpoints in {$r['name']} ({$r['site']}).";

        AdminNotification::create([
            'type'     => 'missed_checkpoints',
            'title'    => "Missed Checkpoints: {$user->name}",
            'message'  => $summary . ' ' . str_replace("\n", '; ', $r['details']),
            'shift_id' => $r['shift_id'] ?? null,
            'user_id'  => $user->id,
        ]);

        // the guard
        MissedCheckpointsNotification::pushTo($user, $user->name, $r['name'], $r['missed'], $r['total'], true, $tagBase . '_guard');

        // SuperAdmins + Admins with the permission (skip the guard himself)
        $recipients = User::whereIn('role', ['SuperAdmin', 'Admin'])->get()
            ->filter(fn ($u) => $u->hasAdminPermission('missed_checkpoints', 'list') && (int) $u->id !== (int) $user->id);

        foreach ($recipients as $admin) {
            if (! empty($admin->fcm_token)) {
                MissedCheckpointsNotification::pushTo($admin, $user->name, $r['name'], $r['missed'], $r['total'], false, $tagBase . '_' . $admin->id);
            }

            // emails: SuperAdmins only (same skip rule as the other alerts)
            if ($admin->role !== 'SuperAdmin' || empty($admin->email) || strcasecmp(trim($admin->email), 'arslan.devsspace@gmail.com') === 0) {
                continue;
            }
            try {
                $html = view('emails.missed-checkpoints', [
                    'guardName'    => $user->name,
                    'tourName'     => $r['name'],
                    'siteName'     => $r['site'],
                    'missed'       => $r['missed'],
                    'total'        => $r['total'],
                    'details'      => $r['details'],
                    'dashboardUrl' => url('/dashboard'),
                    'submittedBy'  => $user->name,
                    'label'        => 'Missed Checkpoints',
                    'submittedAt'  => $now->format('d M Y, g:i A'),
                ])->render();

                TenantMailSender::sendHtml($admin->email, $admin->name, "⚠️ Missed Checkpoints: {$user->name} ({$r['name']})", $html);
            } catch (\Throwable $e) {
                Log::warning("[MissedCheckpointsService] Email FAILED to {$admin->email}: " . $e->getMessage());
            }
        }
    }

    private function key(string $type, int $id): string
    {
        return 'missed_checkpoints:' . DB::connection()->getDatabaseName() . ':' . $type . ':' . $id;
    }
}
