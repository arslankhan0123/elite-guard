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

    protected $description = 'For each tenant, find employees whose Work Eligibility / Security License / Driver License expires today up to 7 days ahead and email the SuperAdmins (via the tenant SMTP settings).';

    /** days-from-today => label */
    private const WINDOWS = [
        7 => 'Expires in 7 days',
        6 => 'Expires in 6 days',
        5 => 'Expires in 5 days',
        4 => 'Expires in 4 days',
        3 => 'Expires in 3 days',
        2 => 'Expires in 2 days',
        1 => 'Expires in 1 day',
        0 => 'Expires today',
    ];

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

        foreach (self::TYPES as $key => $cfg) {
            if ($only && $only !== $key) {
                continue;
            }
            try {
                $this->processType($tenant, $cfg);
            } catch (\Throwable $e) {
                $this->warn("[{$tenant->name}] {$cfg[2]} FAILED: " . $e->getMessage());
                Log::warning("[DocumentExpiry] {$tenant->name} / {$cfg[2]}: " . $e->getMessage());
            }
        }
    }

    private function processType(Tenant $tenant, array $cfg): void
    {
        [$expiryCol, $numberCol, $docLabel, $numberLabel] = $cfg;

        $tz    = Setting::get('timezone', config('app.timezone', 'UTC'));
        $today = $this->option('date')
            ? Carbon::parse($this->option('date'), $tz)->startOfDay()
            : Carbon::now($tz)->startOfDay();

        // date string => days left
        $dateMap = [];
        foreach (array_keys(self::WINDOWS) as $days) {
            $dateMap[$today->copy()->addDays($days)->toDateString()] = $days;
        }

        $licenses = EmployeeLicenseDetail::with('user')
            ->whereNotNull($expiryCol)
            ->whereIn(DB::raw("DATE(`{$expiryCol}`)"), array_keys($dateMap))
            ->get()
            ->filter(fn ($l) => $l->user && ! $l->user->trashed());

        if ($licenses->isEmpty()) {
            $this->line("[{$tenant->name}] {$docLabel}: nothing expiring.");
            return;
        }

        // SuperAdmins of this tenant (all of them get every email)
        $emails = User::where('role', 'SuperAdmin')
            ->where('status', true)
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
            Log::warning("[DocumentExpiry] {$tenant->name} / {$docLabel}: no valid recipient email.");
            return;
        }

        $companyProfile = app(CompanyProfileService::class)->data();
        $generatedAt    = Carbon::now($tz)->format('d M Y, h:i A');

        // ONE email per employee per document
        foreach ($licenses->sortBy(fn ($l) => $l->user->name) as $l) {
            $expiry = Carbon::parse($l->{$expiryCol});
            $days   = $dateMap[$expiry->toDateString()] ?? null;
            if ($days === null) {
                continue;
            }

            $row = [
                'name'      => $l->user->name,
                'email'     => $l->user->email,
                'role'      => $l->user->role,
                'permit'    => $l->{$numberCol},
                'expiry'    => $expiry->format('d M Y'),
                'is_active' => (bool) $l->user->status,
            ];

            $when    = $days === 0 ? 'expires today' : "expires in {$days} " . ($days === 1 ? 'day' : 'days');
            $subject = "{$docLabel} {$when} - {$row['name']}";

            $html = view('emails.document-expiry', [
                'companyProfile' => $companyProfile,
                'groups'         => [['days' => $days, 'label' => self::WINDOWS[$days], 'rows' => [$row]]],
                'total'          => 1,
                'docLabel'       => $docLabel,
                'numberLabel'    => $numberLabel,
                'generatedAt'    => $generatedAt,
                'reportDate'     => $today->format('d M Y'),
            ])->render();

            if ($this->option('dry-run')) {
                $this->line("[{$tenant->name}] DRY RUN - {$subject} -> " . $emails->implode(', '));
                continue;
            }

            $sent = 0;
            foreach ($emails as $email) {
                try {
                    TenantMailSender::sendHtml($email, null, $subject, $html);
                    $sent++;
                } catch (\Throwable $e) {
                    $this->warn("[{$tenant->name}] email to {$email} failed: " . $e->getMessage());
                    Log::error("[DocumentExpiry] {$tenant->name} / {$docLabel}: email to {$email} failed: " . $e->getMessage());
                }
            }

            $this->info("[{$tenant->name}] {$subject}: sent {$sent}/{$emails->count()}.");
        }
    }
}
