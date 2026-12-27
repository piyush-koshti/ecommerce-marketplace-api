<?php

namespace App\Console\Commands;

use App\Models\InventoryItem;
use App\Services\OperationalChecks;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class MarketplaceOperationsStatus extends Command
{
    protected $signature = 'marketplace:ops-status {--preflight : Check local configuration against the production runbook}';

    protected $description = 'Report marketplace database, migration, queue and low-stock operational status.';

    public function handle(): int
    {
        try {
            DB::connection()->getPdo();
            $this->info('Database: connected');
        } catch (Throwable) {
            $this->error('Database: unavailable');

            return self::FAILURE;
        }

        $this->line('Database driver: '.DB::connection()->getDriverName());
        if (Schema::hasTable('migrations')) {
            $this->line('Applied migrations: '.DB::table('migrations')->count());
            Artisan::call('migrate:status', ['--no-ansi' => true]);
            $this->line(Artisan::output());
        } else {
            $this->warn('Migration table missing');
        }
        $this->line('Queue connection: '.config('queue.default'));

        if (Schema::hasTable('failed_jobs')) {
            $this->line('Failed jobs: '.DB::table('failed_jobs')->count());
        } else {
            $this->warn('Failed jobs: table missing');
        }

        if (Schema::hasTable('inventory_items')) {
            $lowStock = InventoryItem::query()
                ->whereRaw('(quantity_on_hand - quantity_reserved - quantity_damaged) <= low_stock_threshold')
                ->count();
            $this->line('Low-stock inventory records: '.$lowStock);
        }

        if (Schema::hasTable('data_operations')) {
            $this->line('Queued data operations: '.DB::table('data_operations')->where('status', 'queued')->count());
            $this->line('Failed data operations: '.DB::table('data_operations')->where('status', 'failed')->count());
        }

        if ($this->option('preflight')) {
            $connection = config('queue.default');
            $driver = config("queue.connections.$connection.driver");
            $password = config('marketplace.backup.archive_password');
            $tick = rescue(fn () => cache()->get('marketplace.scheduler.last_tick'), null, false);
            $worker = rescue(fn () => cache()->get('marketplace.worker.last_processed'), null, false);
            $operations = app(OperationalChecks::class);
            $checks = [
                ...$operations->configuration(),
                ...$operations->reconciliation(),
                'Asynchronous worker completion recorded in shared cache' => is_int($worker) && $worker > 0 && $worker <= now()->timestamp && in_array(config('cache.stores.'.config('cache.default').'.driver'), ['database', 'redis', 'memcached'], true),
                'No failed queue jobs' => Schema::hasTable('failed_jobs') && ! DB::table('failed_jobs')->exists(),
                'Application key configured' => filled(config('app.key')),
                'Session SameSite configured' => in_array(config('session.same_site'), ['strict', 'lax', 'none'], true),
                'Scheduler heartbeat within two minutes' => is_int($tick) && $tick <= now()->timestamp && $tick >= now()->subMinutes(2)->timestamp,
                'No deliveries awaiting reconciliation' => Schema::hasTable('notice_deliveries') && ! DB::table('notice_deliveries')->where('status', 'review')->exists(),
                'Production environment' => app()->environment('production'),
                'Debug disabled' => ! config('app.debug'),
                'HTTPS application URL' => parse_url((string) config('app.url'), PHP_URL_SCHEME) === 'https' && filled(parse_url((string) config('app.url'), PHP_URL_HOST)) && parse_url((string) config('app.url'), PHP_URL_USER) === null,
                'Secure session cookies' => config('session.secure') && config('session.http_only'),
                'MySQL database' => DB::connection()->getDriverName() === 'mysql',
                'Persistent queue with retry interval over 60 seconds' => in_array($driver, ['database', 'redis'], true) && config("queue.connections.$connection.retry_after") > 60,
                'Shared scheduler cache' => in_array(config('cache.stores.'.config('cache.default').'.driver'), ['database', 'redis', 'memcached'], true),
                'Scheduled backups enabled' => config('marketplace.backup.schedule_enabled'),
                'Application archive protection configured' => class_exists(\ZipArchive::class) && is_string($password) && strlen($password) >= 24,
                'Logging enabled' => ! in_array(config('logging.default'), [null, '', 'null'], true),
                'Migration files applied' => Schema::hasTable('migrations') && ! array_diff(array_keys(app('migrator')->getMigrationFiles(database_path('migrations'))), DB::table('migrations')->pluck('migration')->all()),
            ];
            foreach ($checks as $label => $ok) {
                $this->line(($ok ? 'OK ' : 'CHECK ').$label);
            }
            $this->warn('Host supervision, alert delivery, protected copies and recovery authorization require separate evidence.');
            if (in_array(false, $checks, true)) {
                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
