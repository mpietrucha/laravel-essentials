<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon\Exceptions;

use Mpietrucha\Laravel\Essentials\Favicon;

class ThrottledFaviconException extends FaviconException
{
    public static function domain(Favicon $favicon): never
    {
        static::throw('Favicon for `%s` is throttled', $favicon->getDomain());
    }

    public static function provider(Favicon $favicon): never
    {
        static::throw('Favicon provider `%s` is throttled', $favicon->getFaviconProvider()->getName());
    }
}
