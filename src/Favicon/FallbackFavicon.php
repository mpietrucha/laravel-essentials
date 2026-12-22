<?php

namespace Mpietrucha\Laravel\Essentials\Favicon;

use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;
use Mpietrucha\Laravel\Essentials\Favicon\Fallback\Concerns\HasCache;
use Mpietrucha\Laravel\Essentials\Favicon\Fallback\Concerns\HasDefaultAbsolutePath;
use Mpietrucha\Laravel\Essentials\Favicon\Fallback\Concerns\HasMaxAge;
use Mpietrucha\Laravel\Essentials\Favicon\Fallback\Concerns\HasMaxSize;
use Mpietrucha\Support\Filesystem;

/**
 * @phpstan-type InstanceCollection Collection<string, static>
 * @phpstan-type ContentCollection Collection<int, string>
 */
class FallbackFavicon extends AbstractFavicon
{
    use HasCache;
    use HasDefaultAbsolutePath;
    use HasMaxAge;
    use HasMaxSize;

    /**
     * @var null|ContentCollection
     */
    protected ?Collection $contents = null;

    protected ?DateTimeInterface $lastModified = null;

    /**
     * @var null|InstanceCollection
     */
    protected static ?Collection $instances = null;

    public function __construct(protected ?string $absolutePath = null)
    {
    }

    public static function getInstance(?string $absolutePath = null): static
    {
        $instanceKey = (string) $absolutePath;

        return static::getInstances()->getOrPut($instanceKey, static fn (): self => static::make($absolutePath));
    }

    public function flush(): static
    {
        parent::flush();

        $this->flushHasCache();

        return $this;
    }

    public function setAbsolutePath(string $absolutePath): static
    {
        return static::getInstance($absolutePath);
    }

    public function getAbsolutePath(): string
    {
        return $this->absolutePath ?? static::getDefaultAbsolutePath();
    }

    public function getLastModified(): DateTimeInterface
    {
        if ($this->lastModified instanceof DateTimeInterface) {
            return $this->lastModified;
        }

        $absolutePath = $this->getAbsolutePath();

        return $this->lastModified = Filesystem::lastModified($absolutePath) |> Date::createFromTimestamp(...);
    }

    public function getSize(): ?int
    {
        return parent::getSize() ?? $this->getMaxSize();
    }

    public function getContent(): string
    {
        if (! $this->shouldResize()) {
            return $this->getOriginalContent();
        }

        /** @var int $size */
        $size = $this->getSize();

        return $this->getContents()->getOrPut($size, function (): string {
            $cacheAbsolutePath = $this->getCacheAbsolutePath();

            if (Filesystem::exists($cacheAbsolutePath)) {
                return Filesystem::get($cacheAbsolutePath);
            }

            Filesystem::replace($cacheAbsolutePath, $content = $this->getOriginalContent() |> $this->resize(...));

            return $content;
        });
    }

    protected function getOriginalContent(): string
    {
        return $this->getContents()->getOrPut(self::getMaxSizeIndicator(), function (): string {
            return $this->getAbsolutePath() |> Filesystem::get(...);
        });
    }

    /**
     * @return ContentCollection
     */
    protected function getContents(): Collection
    {
        if ($this->contents instanceof Collection) {
            return $this->contents;
        }

        return $this->contents = Collection::make();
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
