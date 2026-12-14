<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon\Exceptions;

use Mpietrucha\Laravel\Essentials\Favicon\Contracts\FaviconProviderInterface;
use Throwable;

class FaviconProviderException extends FaviconException
{
    public static function unavailable(FaviconProviderInterface $faviconProvider, ?Throwable $previous = null): never
    {
        if ($previous instanceof Throwable) {
            static::usePrevious($previous);
        }

        $faviconProviderName = $faviconProvider->getName();

        static::throw('Favicon provider `%s` is unavailable', $faviconProviderName);
    }
}
