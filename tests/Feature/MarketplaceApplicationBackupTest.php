<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

class MarketplaceApplicationBackupTest extends TestCase
{
    public function test_encrypted_application_backup_restores_uploads_and_omits_secrets_and_prior_backups(): void
    {
        $source = Storage::fake('local');
        $public = Storage::fake('public');
        $restore = Storage::fake('restore');
        $source->put('seller-files/fixture.pdf', 'test proof');
        $source->put('backups/previous.sql', 'not for inclusion');
        $source->put('.env', 'not for inclusion');
        $public->put('products/example.webp', 'image fixture');
        config(['marketplace.backup.archive_password' => null]);
        $this->artisan('marketplace:app-backup')->assertFailed();
        $key = Str::random(48);
        config(['marketplace.backup.archive_password' => $key]);
        $this->artisan('marketplace:app-backup')->expectsOutput('Encrypted manifest and file checksums verified.')->assertSuccessful();
        $path = collect($source->files('backups'))->first(fn (string $name): bool => str_ends_with($name, '.zip'));
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($source->path($path)));
        $this->assertFalse($zip->getFromName('manifest.json'));
        $zip->setPassword($key);
        $this->assertTrue($zip->extractTo($restore->path('')));
        $zip->close();
        $manifest = json_decode($restore->get('manifest.json'), true, flags: JSON_THROW_ON_ERROR);
        foreach ($manifest as $name => $hash) {
            if (hash_file('sha256', $restore->path($name)) !== $hash) {
                $this->fail('Restore checksum mismatch for '.$name);
            }
        }
        $restore->assertExists(['routes/api.php', 'composer.lock', 'storage/app/public/products/example.webp']);
        $restore->assertMissing(['.env', 'storage/app/private/.env', 'storage/app/private/backups/previous.sql']);
        $this->assertSame('test proof', $restore->get('storage/app/private/seller-files/fixture.pdf'));
    }
}
