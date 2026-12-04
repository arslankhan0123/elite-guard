<?php

namespace App\Console\Commands;

use App\Models\Master\Tenant;
use App\Services\TenantService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AddSchedulePermissionsToTenants extends Command
{
    protected $signature = 'tenants:add-schedule-permissions';

    protected $description = 'Add the schedule previous/next/filter admin permissions to existing admins in all tenant databases';

    private const MIGRATION = '2026_12_03_010000_add_schedule_navigation_permissions';

    public function handle(): int
    {
        $tenants = Tenant::on('master')->whereNotNull('db_name')->get();
        $updated = 0;
        $skipped = 0;
        $failed  = 0;

        foreach ($tenants as $tenant) {
            try {
                TenantService::setTenant($tenant);

                $schema = Schema::connection('tenant');

                if (! $schema->hasColumn('users', 'admin_permissions')) {
                    $this->warn("Skipped {$tenant->db_name}: users.admin_permissions column not found.");
                    $skipped++;
                    continue;
                }

                // Run once per tenant, otherwise later permission changes by the SuperAdmin would be reset.
                if ($schema->hasTable('migrations')
                    && DB::connection('tenant')->table('migrations')->where('migration', self::MIGRATION)->exists()) {
                    $this->line("Already done: {$tenant->db_name}");
                    $skipped++;
                    continue;
                }

                $exitCode = Artisan::call('migrate', [
                    '--database'       => 'tenant',
                    '--path'           => 'database/migrations/' . self::MIGRATION . '.php',
                    '--force'          => true,
                    '--no-interaction' => true,
                ]);

                $isReady = DB::connection('tenant')->table('migrations')->where('migration', self::MIGRATION)->exists();

                if ($exitCode !== 0 || ! $isReady) {
                    $this->error("Migration failed for {$tenant->db_name}: " . trim(Artisan::output()));
                    $failed++;
                    continue;
                }

                $this->info("Schedule permissions added: {$tenant->db_name}");
                $updated++;
            } catch (Throwable $exception) {
                $this->error("Failed: {$tenant->db_name} — {$exception->getMessage()}");
                $failed++;
            } finally {
                DB::purge('tenant');
            }
        }

        TenantService::resetTenant();
        $this->newLine();
        $this->info("Finished. Updated: {$updated}; skipped: {$skipped}; failed: {$failed}.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
