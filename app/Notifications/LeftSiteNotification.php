<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use NotificationChannels\Fcm\FcmChannel;
use NotificationChannels\Fcm\FcmMessage;
use NotificationChannels\Fcm\Resources\Notification as FcmNotification;

class LeftSiteNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected string $guardName,
        protected string $siteName,
        protected int $distance,
        protected bool $forGuard = false,
        protected ?string $tag = null
    ) {
    }

    public function via(object $notifiable): array
    {
        return [FcmChannel::class];
    }

    public function toFcm($notifiable): FcmMessage
    {
        if ($this->forGuard) {
            $title = '📍 You Left The Site';
            $body  = "You are {$this->distance} m away from {$this->siteName} while your shift is active. Please return to the site.";
        } else {
            $title = '⚠️ Guard Left Site';
            $body  = "{$this->guardName} has left {$this->siteName} ({$this->distance} m away) during an active shift.";
        }

        $tag = $this->tag ?? ($this->forGuard ? 'left_site_guard' : 'left_site_admin');

        return (new FcmMessage(notification: new FcmNotification(title: $title, body: $body)))
            ->data([
                'click_action'    => 'FLUTTER_NOTIFICATION_CLICK',
                'type'            => 'left_site',
                'audience'        => $this->forGuard ? 'guard' : 'admin',
                'guard_name'      => $this->guardName,
                'site_name'       => $this->siteName,
                'distance'        => (string) $this->distance,
                'for_guard'       => $this->forGuard ? '1' : '0',
                'tag'             => $tag,
                'notification_id' => (string) abs(crc32($tag)),
            ])
            ->custom([
                'android' => ['notification' => ['tag' => $tag]],
                'apns'    => ['headers' => ['apns-collapse-id' => $tag]],
            ]);
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type'       => 'left_site',
            'guard_name' => $this->guardName,
            'site_name'  => $this->siteName,
            'distance'   => $this->distance,
            'for_guard'  => $this->forGuard,
        ];
    }

    /** Send the push directly via Firebase and log the real result. Returns true on delivery. */
    public static function pushTo(object $user, string $guardName, string $siteName, int $distance, bool $forGuard = false, ?string $tag = null): bool
    {
        $prefix = '[LeftSiteNotification] ';
        $name   = $user->name ?? 'unknown';
        $id     = $user->id ?? 'n/a';
        $token  = $user->fcm_token ?? null;

        if (empty($token)) {
            Log::warning($prefix . "SKIP: user '{$name}' (id={$id}) has no fcm_token.");
            return false;
        }

        try {
            $message = (new self($guardName, $siteName, $distance, $forGuard, $tag))->toFcm($user);

            /** @var Messaging $messaging */
            $messaging = app(Messaging::class);
            $report    = $messaging->sendMulticast($message, [$token]);

            $successCount = $report->count() - count($report->failures()->getItems());
            if (! $report->hasFailures() && $successCount > 0) {
                Log::info($prefix . "SUCCESS: push delivered to '{$name}' (id={$id}).");
                return true;
            }

            $reason = 'unknown failure';
            foreach ($report->failures()->getItems() as $failure) {
                $err    = $failure->error();
                $reason = $err ? $err->getMessage() : 'unknown failure';
                break;
            }
            Log::error($prefix . "FAILED: push to '{$name}' (id={$id}) — {$reason}");
            return false;
        } catch (\Throwable $e) {
            Log::error($prefix . "EXCEPTION sending push to '{$name}' (id={$id}): " . $e->getMessage());
            return false;
        }
    }
}
