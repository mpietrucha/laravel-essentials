<?php

namespace Mpietrucha\Laravel\Essentials\Favicon\Concerns;

use Mpietrucha\Laravel\Essentials\Favicon\Contracts\FaviconInterface;
use Mpietrucha\Laravel\Essentials\Favicon\FallbackFavicon;

/**
 * @internal
 */
trait HasFallback
{
    protected ?string $fallbackPath = null;

    public function setFallbackPath(string $fallbackPath): static
    {
        $this->fallbackPath = $fallbackPath;

        return $this;
    }

    public function getFallbackPath(): string
    {
        if ($fallbackPath = $this->fallbackPath) {
            return $fallbackPath;
        }

        /** @var null|string $fallbackPath */
        $fallbackPath = config('essentials.favicon.fallback.path');

        return $this->fallbackPath = $fallbackPath ?? FallbackFavicon::getDefaultFallbackPath();
    }

    public function getFallback(): FaviconInterface
    {
        return $this->getFallbackPath() |> FallbackFavicon::get(...);
    }
}
