<?php

namespace App\Console\Commands;

use App\Models\Master\Tenant;
use App\Services\TenantService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AddQuotationsToTenants extends Command
{
    protected $signature = 'tenants:add-quotations';

    protected $description = 'Create the quotations and quotation_items tables in all tenant databases';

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

                // quotations reference companies, customers and sites
                foreach (['companies', 'customers', 'sites'] as $required) {
                    if (! $schema->hasTable($required)) {
                        $this->warn("Skipped {$tenant->db_name}: {$required} table not found (run tenants:add-customers first if customers is missing).");
                        $skipped++;
                        continue 2;
                    }
                }

                if ($schema->hasTable('quotations') && $schema->hasTable('quotation_items')) {
                    $this->line("Already done: {$tenant->db_name}");
                    $skipped++;
                    continue;
                }

                $exitCode = Artisan::call('migrate', [
                    '--database'       => 'tenant',
                    '--path'           => 'database/migrations/2026_12_03_000000_create_quotations_tables.php',
                    '--force'          => true,
                    '--no-interaction' => true,
                ]);

                $isReady = $schema->hasTable('quotations') && $schema->hasTable('quotation_items');

                if ($exitCode !== 0 || ! $isReady) {
                    $this->error("Migration failed for {$tenant->db_name}: " . trim(Artisan::output()));
                    $failed++;
                    continue;
                }

                $this->info("Quotations ready: {$tenant->db_name}");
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
