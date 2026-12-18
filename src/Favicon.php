<?php

namespace Mpietrucha\Laravel\Essentials;

use Mpietrucha\Laravel\Essentials\Favicon\AbstractFavicon;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\HasDomain;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\HasFallback;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\HasFaviconProvider;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\HasFilename;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\HasFilesystem;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\HasLastModified;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\HasThrottle;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\HasTtl;
use Mpietrucha\Laravel\Essentials\Favicon\Exceptions\FaviconProviderException;
use Mpietrucha\Laravel\Essentials\Favicon\Exceptions\ThrottledFaviconException;
use Mpietrucha\Support\Filesystem\Path;
use Mpietrucha\Support\Str;

class Favicon extends AbstractFavicon
{
    use HasDomain;
    use HasFallback;
    use HasFaviconProvider;
    use HasFilename;
    use HasFilesystem;
    use HasLastModified;
    use HasThrottle;
    use HasTtl;

    protected ?string $relativePath = null;

    protected ?string $content = null;

    public static function for(string $domain, ?int $size = null): static
    {
        $favicon = static::make();

        if (is_int($size)) {
            $favicon->setSize($size);
        }

        return $favicon->setDomain($domain);
    }

    public function flush(): static
    {
        parent::flush();

        $this->content = null;
        $this->relativePath = null;

        $this->flushHasFilename();
        $this->flushHasDomain();
        $this->flushHasLastModified();

        return $this;
    }

    public function getSize(): ?int
    {
        $size = parent::getSize();

        return $size && $size >= $this->getFaviconProvider()->getSize() ? null : $size;
    }

    public function getRelativePath(): string
    {
        if ($relativePath = $this->relativePath) {
            return $relativePath;
        }

        return $this->relativePath = $this->getFilename() |> Path::shard(...);
    }

    public function getMaxAge(): int
    {
        $lastModified = $this->getLastModified()->diffInSeconds() |> intval(...);

        $ttl = $this->getTtl();

        return max(0, $ttl - $lastModified);
    }

    public function getContent(): string
    {
        if ($content = $this->content) {
            return $content;
        }

        $content = $this->getFreshContent();

        return $this->content = match (true) {
            $content === static::getFallbackContent() => $this->getFallback()->getContent(),
            default => $content,
        };
    }

    protected function getFreshContent(): string
    {
        $this->bootstrapHasLastModified();

        $content = $this->getRelativePath() |> $this->getFilesystem()->get(...);

        return (string) $content;
    }

    protected function shouldResizeContent(string $content): bool
    {
        if ($content === static::getFallbackContent()) {
            return false;
        }

        return parent::shouldResizeContent($content);
    }

    protected function store(): void
    {
        if ($this->shouldResize()) {
            $favicon = $this->clone()->withMaxSize();

            $favicon->getFreshContent() |> $this->resize(...) |> $this->write(...);

            return;
        }

        if ($this->isFaviconProviderThrottled()) {
            ThrottledFaviconException::provider($this);
        }

        try {
            $faviconStream = $this->getDomain() |> $this->getFaviconProvider()->getStream(...);
        } catch (FaviconProviderException $faviconProviderException) {
            $this->throttleFaviconProvider();

            throw $faviconProviderException;
        }

        if ($faviconStream === null) {
            static::getFallbackContent() |> $this->write(...);

            return;
        }

        $this->write($faviconStream);
    }

    /**
     * @param  string|resource  $content
     */
    protected function write(mixed $content): void
    {
        $filesystem = $this->getFilesystem();

        $relativePath = $this->getRelativePath();

        $temporaryPath = Qualifier::hash(Str::random(), $relativePath);

        $filesystem->put($temporaryPath, $content);

        $filesystem->move($temporaryPath, $relativePath);
    }
}
