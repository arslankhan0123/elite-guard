<?php

namespace App\Console\Commands;

use App\Models\Master\Tenant;
use App\Services\TenantService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class AddRequestFormsToTenants extends Command
{
    protected $signature = 'tenants:add-request-forms';

    protected $description = 'Create the request_forms and request_form_attachments tables in every tenant database';

    private const MIGRATION = 'database/migrations/2026_12_21_000000_create_request_forms_tables.php';

    // replaces the old branch_city text column with city_id (cities table)
    private const CITY_MIGRATION = 'database/migrations/2026_12_21_010000_replace_branch_city_with_city_id_in_request_forms.php';

    private const TABLES = ['request_forms', 'request_form_attachments'];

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

                if (! $schema->hasTable('users')) {
                    $this->warn("Skipped {$tenant->db_name}: users table not found.");
                    $skipped++;
                    continue;
                }

                $missing   = array_filter(self::TABLES, fn ($t) => ! $schema->hasTable($t));
                $needsCity = ! $schema->hasTable('request_forms')
                    || ! $schema->hasColumn('request_forms', 'city_id')
                    || $schema->hasColumn('request_forms', 'branch_city');

                if (empty($missing) && ! $needsCity) {
                    $this->line("Already done: {$tenant->db_name}");
                    $skipped++;
                    continue;
                }

                if (! empty($missing)) {
                    $this->runMigration(self::MIGRATION);

                    if (! $schema->hasTable('request_forms') || ! $schema->hasTable('request_form_attachments')) {
                        throw new \RuntimeException('request form tables were not created.');
                    }
                }

                $this->runMigration(self::CITY_MIGRATION);

                if (! $schema->hasColumn('request_forms', 'city_id')) {
                    throw new \RuntimeException('city_id column was not created.');
                }

                $this->info("Request form tables ready: {$tenant->db_name}");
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

    private function runMigration(string $path): void
    {
        $exitCode = Artisan::call('migrate', [
            '--database'       => 'tenant',
            '--path'           => $path,
            '--force'          => true,
            '--no-interaction' => true,
        ]);

        if ($exitCode !== 0) {
            throw new \RuntimeException("migration {$path} failed: " . trim(Artisan::output()));
        }
    }
}
