<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use NotificationChannels\Fcm\FcmChannel;
use NotificationChannels\Fcm\FcmMessage;
use NotificationChannels\Fcm\Resources\Notification as FcmNotification;

class PanicTestNotification extends Notification
{
    use Queueable, \App\Notifications\Concerns\CallStyleFcm;

    public const TITLE = 'Panic Alert Test';
    public const BODY  = 'We are testing the panic alert system. This is not a real notification. No action is needed.';

    public function __construct(protected string $senderName)
    {
    }

    public function via(object $notifiable): array
    {
        return [FcmChannel::class];
    }

    public function toFcm($notifiable): FcmMessage
    {
        return (new FcmMessage(notification: new FcmNotification(
            title: self::TITLE,
            body: self::BODY,
        )))
        ->data([
            'click_action' => 'FLUTTER_NOTIFICATION_CLICK',
            'type' => 'panic_test',
            'sender_name' => $this->senderName,
            'is_test' => 'true',
        ] + $this->callStyleData())
        ->custom($this->callStyleOptions());
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'panic_test',
            'sender_name' => $this->senderName,
            'title' => self::TITLE,
            'body' => self::BODY,
        ];
    }
}
