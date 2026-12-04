<?php

namespace App\Console\Commands;

use App\Models\Master\Tenant;
use App\Services\TenantService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AddUniformAssignmentsToTenants extends Command
{
    protected $signature = 'tenants:add-inventory';

    protected $description = 'Create ALL Inventory tables (cities, uniforms, uniform_stocks, uniform_assignments, uniform_assignment_items) in every tenant database';

    /** table to check => migration file, in dependency order */
    private const STEPS = [
        'cities'                   => 'database/migrations/2026_12_04_000000_create_cities_table.php',
        'uniform_stocks'           => 'database/migrations/2026_12_04_010000_create_uniforms_tables.php',
        'uniform_assignment_items' => 'database/migrations/2026_12_04_020000_create_uniform_assignments_tables.php',
    ];

    private const TABLES = ['cities', 'uniforms', 'uniform_stocks', 'uniform_assignments', 'uniform_assignment_items'];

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

                foreach (['users', 'sites'] as $required) {
                    if (! $schema->hasTable($required)) {
                        $this->warn("Skipped {$tenant->db_name}: {$required} table not found.");
                        $skipped++;
                        continue 2;
                    }
                }

                $missing = array_filter(self::TABLES, fn ($t) => ! $schema->hasTable($t));

                if (empty($missing)) {
                    $this->line("Already done: {$tenant->db_name}");
                    $skipped++;
                    continue;
                }

                foreach (self::STEPS as $table => $path) {
                    if ($schema->hasTable($table)) {
                        continue;
                    }

                    $exitCode = Artisan::call('migrate', [
                        '--database'       => 'tenant',
                        '--path'           => $path,
                        '--force'          => true,
                        '--no-interaction' => true,
                    ]);

                    if ($exitCode !== 0 || ! $schema->hasTable($table)) {
                        throw new \RuntimeException("migration {$path} failed: " . trim(Artisan::output()));
                    }
                }

                $this->info("Inventory tables ready: {$tenant->db_name}");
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
