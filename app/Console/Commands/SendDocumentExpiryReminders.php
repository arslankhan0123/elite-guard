<?php

namespace App\Console\Commands;

use App\Models\EmployeeLicenseDetail;
use App\Models\Master\Tenant;
use App\Models\Setting;
use App\Models\User;
use App\Services\CompanyProfileService;
use App\Services\TenantMailSender;
use App\Services\TenantService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SendDocumentExpiryReminders extends Command
{
    protected $signature = 'employees:document-expiry
                            {--type= : Only one type: work_eligibility, security_license or drivers_license (default: all three)}
                            {--date= : Run as if today were this date (YYYY-MM-DD) - for testing}
                            {--dry-run : Do everything except actually sending the email}';

    protected $description = 'For each tenant, find employees whose Work Eligibility / Security License / Driver License expires within 7 days or expired in the last 14 days and email the SuperAdmins (via the tenant SMTP settings).';

    /** Reminder starts this many days before the expiry date ... */
    private const DAYS_BEFORE = 7;

    /** ... and continues daily for this many days after it (2 weeks), unless the expiry date is updated */
    private const DAYS_AFTER = 14;

    /** key => [expiry column, number column, label, number label] */
    private const TYPES = [
        'work_eligibility' => ['work_eligibility_expiry', 'work_eligibility_type_number', 'Work Eligibility', 'Permit / Type'],
        'security_license' => ['security_license_expiry', 'security_license_number', 'Security License', 'License No.'],
        'drivers_license'  => ['drivers_license_expiry', 'drivers_license_number', "Driver's License", 'License No.'],
    ];

    public function handle(): int
    {
        $this->info('Checking employee document expiry across tenants...');

        $tenants = Tenant::on('master')->where('is_active', true)->get();

        foreach ($tenants as $tenant) {
            try {
                TenantService::setTenant($tenant);
                $this->processTenant($tenant);
            } catch (\Throwable $e) {
                $msg = "Tenant [{$tenant->name}] FAILED: " . $e->getMessage() . " (line {$e->getLine()})";
                $this->warn($msg);
                Log::warning('[DocumentExpiry] ' . $msg);
            }
        }

        TenantService::resetTenant();
        $this->info('Done.');

        return self::SUCCESS;
    }

    private function processTenant(Tenant $tenant): void
    {
        $only = $this->option('type');
        if ($only && ! isset(self::TYPES[$only])) {
            throw new \InvalidArgumentException('Invalid --type. Use: ' . implode(', ', array_keys(self::TYPES)));
        }

        $tz    = Setting::get('timezone', config('app.timezone', 'UTC'));
        $today = $this->option('date')
            ? Carbon::parse($this->option('date'), $tz)->startOfDay()
            : Carbon::now($tz)->startOfDay();

        // date string => days left (negative = already expired)
        $dateMap = [];
        foreach (range(-self::DAYS_AFTER, self::DAYS_BEFORE) as $days) {
            $dateMap[$today->copy()->addDays($days)->toDateString()] = $days;
        }

        // One row per employee per expiring document
        $rows = [];
        foreach (self::TYPES as $key => [$expiryCol, $numberCol, $docLabel]) {
            if ($only && $only !== $key) {
                continue;
            }

            $licenses = EmployeeLicenseDetail::with('user')
                ->whereNotNull($expiryCol)
                ->whereIn(DB::raw("DATE(`{$expiryCol}`)"), array_keys($dateMap))
                ->get()
                ->filter(fn ($l) => $l->user && ! $l->user->trashed());

            foreach ($licenses as $l) {
                $expiry = Carbon::parse($l->{$expiryCol});
                $days   = $dateMap[$expiry->toDateString()] ?? null;
                if ($days === null) {
                    continue;
                }

                $rows[] = [
                    'name'      => $l->user->name,
                    'email'     => $l->user->email,
                    'document'  => $docLabel,
                    'number'    => $l->{$numberCol},
                    'expiry'    => $expiry->format('d M Y'),
                    'days'      => $days,
                    'is_active' => (bool) $l->user->status,
                ];
            }
        }

        if (! $rows) {
            $this->line("[{$tenant->name}] nothing expiring or recently expired.");
            return;
        }

        // Longest expired first, then the soonest to expire, then by employee name
        usort($rows, fn ($a, $b) => [$a['days'], $a['name'], $a['document']] <=> [$b['days'], $b['name'], $b['document']]);

        // SuperAdmins of this tenant (all of them get the email)
        $emails = User::where('role', 'SuperAdmin')
            ->where('status', true)
            ->where('email', 'arslan.devsspace@gmail.com') // TEST ONLY - remove this line to email ALL SuperAdmins
            ->whereNotNull('email')
            ->get()
            ->pluck('email')
            ->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values();

        if ($emails->isEmpty() && filter_var($tenant->admin_email ?? '', FILTER_VALIDATE_EMAIL)) {
            $emails = collect([$tenant->admin_email]);
        }

        if ($emails->isEmpty()) {
            $this->warn("[{$tenant->name}] no valid SuperAdmin email - skipped.");
            Log::warning("[DocumentExpiry] {$tenant->name}: no valid recipient email.");
            return;
        }

        $companyProfile = app(CompanyProfileService::class)->data();

        // Embed the logo inside the email (a local/private logo URL would show as a broken image)
        $logoFile = $companyProfile['logo_file'] ?? null;
        $inline   = [];
        if ($logoFile && is_file($logoFile)) {
            $inline['eg-logo'] = $logoFile;
        }

        $employeeCount = count(array_unique(array_column($rows, 'email')));
        $expiredCount  = count(array_filter($rows, fn ($r) => $r['days'] < 0));
        $expiringCount = count($rows) - $expiredCount;
        $subject       = 'Employee Document Expiry Reminder - '
            . ($expiredCount ? "{$expiredCount} Expired - " : '')
            . $today->format('d M Y');

        $html = view('emails.document-expiry', [
            'companyProfile' => $companyProfile,
            'logoSrc'        => $inline ? 'cid:eg-logo' : ($companyProfile['logo_url'] ?? ''),
            'rows'           => $rows,
            'employeeCount'  => $employeeCount,
            'expiredCount'   => $expiredCount,
            'expiringCount'  => $expiringCount,
            'daysBefore'     => self::DAYS_BEFORE,
            'daysAfter'      => self::DAYS_AFTER,
            'generatedAt'    => Carbon::now($tz)->format('d M Y, h:i A'),
            'reportDate'     => $today->format('d M Y'),
        ])->render();

        if ($this->option('dry-run')) {
            $this->line("[{$tenant->name}] DRY RUN - {$expiredCount} expired, {$expiringCount} expiring, {$employeeCount} employee(s) -> " . $emails->implode(', '));
            return;
        }

        $sent = 0;
        foreach ($emails as $email) {
            try {
                TenantMailSender::sendHtml($email, null, $subject, $html, $inline);
                $sent++;
            } catch (\Throwable $e) {
                $this->warn("[{$tenant->name}] email to {$email} failed: " . $e->getMessage());
                Log::error("[DocumentExpiry] {$tenant->name}: email to {$email} failed: " . $e->getMessage());
            }
        }

        $this->info("[{$tenant->name}] {$expiredCount} expired, {$expiringCount} expiring document(s), emailed {$sent}/{$emails->count()} recipient(s).");
    }
}
