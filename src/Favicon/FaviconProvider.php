<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon;

use Mpietrucha\Laravel\Essentials\Favicon;
use Mpietrucha\Laravel\Essentials\Favicon\Contracts\FaviconProviderInterface;
use Mpietrucha\Support\Concerns\Makeable;

abstract class FaviconProvider implements FaviconProviderInterface
{
    use Makeable;

    public static function getFavicon(string $domain): Favicon
    {
        $faviconProvider = static::make();

        return Favicon::for($domain)->setFaviconProvider($faviconProvider);
    }
}
