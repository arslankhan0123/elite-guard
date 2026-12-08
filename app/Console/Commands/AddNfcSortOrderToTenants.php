<?php

namespace App\Console\Commands;

use App\Models\Master\Tenant;
use App\Services\TenantService;
use App\Support\NfcSortOrderSchema;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AddNfcSortOrderToTenants extends Command
{
    protected $signature = 'tenants:add-nfc-sort-order';

    protected $description = 'Add the sort_order column (check point drag & drop order) to nfc_tags in every tenant database';

    public function handle(): int
    {
        $tenants = Tenant::on('master')->whereNotNull('db_name')->get();
        $updated = 0;
        $skipped = 0;
        $failed  = 0;

        foreach ($tenants as $tenant) {
            try {
                TenantService::setTenant($tenant);

                if (! Schema::connection('tenant')->hasTable('nfc_tags')) {
                    $this->warn("Skipped {$tenant->db_name}: nfc_tags table not found.");
                    $skipped++;
                    continue;
                }

                if (NfcSortOrderSchema::apply('tenant')) {
                    $this->info("Updated: {$tenant->db_name}");
                    $updated++;
                } else {
                    $this->line("Already done: {$tenant->db_name}");
                    $skipped++;
                }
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
