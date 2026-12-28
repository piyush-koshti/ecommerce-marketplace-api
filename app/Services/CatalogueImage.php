<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

class CatalogueImage
{
    public function encode(UploadedFile $file): string
    {
        abort_unless(extension_loaded('gd') && function_exists('imagewebp'), 503, 'WebP processing unavailable.');
        $image = imagecreatefromstring($file->get());
        abort_unless($image, 422, 'Unable to decode image.');
        $width = imagesx($image);
        $height = imagesy($image);
        $ratio = min(1, 1800 / max($width, $height));
        $scaled = imagecreatetruecolor(max(1, (int) round($width * $ratio)), max(1, (int) round($height * $ratio)));
        imagealphablending($scaled, false);
        imagesavealpha($scaled, true);
        imagecopyresampled($scaled, $image, 0, 0, 0, 0, imagesx($scaled), imagesy($scaled), $width, $height);
        ob_start();
        try {
            $ok = imagewebp($scaled, null, 84);
            $bytes = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        abort_unless($ok && $bytes, 422);

        return $bytes;
    }
}
