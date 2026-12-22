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
trait HasLastModified
{
    protected ?CarbonInterface $lastModified = null;

    public function getLastModified(): CarbonInterface
    {
        $this->bootstrapHasLastModified();

        /** @var CarbonInterface */
        return $this->lastModified;
    }

    protected function flushHasLastModified(): void
    {
        $this->lastModified = null;
    }

    protected function bootstrapHasLastModified(): void
    {
        if ($this->lastModified instanceof CarbonInterface) {
            return;
        }

        $lastModified = $this->getFreshLastModified();

        if (! $lastModified instanceof CarbonInterface) {
            if (! $this->acquireDomainThrottle()) {
                ThrottledFaviconException::domain($this);
            }

            try {
                $this->store();
            } catch (ThrottledFaviconException $throttledFaviconException) {
                $this->releaseDomainThrottle();

                throw $throttledFaviconException;
            }

            $this->lastModified = $this->getFreshLastModified() ?? Date::now();

            return;
        }

        $this->lastModified = $lastModified;

        if ($this->getMaxAge()) {
            return;
        }

        if (! $this->acquireDomainThrottle()) {
            return;
        }

        defer(function (): void {
            try {
                $this->store();
            } catch (Throwable $throwable) {
                FaviconException::reportIfReportable($throwable);
            }
        });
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
