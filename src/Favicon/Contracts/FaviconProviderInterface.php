<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon\Contracts;

use Mpietrucha\Laravel\Essentials\Favicon\Exceptions\FaviconProviderException;

interface FaviconProviderInterface
{
    public static function getFavicon(string $domain): FaviconInterface;

    public function getName(): string;

    public function getSize(): int;

    /**
     * @return null|resource
     *
     * @throws FaviconProviderException
     */
    public function getStream(string $domain): mixed;
}
