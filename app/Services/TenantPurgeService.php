<?php

namespace App\Services;

use App\Models\Master\Tenant;
use App\Models\Master\TenantUserLookup;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Permanently deletes a tenant: its database, its master records and its media files.
 *
 * Media lives in ONE shared folder (storage/app/public) for every tenant, so a file is
 * removed only when it is referenced by this tenant and by NO other database
 * (master DB, default DB, every other tenant DB). Anything also referenced elsewhere is kept.
 * If any other database cannot be scanned, nothing is deleted at all.
 */
class TenantPurgeService
{
    private const SKIP_TABLES = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'failed_jobs', 'job_batches', 'password_reset_tokens'];

    private const STRING_TYPES = ['char', 'varchar', 'tinytext', 'text', 'mediumtext', 'longtext', 'json'];

    private const FILE_REGEX = '~[\w\-./%+@()]+\.(?:jpe?g|png|gif|webp|bmp|svg|heic|pdf|docx?|xlsx?|csv|zip|mp4|mov|mp3|txt)\b~i';

    /**
     * @return array{files_deleted:int,files_kept_shared:int,bytes_freed:int,database:string}
     */
    public function purge(Tenant $tenant): array
    {
        @set_time_limit(0);
        @ignore_user_abort(true);

        $dbName = (string) $tenant->db_name;

        $this->assertSafeToDrop($dbName);

        // 1) Everything this tenant's DB points to (database still exists here)
        $own = $this->collectTokens($this->connect('purge_own', $dbName), $dbName, null);

        // 2) Which of those files exist on disk (only inside storage/app/public)
        $candidates = [];
        foreach (array_keys($own) as $token) {
            $path = $this->resolveFile($token);
            if ($path !== null) {
                $candidates[$token] = $path;
            }
        }

        // 3) Same files referenced by any OTHER database? -> keep them. Failure to scan = abort.
        $shared = $this->findSharedTokens($tenant, $candidates);

        // 4) Drop the database first. If this fails nothing else is touched.
        DB::purge('purge_own');
        DB::connection('mysql')->statement("DROP DATABASE `{$dbName}`");

        // 5) Master records
        TenantUserLookup::on('master')->where('tenant_id', $tenant->id)->delete();
        $tenantName = $tenant->name;
        $tenantId   = $tenant->id;
        $tenant->delete();

        // 6) Files that only this tenant used
        $deleted = 0;
        $kept    = 0;
        $bytes   = 0;
        $root    = realpath(storage_path('app/public'));

        foreach ($candidates as $token => $path) {
            if (isset($shared[$token]) || isset($shared['basename:' . basename($token)])) {
                $kept++;
                continue;
            }

            $real = realpath($path);
            if ($real === false || ! is_file($real) || ! str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
                continue;
            }

            $size = @filesize($real) ?: 0;
            if (@unlink($real)) {
                $deleted++;
                $bytes += $size;
            }
        }

        Log::warning("Tenant purged: #{$tenantId} {$tenantName} ({$dbName}); files deleted={$deleted}, kept(shared)={$kept}, bytes={$bytes}");

        return [
            'files_deleted'     => $deleted,
            'files_kept_shared' => $kept,
            'bytes_freed'       => $bytes,
            'database'          => $dbName,
        ];
    }

    /**
     * Delete uploaded files (URLs / paths exactly as stored in the DB) ONLY when no database
     * references them any more (master, default and every tenant DB are scanned).
     * Call this AFTER the records that pointed to the files were removed.
     * If any database cannot be scanned nothing is deleted.
     *
     * @return array{deleted:int,kept_shared:int,bytes:int}
     */
    public function deleteUnreferencedFiles(array $rawValues): array
    {
        $result     = ['deleted' => 0, 'kept_shared' => 0, 'bytes' => 0];
        $candidates = [];

        foreach ($rawValues as $raw) {
            if (! is_string($raw) || $raw === '' || str_starts_with($raw, 'data:')) {
                continue;
            }

            if (! preg_match_all(self::FILE_REGEX, $raw, $m)) {
                continue;
            }

            foreach ($m[0] as $piece) {
                $token = $this->normalize($piece);
                $path  = $token === null ? null : $this->resolveFile($token);

                if ($path !== null) {
                    $candidates[$token] = $path;
                }
            }
        }

        if (empty($candidates)) {
            return $result;
        }

        $wanted = [];
        foreach (array_keys($candidates) as $token) {
            $wanted[$token] = true;
            $wanted['basename:' . basename($token)] = true;
        }

        $databases = array_merge(
            [config('database.connections.master.database'), config('database.connections.mysql.database')],
            Tenant::on('master')->pluck('db_name')->all()
        );

        $referenced = [];
        foreach (array_unique(array_filter($databases)) as $db) {
            if (! $this->databaseExists($db)) {
                continue;
            }

            try {
                $referenced += $this->collectTokens($this->connect('purge_scan', $db), $db, $wanted);
            } catch (\Throwable $e) {
                throw new \RuntimeException("Could not safely check database `{$db}` for shared media, no file was deleted. ({$e->getMessage()})");
            }

            DB::purge('purge_scan');
        }

        $root = realpath(storage_path('app/public'));

        foreach ($candidates as $token => $path) {
            if (isset($referenced[$token]) || isset($referenced['basename:' . basename($token)])) {
                $result['kept_shared']++;
                continue;
            }

            $real = realpath($path);
            if ($real === false || ! is_file($real) || ! str_starts_with($real, $root . DIRECTORY_SEPARATOR)) {
                continue;
            }

            $size = @filesize($real) ?: 0;
            if (@unlink($real)) {
                $result['deleted']++;
                $result['bytes'] += $size;
            }
        }

        return $result;
    }

    private function assertSafeToDrop(string $dbName): void
    {
        if (! preg_match('/^elite_guard_tenant_[a-z0-9_]+$/', $dbName)) {
            throw new \RuntimeException("Refusing to drop `{$dbName}`: not a tenant database name.");
        }

        $protected = array_filter([
            config('database.connections.mysql.database'),
            config('database.connections.master.database'),
            'mysql', 'information_schema', 'performance_schema', 'sys',
        ]);

        if (in_array($dbName, $protected, true)) {
            throw new \RuntimeException("Refusing to drop protected database `{$dbName}`.");
        }
    }

    /** Tokens from other databases that match a candidate file. */
    private function findSharedTokens(Tenant $tenant, array $candidates): array
    {
        if (empty($candidates)) {
            return [];
        }

        $wanted = [];
        foreach (array_keys($candidates) as $token) {
            $wanted[$token] = true;
            $wanted['basename:' . basename($token)] = true;
        }

        $others = [
            config('database.connections.master.database'),
            config('database.connections.mysql.database'),
        ];

        foreach (Tenant::on('master')->where('id', '!=', $tenant->id)->pluck('db_name') as $name) {
            $others[] = $name;
        }

        $shared = [];
        foreach (array_unique(array_filter($others)) as $i => $db) {
            if ($db === $tenant->db_name) {
                continue;
            }

            if (! $this->databaseExists($db)) {
                continue;
            }

            try {
                $found = $this->collectTokens($this->connect('purge_scan', $db), $db, $wanted);
            } catch (\Throwable $e) {
                throw new \RuntimeException("Could not safely check database `{$db}` for shared media, nothing was deleted. ({$e->getMessage()})");
            }

            $shared += $found;
            DB::purge('purge_scan');
        }

        return $shared;
    }

    private function databaseExists(string $db): bool
    {
        return DB::connection('mysql')->selectOne(
            'SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?',
            [$db]
        ) !== null;
    }

    /**
     * Scan every text-like column of a database and return file tokens found.
     * With $only set, only tokens (and 'basename:x' keys) present in $only are returned.
     *
     * @return array<string,true>
     */
    private function collectTokens(string $connection, string $db, ?array $only): array
    {
        $columns = DB::connection($connection)->select(
            'SELECT TABLE_NAME AS t, COLUMN_NAME AS c FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = ? AND DATA_TYPE IN (' . implode(',', array_fill(0, count(self::STRING_TYPES), '?')) . ')
             ORDER BY TABLE_NAME',
            array_merge([$db], self::STRING_TYPES)
        );

        $byTable = [];
        foreach ($columns as $col) {
            if (in_array($col->t, self::SKIP_TABLES, true)) {
                continue;
            }
            $byTable[$col->t][] = $col->c;
        }

        $tokens = [];

        foreach ($byTable as $table => $cols) {
            $query = DB::connection($connection)->table($table)->select($cols);

            foreach ($query->cursor() as $row) {
                foreach ((array) $row as $value) {
                    if (! is_string($value) || $value === '' || ! str_contains($value, '.')) {
                        continue;
                    }

                    if (preg_match_all(self::FILE_REGEX, $value, $m)) {
                        foreach ($m[0] as $raw) {
                            $token = $this->normalize($raw);
                            if ($token === null) {
                                continue;
                            }

                            if ($only === null) {
                                $tokens[$token] = true;
                            } else {
                                if (isset($only[$token])) {
                                    $tokens[$token] = true;
                                }
                                if (isset($only['basename:' . basename($token)])) {
                                    $tokens['basename:' . basename($token)] = true;
                                }
                            }
                        }
                    }
                }
            }
        }

        return $tokens;
    }

    private function normalize(string $raw): ?string
    {
        $path = urldecode($raw);

        if (($pos = strpos($path, '/storage/')) !== false) {
            $path = substr($path, $pos + strlen('/storage/'));
        }

        $path = ltrim($path, '/');

        foreach (['storage/app/public/', 'public/', 'storage/'] as $prefix) {
            if (str_starts_with($path, $prefix)) {
                $path = substr($path, strlen($prefix));
                break;
            }
        }

        if ($path === '' || str_contains($path, '..') || str_contains($path, "\0")) {
            return null;
        }

        return $path;
    }

    /** Absolute path if the token is a real file inside storage/app/public, else null. */
    private function resolveFile(string $token): ?string
    {
        $root = realpath(storage_path('app/public'));
        if ($root === false) {
            return null;
        }

        $full = realpath($root . DIRECTORY_SEPARATOR . $token);

        if ($full === false || ! is_file($full) || ! str_starts_with($full, $root . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $full;
    }

    private function connect(string $name, string $database): string
    {
        $options = extension_loaded('pdo_mysql') ? array_filter([
            \PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
        ]) : [];

        if (extension_loaded('pdo_mysql')) {
            // unbuffered so large tables are streamed, not loaded into memory
            $options[\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY] = false;
        }

        Config::set("database.connections.{$name}", [
            'driver'         => 'mysql',
            'host'           => config('database.connections.mysql.host', '127.0.0.1'),
            'port'           => config('database.connections.mysql.port', 3306),
            'database'       => $database,
            'username'       => config('database.connections.mysql.username'),
            'password'       => config('database.connections.mysql.password'),
            'unix_socket'    => '',
            'charset'        => 'utf8mb4',
            'collation'      => 'utf8mb4_unicode_ci',
            'prefix'         => '',
            'prefix_indexes' => true,
            'strict'         => false,
            'engine'         => null,
            'options'        => $options,
        ]);

        DB::purge($name);

        return $name;
    }
}
