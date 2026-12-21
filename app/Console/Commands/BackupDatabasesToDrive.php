<?php

namespace App\Console\Commands;

use App\Models\Master\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class BackupDatabasesToDrive extends Command
{
    protected $signature = 'db:backup-drive
                            {--keep=6 : Keep this many days on Drive (older backups are deleted after the new one is uploaded)}
                            {--no-upload : Only create the local backup file, do not touch Google Drive}';

    protected $description = 'Dump the master, default and every tenant database into one .sql.gz file, upload it to Google Drive (rclone) and delete Drive backups older than --keep days.';

    public function handle(): int
    {
        @set_time_limit(0);

        $stamp  = now()->format('Y-m-d');
        $dir    = storage_path('app/backups');
        $final  = "{$dir}/db-{$stamp}.sql.gz";
        $part   = $final . '.part';
        $remote = env('BACKUP_RCLONE_REMOTE', 'gdrive:elite-guard-db-backups');

        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            return $this->failWith("Cannot create backup folder: {$dir}");
        }

        // 1) which databases
        $expected = array_values(array_unique(array_filter(array_merge(
            [config('database.connections.master.database'), config('database.connections.mysql.database')],
            Tenant::on('master')->pluck('db_name')->all()
        ))));

        $existing = collect(DB::connection('mysql')->select('SELECT SCHEMA_NAME AS n FROM information_schema.SCHEMATA'))
            ->pluck('n')->all();

        $databases = array_values(array_intersect($expected, $existing));
        $missing   = array_values(array_diff($expected, $existing));

        if (empty($databases)) {
            return $this->failWith('No database found to back up.');
        }

        foreach ($missing as $name) {
            $this->warn("Skipped (not found or no access): {$name}");
            Log::warning("db:backup-drive skipped missing database {$name}");
        }

        // 2) dump -> gzip
        $this->info('Dumping ' . count($databases) . ' database(s)...');

        $cmd = [
            env('BACKUP_MYSQLDUMP_BIN', 'mysqldump'),
            '--host=' . config('database.connections.mysql.host', '127.0.0.1'),
            '--port=' . config('database.connections.mysql.port', 3306),
            '--user=' . config('database.connections.mysql.username'),
            '--single-transaction', '--quick', '--skip-lock-tables', '--no-tablespaces',
            '--default-character-set=utf8mb4',
            '--databases',
            ...$databases,
        ];

        $gz = @gzopen($part, 'wb6');
        if (! $gz) {
            return $this->failWith("Cannot write {$part}");
        }

        // password goes through the environment, never on the command line
        $dump = new Process($cmd, null, ['MYSQL_PWD' => (string) config('database.connections.mysql.password')]);
        $dump->setTimeout(null);
        $dump->run(function ($type, $buffer) use ($gz) {
            if ($type === Process::OUT) {
                gzwrite($gz, $buffer);
            }
        });
        gzclose($gz);

        if (! $dump->isSuccessful()) {
            @unlink($part);
            return $this->failWith('mysqldump failed: ' . trim($dump->getErrorOutput()));
        }

        if (! @rename($part, $final) || filesize($final) < 10000) {
            return $this->failWith('Backup file looks wrong (too small or could not be saved).');
        }

        $mb = round(filesize($final) / 1048576, 1);
        $this->info("Backup created: {$final} ({$mb} MB)");

        // 3) upload + retention on Drive
        if (! $this->option('no-upload')) {
            $rclone = env('BACKUP_RCLONE_BIN', 'rclone');
            $conf   = env('BACKUP_RCLONE_CONFIG');
            $extra  = $conf ? ['--config', $conf] : [];

            $upload = new Process([$rclone, 'copy', $final, $remote, ...$extra]);
            $upload->setTimeout(null);
            $upload->run();

            if (! $upload->isSuccessful()) {
                return $this->failWith('Upload to Google Drive failed: ' . trim($upload->getErrorOutput()));
            }

            $this->info("Uploaded to {$remote}");

            // keep today + previous days: --keep=6 deletes the backup that is 6 days old
            $days   = max(2, (int) $this->option('keep'));
            $delete = new Process([$rclone, 'delete', $remote, '--min-age', "{$days}d", '--drive-use-trash=false', ...$extra]);
            $delete->setTimeout(null);
            $delete->run();

            if (! $delete->isSuccessful()) {
                $this->warn('Old backups could not be cleaned on Drive: ' . trim($delete->getErrorOutput()));
                Log::warning('db:backup-drive cleanup failed: ' . trim($delete->getErrorOutput()));
            }
        }

        // 4) keep only the last 2 days on the server itself
        foreach (glob($dir . '/db-*.sql.gz') ?: [] as $old) {
            if (filemtime($old) < now()->subDays(2)->getTimestamp()) {
                @unlink($old);
            }
        }

        Log::info("db:backup-drive OK: {$final} ({$mb} MB), databases=" . count($databases));

        if (! empty($missing)) {
            $this->warn('Backup done, but these databases were NOT included: ' . implode(', ', $missing));
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function failWith(string $message): int
    {
        $this->error($message);
        Log::error('db:backup-drive: ' . $message);

        return self::FAILURE;
    }
}
