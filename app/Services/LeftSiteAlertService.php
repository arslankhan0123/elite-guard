<?php

namespace App\Services;

use App\Models\AdminNotification;
use App\Models\User;
use App\Notifications\LeftSiteNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * "Left site" alert. Called from GET /api/shifts/active with the user's current location.
 * When the guard is clocked in on the shift and is more than RADIUS metres from the site, the
 * guard + all SuperAdmins + Admins with the "left_site" permission are notified (push, email, bell).
 * Only ONE alert per "leave": the flag is cleared when the guard comes back inside the radius.
 */
class LeftSiteAlertService
{
    public const RADIUS = 500; // metres (same as clock-in)

    public function check($user, $shift, $attendance, $lat, $lng): void
    {
        try {
            if (! $user || ! $shift || ! $attendance || ! $attendance->clock_in_at || $attendance->clock_out_at) {
                return;
            }
            $site = $shift->site;
            if (! $site || ! $site->latitude || ! $site->longitude || ! is_numeric($lat) || ! is_numeric($lng)) {
                return;
            }

            $distance = $this->distance((float) $lat, (float) $lng, (float) $site->latitude, (float) $site->longitude);
            $key      = 'left_site_alert:' . DB::connection()->getDatabaseName() . ':' . $attendance->id;

            if ($distance <= self::RADIUS) {
                Cache::forget($key); // back on site: the next leave will alert again
                return;
            }

            // add() is atomic: only the first request after leaving sends the alert
            if (! Cache::add($key, now()->toDateTimeString(), now()->addHours(16))) {
                return;
            }

            $this->notify($user, $shift, $site, (int) round($distance));
        } catch (\Throwable $e) {
            Log::error('[LeftSiteAlertService] ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
        }
    }

    private function notify($user, $shift, $site, int $distance): void
    {
        $siteName  = $site->name ?? 'Site';
        $now       = Carbon::now(config('app.timezone', 'UTC'));
        $tagBase   = 'left_site_' . $shift->id . '_' . $now->timestamp;
        $shiftDate = $shift->date ? Carbon::parse($shift->date)->format('d M Y') : '';
        $shiftName = $shift->shift_name ?: 'Regular Shift';

        // Bell notification (shown to SuperAdmins + Admins with the permission)
        AdminNotification::create([
            'type'     => 'left_site',
            'title'    => "Left Site: {$user->name}",
            'message'  => "{$user->name} has left {$siteName} ({$distance} m away) during an active shift.",
            'shift_id' => $shift->id,
            'user_id'  => $user->id,
        ]);

        // The guard himself
        LeftSiteNotification::pushTo($user, $user->name, $siteName, $distance, true, $tagBase . '_guard');

        // SuperAdmins + Admins who have the "Left Site" permission (skip the guard himself)
        $recipients = User::whereIn('role', ['SuperAdmin', 'Admin'])->get()
            ->filter(fn ($u) => $u->hasAdminPermission('left_site', 'list') && (int) $u->id !== (int) $user->id);

        foreach ($recipients as $admin) {
            if (! empty($admin->fcm_token)) {
                LeftSiteNotification::pushTo($admin, $user->name, $siteName, $distance, false, $tagBase . '_' . $admin->id);
            }

            if ($admin->role !== 'SuperAdmin' || empty($admin->email) || strcasecmp(trim($admin->email), 'arslan.devsspace@gmail.com') === 0) {
                continue; // emails go to SuperAdmins only (Admins get push only)
            }
            try {
                $html = view('emails.left-site', [
                    'guardName'    => $user->name,
                    'siteName'     => $siteName,
                    'shiftName'    => $shiftName,
                    'shiftDate'    => $shiftDate,
                    'distance'     => $distance,
                    'radius'       => self::RADIUS,
                    'time'         => $now->format('g:i A'),
                    'dashboardUrl' => url('/dashboard'),
                ])->render();

                TenantMailSender::sendHtml($admin->email, $admin->name, "⚠️ Left Site: {$user->name} at {$siteName}", $html);
            } catch (\Throwable $e) {
                Log::warning("[LeftSiteAlertService] Email FAILED to {$admin->email}: " . $e->getMessage());
            }
        }
    }

    private function distance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r  = 6371000;
        $dl = deg2rad($lat2 - $lat1);
        $dn = deg2rad($lon2 - $lon1);
        $a  = sin($dl / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dn / 2) ** 2;

        return $r * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
