<?php

namespace Mpietrucha\Laravel\Essentials;

use Mpietrucha\Laravel\Essentials\Favicon\Concerns\HasDomain;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\HasFallback;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\HasFaviconProvider;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\HasFilesystem;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\InteractsWithContent;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\InteractsWithThrottle;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\InteractsWithTime;
use Mpietrucha\Laravel\Essentials\Favicon\Contracts\FaviconInterface;
use Mpietrucha\Laravel\Essentials\Favicon\Exceptions\FaviconProviderException;
use Mpietrucha\Laravel\Essentials\Favicon\Exceptions\ThrottledFaviconException;
use Mpietrucha\Support\Concerns\Makeable;
use Mpietrucha\Support\Filesystem\Path;
use Mpietrucha\Support\Str;

class Favicon implements FaviconInterface
{
    use HasDomain;
    use HasFallback;
    use HasFaviconProvider;
    use HasFilesystem;
    use InteractsWithContent;
    use InteractsWithThrottle;
    use InteractsWithTime;
    use Makeable;

    protected ?string $filename = null;

    protected ?string $relativePath = null;

    protected ?string $content = null;

    public static function for(string $domain): static
    {
        $favicon = static::make();

        return $favicon->setDomain($domain);
    }

    public function flush(): static
    {
        $this->content = null;
        $this->filename = null;
        $this->relativePath = null;
        $this->lastModified = null;

        return $this;
    }

    public function getFilename(): string
    {
        if ($filename = $this->filename) {
            return $filename;
        }

        $faviconProviderName = $this->getFaviconProvider()->getName();

        $domain = $this->getDomain();

        return $this->filename = Qualifier::hash($faviconProviderName, $domain);
    }

    public function getRelativePath(): string
    {
        if ($relativePath = $this->relativePath) {
            return $relativePath;
        }

        return $this->relativePath = $this->getFilename() |> Path::shard(...);
    }

    public function getContent(): string
    {
        if ($content = $this->content) {
            return $content;
        }

        $this->getLastModified();

        $content = $this->getRelativePath() |> $this->getFilesystem()->get(...);

        if ($content === static::getMissingContent()) {
            $content = null;
        }

        return $this->content = $content ?? $this->getFallback()->getContent();
    }

    protected function store(): void
    {
        if ($this->isFaviconProviderThrottled()) {
            ThrottledFaviconException::provider($this);
        }

        try {
            $faviconStream = $this->getDomain() |> $this->getFaviconProvider()->getStream(...);
        } catch (FaviconProviderException $faviconProviderException) {
            $this->throttleFaviconProvider();

            throw $faviconProviderException;
        }

        $relativePath = $this->getRelativePath();

        $temporaryPath = Qualifier::build(Str::random(), $relativePath);

        $filesystem = $this->getFilesystem();

        $filesystem->put($temporaryPath, $faviconStream ?? static::getMissingContent());

        $filesystem->move($temporaryPath, $relativePath);
    }
}
