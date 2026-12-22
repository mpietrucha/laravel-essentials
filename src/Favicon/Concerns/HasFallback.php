<?php

namespace Mpietrucha\Laravel\Essentials\Favicon\Concerns;

use Mpietrucha\Laravel\Essentials\Favicon;
use Mpietrucha\Laravel\Essentials\Favicon\FallbackFavicon;

/**
 * @internal
 *
 * @phpstan-require-extends Favicon
 */
trait HasFallback
{
    protected ?string $fallbackAbsolutePath = null;

    public static function setDefaultFallbackAbsolutePath(string $defaultFallbackAbsolutePath): void
    {
        FallbackFavicon::setDefaultAbsolutePath($defaultFallbackAbsolutePath);
    }

    public static function getDefaultFallbackAbsolutePath(): string
    {
        return FallbackFavicon::getDefaultAbsolutePath();
    }

    public function setFallbackAbsolutePath(string $fallbackAbsolutePath): static
    {
        $this->fallbackAbsolutePath = $fallbackAbsolutePath;

        return $this;
    }

    public function getFallbackAbsolutePath(): string
    {
        return $this->fallbackAbsolutePath ?? static::getDefaultFallbackAbsolutePath();
    }

    public function getFallback(): FallbackFavicon
    {
        $fallback = $this->getFallbackAbsolutePath() |> FallbackFavicon::getInstance(...);

        $this->getFaviconProvider()->getSize() |> $fallback->setMaxSize(...);

        $fallback->setSize((int) $this->getSize());

        return $this->getAllowedSizes() |> $fallback->setAllowedSizes(...);
    }
}
