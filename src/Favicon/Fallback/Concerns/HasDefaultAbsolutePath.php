<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon\Fallback\Concerns;

use Mpietrucha\Support\Filesystem\Path;

/**
 * @internal
 */
trait HasDefaultAbsolutePath
{
    protected static ?string $defaultAbsolutePath = null;

    protected static string $embeddedRelativePath = 'resources/images/favicon-placeholder.png';

    public static function setDefaultAbsolutePath(string $defaultAbsolutePath): void
    {
        static::$defaultAbsolutePath = $defaultAbsolutePath;
    }

    public static function getEmbeddedRelativePath(): string
    {
        return static::$embeddedRelativePath;
    }

    public static function getEmbeddedAbsolutePath(): string
    {
        $embeddedRelativePath = static::getEmbeddedRelativePath();

        $packageDirectory = Path::directory(__DIR__, 4);

        return Path::build($embeddedRelativePath, $packageDirectory);
    }

    public static function getDefaultAbsolutePath(): string
    {
        if ($defaultAbsolutePath = static::$defaultAbsolutePath) {
            return $defaultAbsolutePath;
        }

        $defaultAbsolutePath = config('essentials.favicon.fallback.path');

        if (! is_string($defaultAbsolutePath)) {
            $defaultAbsolutePath = null;
        }

        return static::$defaultAbsolutePath = $defaultAbsolutePath ?? static::getEmbeddedAbsolutePath();
    }
}
