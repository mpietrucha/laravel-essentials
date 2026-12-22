<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon\Fallback\Concerns;

use Mpietrucha\Laravel\Essentials\Favicon;
use Mpietrucha\Laravel\Essentials\Favicon\FallbackFavicon;
use Mpietrucha\Support\Filesystem\Path;
use Mpietrucha\Support\Filesystem\Temporary;
use Mpietrucha\Support\Filesystem\Touch;

/**
 * @internal
 *
 * @phpstan-require-extends FallbackFavicon
 */
trait HasCache
{
    protected ?string $cacheDirectory = null;

    protected ?string $cacheFilename = null;

    protected ?string $cacheAbsolutePath = null;

    protected static ?string $defaultCacheDirectory = null;

    public static function setDefaultCacheDirectory(string $defaultCacheDirectory): void
    {
        static::$defaultCacheDirectory = $defaultCacheDirectory;
    }

    public static function getDefaultCacheDirectory(): string
    {
        if (static::$defaultCacheDirectory) {
            return static::$defaultCacheDirectory;
        }

        return static::$defaultCacheDirectory = Temporary::directory('favicon.fallbacks');
    }

    public function setCacheDirectory(string $cacheDirectory): static
    {
        $this->cacheDirectory = $cacheDirectory;

        return $this->flush();
    }

    public function getCacheDirectory(): string
    {
        $cacheDirectory = $this->cacheDirectory ?? static::getDefaultCacheDirectory();

        return Touch::directory($cacheDirectory);
    }

    public function getCacheFilename(): string
    {
        if ($cacheFilename = $this->cacheFilename) {
            return $cacheFilename;
        }

        $indicator = $this->getAbsolutePath() . $this->getLastModified()->getTimestamp();

        $size = $this->getSize();

        return $this->cacheFilename = Favicon::buildFilename($indicator, 'fallback', $size);
    }

    public function getCacheAbsolutePath(): string
    {
        if ($cacheAbsolutePath = $this->cacheAbsolutePath) {
            return $cacheAbsolutePath;
        }

        $cacheFilename = $this->getCacheFilename();

        $cacheDirectory = $this->getCacheDirectory();

        return $this->cacheAbsolutePath = Path::build($cacheFilename, $cacheDirectory);
    }

    protected function flushHasCache(): void
    {
        $this->cacheFilename = null;
        $this->cacheAbsolutePath = null;
    }
}
