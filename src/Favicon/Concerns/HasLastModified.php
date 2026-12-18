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

            $this->store();

            $this->lastModified = $this->getFreshLastModified() ?? Date::now();

            return;
        }

        $this->lastModified = $lastModified;

        if ($this->getMaxAge() || ! $this->acquireDomainThrottle()) {
            return;
        }

        defer(fn () => rescue($this->store(...), static function (Throwable $throwable): void {
            FaviconException::reportIfReportable($throwable);
        }, false));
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
