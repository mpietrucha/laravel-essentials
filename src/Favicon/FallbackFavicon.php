<?php

namespace Mpietrucha\Laravel\Essentials\Favicon;

use DateTimeInterface;
use Illuminate\Support\Facades\Date;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\InteractsWithContent;
use Mpietrucha\Laravel\Essentials\Favicon\Contracts\FaviconInterface;
use Mpietrucha\Support\Concerns\Makeable;
use Mpietrucha\Support\Filesystem;
use Mpietrucha\Support\Filesystem\Path;

class FallbackFavicon implements FaviconInterface
{
    use InteractsWithContent;
    use Makeable;

    protected ?int $maxAge = null;

    protected ?string $content = null;

    public function __construct(protected string $fallbackPath)
    {
    }

    public static function getDefaultFallbackPath(): string
    {
        return Path::build('resources/images/favicon-placeholder.png', Path::directory(__DIR__, 2));
    }

    public function setMaxAge(int $maxAge): static
    {
        $this->maxAge = $maxAge;

        return $this;
    }

    public function getFallbackPath(): string
    {
        return $this->fallbackPath;
    }

    public function getLastModified(): DateTimeInterface
    {
        return $this->getFallbackPath() |> Filesystem::lastModified(...) |> Date::createFromTimestamp(...);
    }

    public function getMaxAge(): int
    {
        return $this->maxAge ?? config()->integer('essentials.favicon.fallback.max_age');
    }

    public function getContent(): string
    {
        if ($content = $this->content) {
            return $content;
        }

        return $this->content = $this->getFallbackPath() |> Filesystem::get(...);
    }
}
