<?php

declare(strict_types=1);

namespace Mpietrucha\PHPStan;

/**
 * @internal
 */
abstract class ClearResultCache
{
    public static function due(): bool
    {
        return Bootstrap::getInputArgument() === 'clear-result-cache';
    }
}
