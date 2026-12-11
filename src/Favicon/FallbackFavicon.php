<?php

namespace Mpietrucha\Laravel\Essentials\Favicon;

use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\InteractsWithContent;
use Mpietrucha\Laravel\Essentials\Favicon\Contracts\FaviconInterface;
use Mpietrucha\Support\Concerns\Makeable;
use Mpietrucha\Support\Filesystem;
use Mpietrucha\Support\Filesystem\Path;

/**
 * @phpstan-type FallbackFaviconCollection Collection<string, static>
 */
class FallbackFavicon implements FaviconInterface
{
    use InteractsWithContent;
    use Makeable;

    protected ?int $maxAge = null;

    protected ?DateTimeInterface $lastModified = null;

    protected ?string $content = null;

    /**
     * @var null|FallbackFaviconCollection
     */
    protected static ?Collection $fallbacks = null;

    public function __construct(protected string $fallbackPath)
    {
    }

    public static function get(string $fallbackPath): static
    {
        $fallbacks = static::getFallbacks();

        $fallback = $fallbacks->get($fallbackPath);

        if ($fallback) {
            return $fallback;
        }

        $fallbacks->put($fallbackPath, $fallback = static::make($fallbackPath));

        return $fallback;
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
        if ($this->lastModified instanceof DateTimeInterface) {
            return $this->lastModified;
        }

        $lastModified = $this->getFallbackPath() |> Filesystem::lastModified(...);

        return $this->lastModified = Date::createFromTimestamp($lastModified);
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

    /**
     * @return FallbackFaviconCollection
     */
    protected static function getFallbacks(): Collection
    {
        if (static::$fallbacks instanceof Collection) {
            return static::$fallbacks;
        }

        return static::$fallbacks = Collection::make();
    }
}
