<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon\Exceptions;

use Mpietrucha\Support\Exceptions\RuntimeException;
use Throwable;

class FaviconException extends RuntimeException
{
    public static function isReporatable(Throwable $throwable): bool
    {
        return ! $throwable instanceof self;
    }

    public static function reportIfReportable(Throwable $throwable): void
    {
        if (static::isReporatable($throwable)) {
            return;
        }

        report($throwable);
    }
}
