<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class IsolatedSimulation
{
    public static function available(): bool
    {
        if (! app()->runningUnitTests()) {
            return false;
        }
        $connection = DB::connection();
        if ($connection->getDriverName() === 'sqlite') {
            $database = $connection->getDatabaseName();
            if ($database === ':memory:') {
                return true;
            }
            $path = realpath($database);

            return $path && $path === getenv('QA_BROWSER_DATABASE') && basename($path) === 'browser.sqlite'
                && realpath(dirname($path, 2)) === realpath(sys_get_temp_dir())
                && preg_match('/^(marketplace-admin-|visit-qa-)[a-z0-9_]+$/i', basename(dirname($path)));
        }

        return $connection->getDriverName() === 'mysql' && (bool) getenv('QA_VOUCHER_DATA');
    }

    public static function ensure(): void
    {
        abort_unless(self::available(), 403);
        $connection = DB::connection();
        if ($connection->getDriverName() === 'sqlite') {
            return;
        }
        $directory = getenv('QA_VOUCHER_DATA');
        abort_unless($directory && $connection->getDriverName() === 'mysql' && $connection->getConfig('host') === '127.0.0.1'
            && preg_match('/^qa-mysql-[a-f0-9]{12}$/', basename(dirname($directory)))
            && realpath(dirname($directory, 2)) === realpath(storage_path('app')), 403);
        $server = DB::selectOne('SELECT DATABASE() AS db, @@port AS port, @@datadir AS folder');
        abort_unless($server->db === 'qa_source' && (int) $server->port === 13319 && realpath($directory) && realpath($directory) === realpath($server->folder), 403);
    }
}
