<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Throwable;

class ImportSqlite extends Command
{
    protected $signature = 'lawazem:import-sqlite {--create-database : Create the configured MySQL database if missing}';

    protected $description = 'Migrate an empty MySQL database and transfer the existing SQLite workspace data';

    private const TABLES = [
        'companies', 'users', 'password_reset_tokens', 'products', 'orders', 'order_items',
        'permissions', 'roles', 'model_has_permissions', 'model_has_roles',
        'role_has_permissions', 'stripe_events',
    ];

    public function handle(): int
    {
        $connection = config('database.default');
        $target = config('database.connections.'.$connection);
        if (! in_array($target['driver'] ?? null, ['mysql', 'mariadb'], true)) {
            $this->error('Configure DB_CONNECTION=mysql before running this command.');

            return self::FAILURE;
        }

        $source = database_path('database.sqlite');
        if (! is_file($source)) {
            $this->error('No source database found at database/database.sqlite.');

            return self::FAILURE;
        }

        // Use an independent connection; never change or migrate the source database.
        config(['database.connections.sqlite_import' => [
            'driver' => 'sqlite', 'database' => $source, 'prefix' => '',
            'foreign_key_constraints' => true,
        ]]);

        try {
            $sqlite = DB::connection('sqlite_import');
            foreach (self::TABLES as $table) {
                if (! $sqlite->getSchemaBuilder()->hasTable($table)) {
                    $this->error("Source table {$table} is missing. Import has not started.");

                    return self::FAILURE;
                }
            }

            if ($this->option('create-database')) {
                $database = $target['database'] ?? '';
                if (! preg_match('/\A[a-zA-Z0-9_]+\z/', $database) || ! empty($target['url'])) {
                    $this->error('Database creation requires a plain DB_DATABASE name and no DB_URL override.');

                    return self::FAILURE;
                }
                $server = array_replace($target, ['database' => null, 'url' => null]);
                config(['database.connections.mysql_setup' => $server]);
                DB::connection('mysql_setup')->statement("CREATE DATABASE IF NOT EXISTS `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                DB::disconnect('mysql_setup');
            }

            $mysql = DB::connection($connection);
            // Refuse a merge before making schema or data changes to an existing workspace.
            foreach (self::TABLES as $table) {
                if ($mysql->getSchemaBuilder()->hasTable($table) && $mysql->table($table)->exists()) {
                    $this->error("Target table {$table} contains data. Import refused; nothing was overwritten.");

                    return self::FAILURE;
                }
            }

            // Schema migrations run separately because MySQL DDL commits implicitly.
            if (Artisan::call('migrate', ['--database' => $connection, '--force' => true]) !== 0) {
                $this->error(Artisan::output());

                return self::FAILURE;
            }
            $this->output->write(Artisan::output());

            $counts = [];
            $mysql->transaction(function () use ($sqlite, $mysql, &$counts) {
                foreach (self::TABLES as $table) {
                    $columns = $sqlite->getSchemaBuilder()->getColumnListing($table);
                    $orderColumn = in_array('id', $columns, true) ? 'id' : $columns[0];
                    $counts[$table] = 0;
                    $sqlite->table($table)->orderBy($orderColumn)->chunk(100, function ($rows) use ($mysql, $table, &$counts) {
                        $mysql->table($table)->insert($rows->map(fn ($row) => (array) $row)->all());
                        $counts[$table] += $rows->count();
                    });
                    if ($mysql->table($table)->count() !== $counts[$table]) {
                        throw new \RuntimeException("Row count verification failed for {$table}.");
                    }
                }
            });

            $this->table(['Table', 'Rows transferred'], collect($counts)->map(fn ($count, $table) => [$table, $count])->values()->all());
            $this->info('Workspace data transferred to MySQL. Existing passwords, roles, orders, and trial dates are preserved.');
            $this->line('The original SQLite file is unchanged. Sign in again at '.config('app.url').'.');

            return self::SUCCESS;
        } catch (Throwable $e) {
            report($e);
            $this->error('Import could not finish: '.$e->getMessage());
            $this->line('Imported rows are rolled back on failure. The original SQLite file remains unchanged.');

            return self::FAILURE;
        } finally {
            DB::disconnect('sqlite_import');
        }
    }
}
