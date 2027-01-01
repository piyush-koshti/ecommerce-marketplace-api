<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductMedia extends Model
{
    protected $fillable = [
        'product_id', 'disk', 'path', 'mime_type', 'size_bytes', 'alt_text', 'sort_order',
    ];

    private function hasProductPath(): bool
    {
        return $this->disk === 'public' && preg_match('~^products/'.(int) $this->product_id.'/[a-zA-Z0-9-]+\.(webp|jpg|jpeg|png)$~D', $this->path) === 1;
    }

    public function hasPreview(): bool
    {
        $disk = Storage::disk('public');

        return $this->hasProductPath()
            && in_array($this->mime_type, ['image/webp', 'image/png', 'image/jpeg'], true)
            && $disk->exists($this->path)
            && $disk->mimeType($this->path) === $this->mime_type;
    }

    public function publicUrl(): ?string
    {
        return $this->hasPreview() ? route('catalogue.image', ['cataloguePath' => $this->path]) : null;
    }

    public function removeFromGallery(): void
    {
        $managed = $this->hasProductPath();
        $placeholder = $this->disk === 'public' && $this->mime_type === 'image/svg+xml'
            && preg_match('~^demo-qa/[a-zA-Z0-9_-]+\.svg$~D', $this->path);
        abort_unless($managed || $placeholder, 403);
        $this->delete();
        if ($managed) {
            $path = $this->path;
            DB::afterCommit(function () use ($path): void {
                if (! self::where('disk', 'public')->where('path', $path)->exists()) {
                    Storage::disk('public')->delete($path);
                }
            });
        }
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
