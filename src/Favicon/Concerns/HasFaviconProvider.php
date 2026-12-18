<?php

namespace Mpietrucha\Laravel\Essentials\Favicon\Concerns;

use Mpietrucha\Laravel\Essentials\Favicon\Contracts\FaviconProviderInterface;
use Mpietrucha\Support\Exceptions\InvalidArgumentException;

/**
 * @internal
 */
trait HasFaviconProvider
{
    use Flushable;

    protected ?FaviconProviderInterface $faviconProvider = null;

    protected static ?FaviconProviderInterface $defaultFaviconProvider = null;

    public static function setDefaultFaviconProvider(FaviconProviderInterface $defaultFaviconProvider): void
    {
        static::$defaultFaviconProvider = $defaultFaviconProvider;
    }

    public static function getDefaultFaviconProvider(): FaviconProviderInterface
    {
        if (static::$defaultFaviconProvider instanceof FaviconProviderInterface) {
            return static::$defaultFaviconProvider;
        }

        $defaultFaviconProvider = config()->string('essentials.favicon.provider') |> resolve(...);

        if (! $defaultFaviconProvider instanceof FaviconProviderInterface) {
            InvalidArgumentException::throw('Provider must implement `%s`', FaviconProviderInterface::class);
        }

        return static::$defaultFaviconProvider = $defaultFaviconProvider;
    }

    public function setFaviconProvider(FaviconProviderInterface $faviconProvider): static
    {
        $this->faviconProvider = $faviconProvider;

        return $this->flush();
    }

    public function getFaviconProvider(): FaviconProviderInterface
    {
        return $this->faviconProvider ?? static::getDefaultFaviconProvider();
    }
}
