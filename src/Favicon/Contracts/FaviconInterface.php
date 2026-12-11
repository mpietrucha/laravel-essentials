<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon\Contracts;

use DateTimeInterface;

interface FaviconInterface
{
    public function getLastModified(): DateTimeInterface;

    public function getMaxAge(): int;

    public function getContent(): string;

    public function getContentType(): string;

    public function getContentLength(): string;
}
