<?php

namespace Mpietrucha\Laravel\Essentials\Favicon\Concerns;

use Mpietrucha\Laravel\Essentials\Favicon;

/**
 * @internal
 *
 * @phpstan-require-extends Favicon
 */
trait InteractsWithThrottle
{
    protected function isDomainThrottled(): bool
    {
        $throttle = $this->getThrottle();

        if ($throttle === null) {
            return false;
        }

        return cache()->add($this->getDomainCacheKey(), true, $throttle) === false;
    }

    protected function isFaviconProviderThrottled(): bool
    {
        return $this->getFaviconProviderCacheKey() |> cache()->has(...);
    }

    protected function throttleFaviconProvider(): void
    {
        $throttle = $this->getThrottle();

        if ($throttle === null) {
            return;
        }

        cache()->put($this->getFaviconProviderCacheKey(), true, $throttle);
    }

    protected function getThrottle(): ?int
    {
        $throttle = config('essentials.favicon.throttle');

        if (! is_int($throttle)) {
            return null;
        }

        return $throttle > 0 ? $throttle : null;
    }

    protected function getDomainCacheKey(): string
    {
        $filename = $this->getFilename();

        return sprintf('essentials:favicon:domain:%s', $filename);
    }

    protected function getFaviconProviderCacheKey(): string
    {
        $faviconProviderName = $this->getFaviconProvider()->getName();

        return sprintf('essentials:favicon:provider:%s', $faviconProviderName);
    }
}
