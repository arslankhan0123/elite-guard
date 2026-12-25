<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use NotificationChannels\Fcm\FcmChannel;
use NotificationChannels\Fcm\FcmMessage;
use NotificationChannels\Fcm\Resources\Notification as FcmNotification;

/** Push sent when a form / report is submitted (to the submitter and to the admins). */
class FormSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected string $type,
        protected string $label,
        protected string $submittedBy,
        protected bool $forSubmitter = false,
        protected ?string $tag = null
    ) {
    }

    public function via(object $notifiable): array
    {
        return [FcmChannel::class];
    }

    public function toFcm($notifiable): FcmMessage
    {
        if ($this->forSubmitter) {
            $title = '✅ ' . $this->label . ' Submitted';
            $body  = "Your {$this->label} has been submitted successfully.";
        } else {
            $title = '📝 ' . $this->label . ' Submitted';
            $body  = "{$this->submittedBy} submitted a {$this->label}.";
        }

        $tag = $this->tag ?? ($this->type . ($this->forSubmitter ? '_user' : '_admin'));

        return (new FcmMessage(notification: new FcmNotification(title: $title, body: $body)))
            ->data([
                'click_action'    => 'FLUTTER_NOTIFICATION_CLICK',
                'type'            => $this->type,
                'audience'        => $this->forSubmitter ? 'user' : 'admin',
                'label'           => $this->label,
                'submitted_by'    => $this->submittedBy,
                'for_guard'       => $this->forSubmitter ? '1' : '0',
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
        return ['type' => $this->type, 'label' => $this->label, 'submitted_by' => $this->submittedBy];
    }

    /** Send the push directly via Firebase and log the real result. Returns true on delivery. */
    public static function pushTo(object $user, string $type, string $label, string $submittedBy, bool $forSubmitter = false, ?string $tag = null): bool
    {
        $prefix = '[FormSubmittedNotification] ';
        $name   = $user->name ?? 'unknown';
        $id     = $user->id ?? 'n/a';
        $token  = $user->fcm_token ?? null;

        if (empty($token)) {
            Log::warning($prefix . "SKIP: user '{$name}' (id={$id}) has no fcm_token.");
            return false;
        }

        try {
            $message = (new self($type, $label, $submittedBy, $forSubmitter, $tag))->toFcm($user);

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
