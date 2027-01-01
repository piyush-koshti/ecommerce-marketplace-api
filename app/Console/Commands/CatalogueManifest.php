<?php

namespace App\Console\Commands;

use App\Services\ClothingImport;
use App\Services\ClothingPlan;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

#[Signature('catalogue:manifest {--approved= : Approved local limited manifest SHA-256} {--dry-run : Roll back on isolated MySQL restore} {--limited : Validate the fixed staging subset} {--rehearse : Apply only in isolated in-memory tests} {--check : Validate the saved mapping and incoming images without importing}')]
#[Description('Preview clothing proposals and protect historical catalogue records')]
class CatalogueManifest extends Command
{
    public function handle(ClothingPlan $planner, ClothingImport $import): int
    {
        $dir = storage_path('app/catalogue-refresh');
        $path = $dir.'/catalogue-image-manifest.json';
        try {
            if ($this->option('approved') !== null) {
                if (! $this->option('limited') || $this->option('check') || $this->option('rehearse') || $this->option('dry-run')) {
                    return self::INVALID;
                }
                $import->importApproved($dir, $this->option('approved'));
                $this->info('Approved limited package applied or already recorded.');

                return self::SUCCESS;
            }
            if ($this->option('dry-run')) {
                if (! $this->option('limited') || $this->option('check') || $this->option('rehearse')) {
                    return self::INVALID;
                }
                $import->dryRun($dir);
                $this->info('Limited rehearsal reconciled and rolled back.');

                return self::SUCCESS;
            }
            if ($this->option('limited')) {
                if ($this->option('rehearse')) {
                    return self::INVALID;
                }
                $limited = $import->limitedPlan($dir);
                if (! $this->option('check')) {
                    File::replace($dir.'/limited-staging.json', json_encode($limited, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
                }
                $this->line(json_encode($limited['summary'], JSON_THROW_ON_ERROR));

                return self::SUCCESS;
            }
            if ($this->option('rehearse') && $this->option('check')) {
                $this->error('Choose either package validation or isolated rehearsal.');

                return self::INVALID;
            }
            if ($this->option('rehearse')) {
                $import->rehearse($dir);

                return self::SUCCESS;
            }
            $plan = $planner->build();
            $this->line(json_encode($plan['summary'], JSON_THROW_ON_ERROR));
            $json = json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            if (! $this->option('check')) {
                File::ensureDirectoryExists($dir);
                File::replace($path, $json);
            } else {
                $import->validatePackage($dir, $plan);
                $this->info('Package validated. No records or images changed.');
            }

            return self::SUCCESS;
        } catch (\Throwable $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
    }
}
