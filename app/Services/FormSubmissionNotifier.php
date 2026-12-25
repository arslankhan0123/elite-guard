<?php

namespace App\Services;

use App\Models\AdminNotification;
use App\Models\User;
use App\Notifications\FormSubmittedNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Called after a form / report is stored through the API.
 *  - the user who submitted gets a push
 *  - SuperAdmins get bell + push + email
 *  - Admins (with the matching permission in the Permissions tab) get bell + push only (no email)
 * It runs after the API response has been sent and never breaks the API.
 */
class FormSubmissionNotifier
{
    /**
     * @param string $type  admin_notifications.type and permission key, e.g. 'report_incident'
     * @param string $label text shown to people, e.g. 'Incident Report'
     */
    public function notify(string $type, string $label): void
    {
        $submitter = Auth::user();
        if (! $submitter) {
            return;
        }

        $run = function () use ($type, $label, $submitter) {
            try {
                $this->send($type, $label, $submitter);
            } catch (\Throwable $e) {
                Log::error("[FormSubmissionNotifier] {$type}: " . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
            }
        };

        // run after the response is sent so the app is not kept waiting for FCM / SMTP
        app()->terminating($run);
    }

    private function send(string $type, string $label, $submitter): void
    {
        $now   = Carbon::now(config('app.timezone', 'UTC'));
        $tag   = $type . '_' . $submitter->id . '_' . $now->timestamp;
        $title = $label . ' Submitted';

        // Bell (visible to SuperAdmins + Admins with the permission)
        AdminNotification::create([
            'type'    => $type,
            'title'   => "{$title}: {$submitter->name}",
            'message' => "{$submitter->name} submitted a {$label}.",
            'user_id' => $submitter->id,
        ]);

        // 1) the user who submitted
        FormSubmittedNotification::pushTo($submitter, $type, $label, $submitter->name, true, $tag . '_user');

        // 2) SuperAdmins + permitted Admins (skip the submitter, he already got his own push)
        $recipients = User::whereIn('role', ['SuperAdmin', 'Admin'])->get()
            ->filter(fn ($u) => $u->hasAdminPermission($type, 'list') && (int) $u->id !== (int) $submitter->id);

        foreach ($recipients as $admin) {
            if (! empty($admin->fcm_token)) {
                FormSubmittedNotification::pushTo($admin, $type, $label, $submitter->name, false, $tag . '_' . $admin->id);
            }

            // emails: SuperAdmins only (same skip rule as the other alerts)
            if ($admin->role !== 'SuperAdmin' || empty($admin->email) || strcasecmp(trim($admin->email), 'arslan.devsspace@gmail.com') === 0) {
                continue;
            }
            try {
                $html = view('emails.form-submitted', [
                    'label'        => $label,
                    'submittedBy'  => $submitter->name,
                    'submittedAt'  => $now->format('d M Y, g:i A'),
                    'dashboardUrl' => url('/dashboard'),
                ])->render();

                TenantMailSender::sendHtml($admin->email, $admin->name, "📝 {$title}: {$submitter->name}", $html);
            } catch (\Throwable $e) {
                Log::warning("[FormSubmissionNotifier] Email FAILED to {$admin->email}: " . $e->getMessage());
            }
        }
    }
}
