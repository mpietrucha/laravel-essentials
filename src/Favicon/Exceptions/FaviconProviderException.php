<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon\Exceptions;

use Mpietrucha\Support\Exceptions\RuntimeException;
use Throwable;

class FaviconProviderException extends RuntimeException
{
    public static function unavailable(string $faviconProvider, ?Throwable $previous = null): never
    {
        if ($previous instanceof Throwable) {
            static::usePrevious($previous);
        }

        static::throw('Favicon provider `%s` is unavailable', $faviconProvider);
    }

    public static function throttled(string $domain): never
    {
        static::throw('Favicon for `%s` is throttled', $domain);
    }

    public static function reportWhenUnexpected(Throwable $throwable): void
    {
        report_unless($throwable instanceof self, $throwable);
    }
}
