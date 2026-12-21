<?php

namespace App\Console\Commands;

use App\Models\Master\Tenant;
use App\Services\TenantPurgeService;
use App\Services\TrashPurgeService;
use App\Services\TenantService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class CleanupOldData extends Command
{
    protected $signature = 'data:cleanup
                            {--only= : Clean only this target (e.g. notifications). Default: all targets in config/data_cleanup.php}
                            {--months= : Override keep_months for the selected target(s)}
                            {--tenant= : Only this tenant id (default: all tenants)}
                            {--dry-run : Only count what would be deleted, delete nothing}';

    protected $description = 'Delete old records (default: older than 2 months) from the tables listed in config/data_cleanup.php, in every tenant database.';

    private const CHUNK = 5000;

    /** uploaded files of purged records; removed at the very end (only if no database uses them any more) */
    private array $filesToRemove = [];

    public function handle(): int
    {
        $targets = config('data_cleanup.targets', []);

        if ($only = $this->option('only')) {
            if (! isset($targets[$only])) {
                $this->error("Unknown target '{$only}'. Available: " . implode(', ', array_keys($targets)));
                return self::FAILURE;
            }
            $targets = [$only => $targets[$only]];
        }

        if (empty($targets)) {
            $this->warn('No cleanup targets configured.');
            return self::SUCCESS;
        }

        $monthsOverride = $this->option('months');
        if ($monthsOverride !== null && (! ctype_digit((string) $monthsOverride) || (int) $monthsOverride < 1)) {
            $this->error('--months must be a whole number of at least 1.');
            return self::FAILURE;
        }

        $dry     = (bool) $this->option('dry-run');
        $tenants = Tenant::on('master')->whereNotNull('db_name')
            ->when($this->option('tenant'), fn ($q, $id) => $q->where('id', $id))
            ->get();

        if ($tenants->isEmpty()) {
            $this->warn('No tenants found.');
            return self::SUCCESS;
        }

        $this->info($dry ? 'DRY RUN - nothing will be deleted.' : 'Cleaning old data...');

        $failed = 0;
        $totals = array_fill_keys(array_keys($targets), 0);

        foreach ($tenants as $tenant) {
            try {
                TenantService::setTenant($tenant);

                foreach ($targets as $key => $target) {
                    $totals[$key] += $this->cleanTarget($tenant, $key, $target, $monthsOverride, $dry);
                }
            } catch (Throwable $e) {
                $failed++;
                $this->error("Failed: {$tenant->db_name} - {$e->getMessage()}");
                Log::error("data:cleanup failed for {$tenant->db_name}: " . $e->getMessage());
            } finally {
                DB::purge('tenant');
            }
        }

        TenantService::resetTenant();

        if (! $dry && ! empty($this->filesToRemove)) {
            $this->removeFiles();
        }

        $this->newLine();
        foreach ($totals as $key => $count) {
            $label = $targets[$key]['label'] ?? $key;
            $this->info(($dry ? 'Would delete' : 'Deleted') . " {$count} row(s): {$label}");
        }

        if (! $dry) {
            Log::info('data:cleanup finished', $totals);
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function removeFiles(): void
    {
        $this->info('Checking uploaded files (' . count(array_unique($this->filesToRemove)) . ') against all databases...');

        try {
            $result = app(TenantPurgeService::class)->deleteUnreferencedFiles(array_unique($this->filesToRemove));
            $mb     = round($result['bytes'] / 1048576, 1);

            $this->info("Files removed: {$result['deleted']} ({$mb} MB freed); kept because still used elsewhere: {$result['kept_shared']}");
            Log::info('data:cleanup files', $result);
        } catch (Throwable $e) {
            $this->error('Files were NOT removed: ' . $e->getMessage());
            Log::error('data:cleanup file removal failed: ' . $e->getMessage());
        }
    }

    /** Permanently delete Trash records older than keep_months (all modules of config/trash.php). */
    private function cleanTrash(Tenant $tenant, array $target, $monthsOverride, bool $dry): int
    {
        $months = max(1, (int) ($monthsOverride ?? $target['keep_months'] ?? 2));
        $cutoff = now()->subMonths($months);
        $schema = Schema::connection('tenant');
        $purger = app(TrashPurgeService::class);
        $total  = 0;

        foreach (config('trash.modules', []) as $key => $cfg) {
            $model = $cfg['model'];
            $table = (new $model)->getTable();

            if (! $schema->hasTable($table) || ! $schema->hasColumn($table, 'deleted_at')) {
                continue;
            }

            $ids = $model::onlyTrashed()->where('deleted_at', '<', $cutoff)->pluck((new $model)->getKeyName());

            if ($dry) {
                $total += $ids->count();
                if ($ids->count()) {
                    $this->line("  {$tenant->db_name}: {$ids->count()} {$cfg['label']} in Trash older than {$months} month(s)");
                }
                continue;
            }

            $done = 0;
            foreach ($ids as $id) {
                // may already be gone (removed together with its parent)
                $record = $model::onlyTrashed()->find($id);
                if (! $record) {
                    continue;
                }

                try {
                    $this->filesToRemove = array_merge($this->filesToRemove, $purger->purgeRecord($cfg, $record));
                    $done++;
                } catch (Throwable $e) {
                    $this->warn("  {$tenant->db_name}: {$cfg['label']} #{$id} not deleted: {$e->getMessage()}");
                    Log::warning("data:cleanup trash {$cfg['label']} #{$id} failed: " . $e->getMessage());
                }
            }

            if ($done) {
                $this->line("  {$tenant->db_name}: deleted {$done} {$cfg['label']} older than {$months} month(s)");
            }
            $total += $done;
        }

        return $total;
    }

    private function cleanTarget(Tenant $tenant, string $key, array $target, $monthsOverride, bool $dry): int
    {
        if (($target['type'] ?? 'table') === 'trash') {
            return $this->cleanTrash($tenant, $target, $monthsOverride, $dry);
        }

        $table  = $target['table'];
        $column = $target['date_column'];
        $months = max(1, (int) ($monthsOverride ?? $target['keep_months'] ?? 2));
        $label  = $target['label'] ?? $key;
        $schema = Schema::connection('tenant');

        if (! $schema->hasTable($table) || ! $schema->hasColumn($table, $column)) {
            $this->line("  {$tenant->db_name}: skipped {$label} (table/column not found)");
            return 0;
        }

        $cutoff = now()->subMonths($months);
        $query  = fn () => DB::connection('tenant')->table($table)->where($column, '<', $cutoff);

        if ($dry) {
            $count = $query()->count();
            $this->line("  {$tenant->db_name}: {$count} {$label} older than {$months} month(s)");
            return $count;
        }

        $deleted = 0;
        do {
            // small batches so the table is never locked for long
            $batch    = $query()->limit(self::CHUNK)->delete();
            $deleted += $batch;
        } while ($batch === self::CHUNK);

        $this->line("  {$tenant->db_name}: deleted {$deleted} {$label} older than {$months} month(s)");

        return $deleted;
    }
}
