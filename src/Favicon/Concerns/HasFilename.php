<?php

namespace Mpietrucha\Laravel\Essentials\Favicon\Concerns;

use Mpietrucha\Laravel\Essentials\Favicon;

/**
 * @internal
 *
 * @phpstan-require-extends Favicon
 */
trait HasFilename
{
    protected ?string $filename = null;

    public static function getMaxSizeFileIndicator(): string
    {
        return 'max';
    }

    public static function buildFilename(?string $domain = null, ?string $faviconProviderName = null, ?int $size = null): string
    {
        $any = '*';

        $domain = match (true) {
            is_string($domain) => md5($domain),
            default => $any,
        };

        $size = match (true) {
            $size === static::getMaxSizeIndicator() => static::getMaxSizeFileIndicator(),
            is_int($size) => sprintf('x%s', $size),
            default => $any,
        };

        return sprintf('%s-%s-%s', $domain, $faviconProviderName ?? $any, $size);
    }

    public function getFilename(): string
    {
        if ($filename = $this->filename) {
            return $filename;
        }

        $faviconProviderName = $this->getFaviconProvider()->getName();

        $size = $this->getSize() ?? static::getMaxSizeIndicator();

        return $this->filename = static::buildFilename($this->getDomain(), $faviconProviderName, $size);
    }

    protected function flushHasFilename(): void
    {
        $this->filename = null;
    }
}
