<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon\Exceptions;

use Mpietrucha\Laravel\Essentials\Favicon;

class ThrottledFaviconException extends FaviconException
{
    public static function domain(Favicon $favicon): never
    {
        $domain = $favicon->getDomain();

        static::throw('Favicon for `%s` is throttled', $domain);
    }

    public static function provider(Favicon $favicon): never
    {
        $faviconProviderName = $favicon->getFaviconProvider()->getName();

        static::throw('Favicon provider `%s` is throttled', $faviconProviderName);
    }
}
