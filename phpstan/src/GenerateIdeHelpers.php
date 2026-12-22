<?php

declare(strict_types=1);

namespace Mpietrucha\PHPStan;

use Mpietrucha\Support\Filesystem;

use function Orchestra\Testbench\uses_default_skeleton;

/**
 * @internal
 */
abstract class GenerateIdeHelpers
{
    public static function due(): bool
    {
        if (function_exists('Orchestra\Testbench\uses_default_skeleton') && uses_default_skeleton()) {
            return false;
        }

        $snapshot = app_path() |> Filesystem::snapshot(...);

        if ($snapshot === null) {
            return false;
        }

        return Cache::isDirty($snapshot);
    }
}
