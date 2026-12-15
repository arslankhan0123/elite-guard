<?php

namespace App\Services;

use RuntimeException;

class TenantMailSender
{
    /**
     * Send a raw HTML email using the CURRENT tenant's saved SMTP settings
     * (the per-company "SMTP Settings" the admin configures in their profile),
     * instead of the global .env mailer.
     *
     * $inlineImages: [cid => absolute file path]. Reference them in the HTML as <img src="cid:NAME">.
     *
     * Throws RuntimeException if this tenant has not configured SMTP.
     */
    public static function sendHtml(string $toEmail, ?string $toName, string $subject, string $html, array $inlineImages = []): void
    {
        // Never attempt to send to an empty/invalid address (prevents bounces / undelivered mail)
        if (! filter_var((string) $toEmail, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException("Invalid recipient email: '" . (string) $toEmail . "'.");
        }

        [$mailer, $fromAddress, $fromName] = TenantSmtpMailer::make(
            'tenant_runtime_smtp',
            "This company's SMTP settings are not configured."
        );

        $mailer->html($html, function ($message) use ($toEmail, $toName, $subject, $fromAddress, $fromName, $inlineImages) {
            $message->to($toEmail, $toName)
                ->subject($subject)
                ->from($fromAddress, $fromName);

            foreach ($inlineImages as $cid => $path) {
                if (is_file($path)) {
                    $message->getSymfonyMessage()->embedFromPath($path, $cid, @mime_content_type($path) ?: null);
                }
            }
        });
    }
}
