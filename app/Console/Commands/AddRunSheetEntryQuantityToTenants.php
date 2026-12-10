<?php

namespace App\Console\Commands;

use App\Models\Master\Tenant;
use App\Services\TenantService;
use App\Support\RunSheetEntryQuantitySchema;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AddRunSheetEntryQuantityToTenants extends Command
{
    protected $signature = 'tenants:add-runsheet-entry-quantity';

    protected $description = 'Add the quantity column to weekly_run_sheet_entries in every tenant database';

    public function handle(): int
    {
        $tenants = Tenant::on('master')->whereNotNull('db_name')->get();
        $updated = 0;
        $skipped = 0;
        $failed  = 0;

        foreach ($tenants as $tenant) {
            try {
                TenantService::setTenant($tenant);

                if (! Schema::connection('tenant')->hasTable('weekly_run_sheet_entries')) {
                    $this->warn("Skipped {$tenant->db_name}: weekly_run_sheet_entries table not found.");
                    $skipped++;
                    continue;
                }

                if (RunSheetEntryQuantitySchema::apply('tenant')) {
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
