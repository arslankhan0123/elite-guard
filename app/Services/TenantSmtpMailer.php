<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Mail\Mailer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Symfony\Component\Mailer\Transport\Smtp\Auth\XOAuth2Authenticator;

/**
 * Builds the mailer for the CURRENT tenant's saved SMTP settings.
 *
 * Two authentication types:
 *  - password: normal SMTP username + password
 *  - oauth:    Microsoft 365 OAuth 2.0 (client credentials + XOAUTH2),
 *              which does not depend on the mailbox password
 */
class TenantSmtpMailer
{
    private const TOKEN_SCOPE = 'https://outlook.office365.com/.default';

    /**
     * @return array{0: Mailer, 1: string, 2: string} mailer, from address, from name
     */
    public static function make(string $mailerName, string $notConfiguredMessage): array
    {
        $host        = Setting::get('smtp_host');
        $port        = Setting::get('smtp_port');
        $encryption  = Setting::get('smtp_encryption');
        $username    = Setting::get('smtp_username');
        $fromAddress = Setting::get('smtp_from_address');
        $fromName    = Setting::get('smtp_from_name');

        if (! filled($host) || ! filled($port) || ! filled($fromAddress) || ! filled($fromName)) {
            throw new RuntimeException($notConfiguredMessage);
        }

        $scheme = match ($encryption) {
            'ssl'         => 'smtps',
            'tls', 'none' => 'smtp',
            default       => throw new RuntimeException('The saved SMTP encryption setting is invalid.'),
        };

        $useOAuth = Setting::get('smtp_auth_type', 'password') === 'oauth';

        if ($useOAuth) {
            $password = static::accessToken();
        } else {
            $encrypted = Setting::get('smtp_password_encrypted');
            $password = filled($encrypted) ? Crypt::decryptString($encrypted) : null;
        }

        config([
            "mail.mailers.{$mailerName}" => [
                'transport'    => 'smtp',
                'scheme'       => $scheme,
                'host'         => $host,
                'port'         => (int) $port,
                'username'     => filled($username) ? $username : null,
                'password'     => $password,
                'timeout'      => 30,
                'auto_tls'     => $encryption !== 'none',
                'local_domain' => parse_url(config('app.url'), PHP_URL_HOST),
            ],
        ]);

        // Clear any previously resolved instance so new credentials take effect
        Mail::purge($mailerName);
        $mailer = Mail::mailer($mailerName);

        if ($useOAuth) {
            $mailer->getSymfonyTransport()->setAuthenticators([new XOAuth2Authenticator()]);
        }

        return [$mailer, $fromAddress, $fromName];
    }

    /**
     * Microsoft Entra access token, cached (encrypted) until shortly before it expires.
     */
    private static function accessToken(): string
    {
        $tenantId = Setting::get('smtp_oauth_tenant_id');
        $clientId = Setting::get('smtp_oauth_client_id');
        $encryptedSecret = Setting::get('smtp_oauth_client_secret_encrypted');

        if (! filled($tenantId) || ! filled($clientId) || ! filled($encryptedSecret)) {
            throw new RuntimeException('Microsoft 365 OAuth settings are incomplete (Tenant ID, Client ID and Client Secret are required).');
        }

        // A new secret gives a new ciphertext, so an old cached token is never reused
        $cacheKey = 'smtp_oauth_token_' . sha1($tenantId . '|' . $clientId . '|' . $encryptedSecret);

        if ($cached = Cache::get($cacheKey)) {
            return Crypt::decryptString($cached);
        }

        $response = Http::asForm()->timeout(20)->post(
            "https://login.microsoftonline.com/{$tenantId}/oauth2/v2.0/token",
            [
                'client_id'     => $clientId,
                'client_secret' => Crypt::decryptString($encryptedSecret),
                'scope'         => self::TOKEN_SCOPE,
                'grant_type'    => 'client_credentials',
            ]
        );

        $token = $response->json('access_token');

        if (! $response->successful() || ! filled($token)) {
            $reason = strtok((string) ($response->json('error_description') ?: 'HTTP ' . $response->status()), "\r\n");

            throw new RuntimeException('Microsoft 365 sign-in failed: ' . $reason);
        }

        $ttl = max(60, (int) $response->json('expires_in', 3600) - 300);
        Cache::put($cacheKey, Crypt::encryptString($token), $ttl);

        return $token;
    }
}
