<?php

namespace App\Support;

use App\Services\StorefrontContent;

final class CatalogueMedia
{
    public readonly int $mib;

    public readonly int $fileBytes;

    public readonly int $postBytes;

    public readonly int $files;

    public readonly bool $limited;

    public function __construct(StorefrontContent $content)
    {
        $this->mib = max(5, min(10, (int) ($content->settings()['image_limit_mib'] ?? 5)));
        $bytes = $this->mib * 1048576;
        $upload = ini_parse_quantity(ini_get('upload_max_filesize'));
        $this->postBytes = ini_parse_quantity(ini_get('post_max_size'));
        $this->files = (int) ini_get('max_file_uploads');
        $this->fileBytes = min($bytes, $upload > 0 ? $upload : $bytes);
        $this->limited = $this->fileBytes < $bytes || ($this->postBytes > 0 && $this->postBytes < 10 * $bytes + 65536) || $this->files < 10;
    }

    public function rules(bool $optional = false): string
    {
        return ($optional ? 'nullable' : 'required').'|file|image|mimes:jpg,jpeg,png,webp|max:'.($this->mib * 1024).'|dimensions:max_width=4096,max_height=4096';
    }
}
