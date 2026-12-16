<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;
use ZipArchive;

class MarketplaceApplicationBackup extends Command
{
    protected $signature = 'marketplace:app-backup';

    protected $description = 'Archive application sources and uploaded files in private storage';

    public function handle(): int
    {
        $disk = Storage::disk('local');
        $disk->makeDirectory('backups');
        $path = $disk->path('backups/application-'.now()->format('Ymd-His-u').'.zip');
        $key = config('marketplace.backup.archive_password');
        if (! class_exists(ZipArchive::class) || ! is_string($key) || strlen($key) < 24) {
            $this->error('ZIP support and a dedicated archive password of at least 24 characters are required.');

            return self::FAILURE;
        }
        $archive = new ZipArchive;
        if ($archive->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            return self::FAILURE;
        }
        try {
            $files = [];
            foreach ($this->sources() as $name => $source) {
                $digest = hash_file('sha256', $source);
                if (! $digest || ! $archive->addFile($source, $name) || ! $archive->setEncryptionName($name, ZipArchive::EM_AES_256, $key)) {
                    throw new RuntimeException('Cannot archive source.');
                }
                $files[$name] = $digest;
            }
            if (! $archive->addFromString('manifest.json', json_encode($files, JSON_THROW_ON_ERROR)) || ! $archive->setEncryptionName('manifest.json', ZipArchive::EM_AES_256, $key) || ! $archive->close()) {
                throw new RuntimeException('Cannot finish backup.');
            }
            chmod($path, 0600);
            $this->info('Private archive created: '.basename($path));

            return self::SUCCESS;
        } catch (Throwable) {
            unset($archive);
            if (is_file($path)) {
                unlink($path);
            }
            $this->error('Archive creation failed. Check file access and ZIP encryption support.');

            return self::FAILURE;
        }
    }

    /** @return \Generator<string,string> */
    private function sources(): \Generator
    {
        foreach (['artisan', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json', 'vite.config.js', 'bootstrap/app.php', 'bootstrap/providers.php', 'public/index.php', 'public/robots.txt', 'public/.htaccess'] as $name) {
            if (is_file(base_path($name)) && ! is_link(base_path($name))) {
                yield $name => base_path($name);
            }
        }
        $roots = ['storage/app/public' => Storage::disk('public')->path(''), 'storage/app/private' => Storage::disk('local')->path('')];
        foreach (['app', 'config', 'database/migrations', 'database/seeders', 'database/factories', 'resources', 'routes', 'lang', 'public/build', 'public/images'] as $dir) {
            $roots[$dir] = base_path($dir);
        }
        foreach ($roots as $dir => $root) {
            $root = rtrim($root, '/\\');
            if (str_starts_with($dir, 'storage/app/') && is_link($root)) {
                $root = realpath($root) ?: throw new RuntimeException('Shared uploads unavailable.');
                if (! is_dir($root)) {
                    throw new RuntimeException('Shared uploads are not a directory.');
                }
            }
            if (! is_dir($root) || is_link($root)) {
                continue;
            }
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS));
            foreach ($iterator as $file) {
                if (! $file->isFile() || $file->isLink()) {
                    continue;
                }
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
                if (str_starts_with($relative, 'backups/') || preg_match('~(^|/)(\.env[^/]*|auth\.json|[^/]*\.(?:pem|key))$~i', $relative)) {
                    continue;
                }
                yield $dir.'/'.$relative => $file->getPathname();
            }
        }
    }
}
