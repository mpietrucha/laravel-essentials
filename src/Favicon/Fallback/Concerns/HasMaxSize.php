<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon\Fallback\Concerns;

use Mpietrucha\Laravel\Essentials\Favicon\Concerns\HasSize;
use Mpietrucha\Laravel\Essentials\Favicon\FallbackFavicon;

/**
 * @internal
 *
 * @phpstan-import-type AllowedSize from HasSize
 *
 * @phpstan-require-extends FallbackFavicon
 */
trait HasMaxSize
{
    protected ?int $maxSize = null;

    protected static ?int $defaultMaxSize = null;

    public static function setDefaultMaxSize(int $defaultMaxSize): void
    {
        static::$defaultMaxSize = $defaultMaxSize;
    }

    public static function getDefaultMaxSize(): ?int
    {
        return static::$defaultMaxSize;
    }

    public function setMaxSize(int $maxSize): static
    {
        $this->maxSize = $maxSize;

        return $this->flush();
    }

    /**
     * @return null|AllowedSize
     */
    public function getMaxSize(): ?int
    {
        $maxSize = $this->maxSize ?? static::getDefaultMaxSize();

        return $maxSize <= static::getMaxSizeIndicator() ? null : $maxSize;
    }
}
