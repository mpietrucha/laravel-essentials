<?php

namespace Mpietrucha\Laravel\Essentials\Favicon\Concerns;

use Mpietrucha\Laravel\Essentials\Favicon;

/**
 * @internal
 *
 * @phpstan-require-extends Favicon
 */
trait HasThrottle
{
    protected ?int $throttle = null;

    protected static ?int $defaultThrottle = null;

    public static function setDefaultThrottle(int $defaultThrottle): void
    {
        static::$defaultThrottle = $defaultThrottle;
    }

    public static function getDefaultThrottle(): int
    {
        if (static::$defaultThrottle |> is_int(...)) {
            /** @var int */
            return static::$defaultThrottle;
        }

        $defaultThrottle = config('essentials.favicon.throttle');

        if (! is_int($defaultThrottle)) {
            $defaultThrottle = 0;
        }

        return static::$defaultThrottle = $defaultThrottle;
    }

    public function setThrottle(int $throttle): static
    {
        $this->throttle = $throttle;

        return $this;
    }

    public function getThrottle(): int
    {
        $throttle = $this->throttle ?? static::getDefaultThrottle();

        return max(0, $throttle);
    }

    protected function acquireDomainThrottle(): bool
    {
        $throttle = $this->getThrottle();

        if ($throttle === 0) {
            return true;
        }

        return cache()->add($this->getDomainCacheKey(), true, $throttle);
    }

    protected function releaseDomainThrottle(): void
    {
        $this->getDomainCacheKey() |> cache()->forget(...);
    }

    protected function throttleFaviconProvider(): void
    {
        $throttle = $this->getThrottle();

        if ($throttle === 0) {
            return;
        }

        cache()->put($this->getFaviconProviderCacheKey(), true, $throttle);
    }

    protected function isFaviconProviderThrottled(): bool
    {
        return $this->getFaviconProviderCacheKey() |> cache()->has(...);
    }

    protected function getDomainCacheKey(): string
    {
        return sprintf('essentials:favicon:domain:%s', $this->getFilename());
    }

    protected function getFaviconProviderCacheKey(): string
    {
        return sprintf('essentials:favicon:provider:%s', $this->getFaviconProvider()->getName());
    }
}
