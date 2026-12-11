<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon\Exceptions;

use Mpietrucha\Support\Exceptions\RuntimeException;
use Throwable;

class FaviconProviderException extends RuntimeException
{
    public static function unavailable(string $faviconProvider, Throwable $previous): never
    {
        static::usePrevious($previous);

        static::throw('Favicon provider `%s` is unavailable', $faviconProvider);
    }
}
