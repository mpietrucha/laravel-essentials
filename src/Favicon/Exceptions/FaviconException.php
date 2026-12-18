<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon\Exceptions;

use Mpietrucha\Support\Exceptions\RuntimeException;
use Throwable;

class FaviconException extends RuntimeException
{
    public static function isReportable(Throwable $throwable): bool
    {
        return ! $throwable instanceof self;
    }

    public static function reportIfReportable(Throwable $throwable): void
    {
        if (! static::isReportable($throwable)) {
            return;
        }

        report($throwable);
    }
}
