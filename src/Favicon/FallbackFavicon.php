<?php

namespace Mpietrucha\Laravel\Essentials\Favicon;

use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Mpietrucha\Support\Filesystem;
use Mpietrucha\Support\Filesystem\Path;

/**
 * @phpstan-type InstanceCollection Collection<string, static>
 * @phpstan-type ResizedContentCollection Collection<string, string>
 */
class FallbackFavicon extends AbstractFavicon
{
    protected ?int $maxAge = null;

    protected ?DateTimeInterface $lastModified = null;

    protected ?string $content = null;

    /**
     * @var null|ResizedContentCollection
     */
    protected ?Collection $resizedContents = null;

    protected static ?int $defaultMaxAge = null;

    protected static ?string $defaultAbsolutePath = null;

    protected static string $embeddedRelativePath = 'resources/images/favicon-placeholder.png';

    /**
     * @var null|InstanceCollection
     */
    protected static ?Collection $instances = null;

    public function __construct(protected ?string $absolutePath = null)
    {
    }

    public static function setDefaultMaxAge(int $defaultMaxAge): void
    {
        static::$defaultMaxAge = $defaultMaxAge;
    }

    public static function setDefaultAbsolutePath(string $defaultAbsolutePath): void
    {
        static::$defaultAbsolutePath = $defaultAbsolutePath;
    }

    public static function getDefaultMaxAge(): int
    {
        if (static::$defaultMaxAge |> is_int(...)) {
            /** @var int */
            return static::$defaultMaxAge;
        }

        $defaultMaxAge = config('essentials.favicon.fallback.max_age');

        if (! is_int($defaultMaxAge)) {
            $defaultMaxAge = 0;
        }

        return static::$defaultMaxAge = $defaultMaxAge;
    }

    public static function getDefaultAbsolutePath(): string
    {
        if ($defaultAbsolutePath = static::$defaultAbsolutePath) {
            return $defaultAbsolutePath;
        }

        $defaultAbsolutePath = config('essentials.favicon.fallback.path');

        if (! is_string($defaultAbsolutePath)) {
            $defaultAbsolutePath = null;
        }

        return static::$defaultAbsolutePath = $defaultAbsolutePath ?? static::getEmbeddedAbsolutePath();
    }

    public static function getEmbeddedRelativePath(): string
    {
        return static::$embeddedRelativePath;
    }

    public static function getEmbeddedAbsolutePath(): string
    {
        $embeddedRelativePath = static::getEmbeddedRelativePath();

        $packageDirectory = Path::directory(__DIR__, 2);

        return Path::build($embeddedRelativePath, $packageDirectory);
    }

    public static function getInstance(?string $absolutePath = null): static
    {
        $instanceKey = (string) $absolutePath;

        return static::getInstances()->getOrPut($instanceKey, static fn (): self => static::make($absolutePath));
    }

    public function setMaxAge(int $maxAge): static
    {
        $this->maxAge = $maxAge;

        return $this;
    }

    public function getAbsolutePath(): string
    {
        return $this->absolutePath ?? static::getDefaultAbsolutePath();
    }

    public function getMaxAge(): int
    {
        $maxAge = $this->maxAge ?? static::getDefaultMaxAge();

        return max(0, $maxAge);
    }

    public function getLastModified(): DateTimeInterface
    {
        if ($this->lastModified instanceof DateTimeInterface) {
            return $this->lastModified;
        }

        $absolutePath = $this->getAbsolutePath();

        return $this->lastModified = Filesystem::lastModified($absolutePath) |> Date::createFromTimestamp(...);
    }

    public function getContent(): string
    {
        $content = $this->getOriginalContent();

        if (! $this->shouldResize()) {
            return $content;
        }

        $contentKey = (string) $this->getSize();

        return $this->getResizedContents()->getOrPut($contentKey, fn (): string => $this->resize($content));
    }

    protected function getOriginalContent(): string
    {
        if ($content = $this->content) {
            return $content;
        }

        return $this->content = $this->getAbsolutePath() |> Filesystem::get(...);
    }

    /**
     * @return ResizedContentCollection
     */
    protected function getResizedContents(): Collection
    {
        if ($this->resizedContents instanceof Collection) {
            return $this->resizedContents;
        }

        return $this->resizedContents = Collection::make();
    }

    /**
     * @return InstanceCollection
     */
    protected static function getInstances(): Collection
    {
        if (static::$instances instanceof Collection) {
            return static::$instances;
        }

        return static::$instances = Collection::make();
    }
}
