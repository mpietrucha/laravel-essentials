<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon\Contracts;

interface FaviconProviderInterface
{
    public static function getFavicon(string $domain): FaviconInterface;

    /**
     * @return null|resource
     */
    public function getStream(string $domain): mixed;
}
