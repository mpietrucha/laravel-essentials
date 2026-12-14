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

    protected function isProviderThrottled(): bool
    {
        return $this->getProviderCacheKey() |> cache()->has(...);
    }

    protected function throttleProvider(): void
    {
        $throttle = $this->getThrottle();

        if ($throttle === null) {
            return;
        }

        cache()->put($this->getProviderCacheKey(), true, $throttle);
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
        return sprintf('essentials:favicon:domain:%s', $this->getFilename());
    }

    protected function getProviderCacheKey(): string
    {
        return sprintf('essentials:favicon:provider:%s', $this->getFaviconProviderName());
    }
}
