<?php

namespace App\Notifications\Concerns;

/**
 * FCM options that make a push behave like an incoming call:
 * high priority (wakes a sleeping / killed app), loud alarm channel + sound,
 * public lock-screen visibility, sticky until dismissed.
 *
 * The Android channel id "panic_alert" and the sound "panic_alarm" must exist in the Flutter app
 * (channel created with Importance.max, sound file in android/app/src/main/res/raw/panic_alarm.mp3,
 * ios: panic_alarm.caf added to the Runner bundle).
 */
trait CallStyleFcm
{
    public const ANDROID_CHANNEL = 'panic_alert';
    public const ALERT_SOUND     = 'panic_alarm';

    protected function callStyleOptions(): array
    {
        return [
            'android' => [
                'priority' => 'high',
                'ttl'      => '60s',
                'notification' => [
                    'channel_id'            => self::ANDROID_CHANNEL,
                    'sound'                 => self::ALERT_SOUND,
                    'default_sound'         => false,
                    'notification_priority' => 'PRIORITY_MAX',
                    'visibility'            => 'PUBLIC',
                    'sticky'                => true,
                    'vibrate_timings'       => ['0s', '1s', '0.5s', '1s', '0.5s', '1s'],
                ],
            ],
            'apns' => [
                'headers' => [
                    'apns-priority'  => '10',
                    'apns-push-type' => 'alert',
                ],
                'payload' => [
                    'aps' => [
                        'sound'              => self::ALERT_SOUND . '.caf',
                        'interruption-level' => 'time-sensitive',
                        'content-available'  => 1,
                    ],
                ],
            ],
        ];
    }

    protected function callStyleData(): array
    {
        return [
            'call_style' => 'true',
            'sound'      => self::ALERT_SOUND,
            'channel_id' => self::ANDROID_CHANNEL,
        ];
    }
}
