<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class IsolatedSimulation
{
    public static function ensure(): void
    {
        abort_unless(app()->runningUnitTests(), 403);
        $connection = DB::connection();
        if ($connection->getDriverName() === 'sqlite' && $connection->getDatabaseName() === ':memory:') {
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
