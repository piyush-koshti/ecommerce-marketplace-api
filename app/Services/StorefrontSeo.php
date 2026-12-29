<?php

namespace App\Services;

class StorefrontSeo
{
    public static function indexable(): bool
    {
        return app()->environment('production') && config('storefront.indexing') === true;
    }

    public static function url(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?: '/';
        $query = parse_url($url, PHP_URL_QUERY);

        return rtrim(config('storefront.public_url'), '/').'/'.ltrim($path, '/').($query ? '?'.$query : '');
    }
}
