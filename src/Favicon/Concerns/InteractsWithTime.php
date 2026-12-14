<?php

namespace Mpietrucha\Laravel\Essentials\Favicon\Concerns;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;
use League\Flysystem\UnableToRetrieveMetadata;
use Mpietrucha\Laravel\Essentials\Favicon;
use Mpietrucha\Laravel\Essentials\Favicon\Exceptions\FaviconException;
use Mpietrucha\Laravel\Essentials\Favicon\Exceptions\ThrottledFaviconException;
use Throwable;

/**
 * @internal
 *
 * @phpstan-require-extends Favicon
 */
trait InteractsWithTime
{
    protected ?int $ttl = null;

    protected ?CarbonInterface $lastModified = null;

    public function setTtl(int $ttl): static
    {
        $this->ttl = $ttl;

        return $this;
    }

    public function getTtl(): int
    {
        return $this->ttl ?? config()->integer('essentials.favicon.ttl');
    }

    public function getLastModified(): CarbonInterface
    {
        if ($this->lastModified instanceof CarbonInterface) {
            return $this->lastModified;
        }

        $lastModified = $this->getFreshLastModified();

        if (! $lastModified instanceof CarbonInterface) {
            if ($this->isDomainThrottled()) {
                ThrottledFaviconException::domain($this);
            }

            $this->store();

            return $this->lastModified = $this->getFreshLastModified() ?? Date::now();
        }

        $this->lastModified = $lastModified;

        if ($this->getMaxAge() || $this->isDomainThrottled()) {
            return $lastModified;
        }

        return tap($lastModified, fn () => defer(function (): void {
            try {
                $this->store();
            } catch (Throwable $throwable) {
                FaviconException::reportIfReportable($throwable);
            }
        }));
    }

    public function getMaxAge(): int
    {
        $lastModified = $this->getLastModified()->diffInSeconds() |> intval(...);

        $ttl = $this->getTtl();

        return max(0, $ttl - $lastModified);
    }

    protected function getFreshLastModified(): ?CarbonInterface
    {
        try {
            $lastModified = $this->getRelativePath() |> $this->getFilesystem()->lastModified(...);
        } catch (UnableToRetrieveMetadata) {
            return null;
        }

        return Date::createFromTimestamp($lastModified);
    }
}
