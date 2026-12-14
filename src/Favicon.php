<?php

namespace Mpietrucha\Laravel\Essentials;

use Mpietrucha\Laravel\Essentials\Favicon\Concerns\HasFallback;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\HasFaviconProvider;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\HasFilesystem;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\InteractsWithContent;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\InteractsWithThrottle;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\InteractsWithTime;
use Mpietrucha\Laravel\Essentials\Favicon\Contracts\FaviconInterface;
use Mpietrucha\Laravel\Essentials\Favicon\Exceptions\FaviconProviderException;
use Mpietrucha\Support\Concerns\Makeable;
use Mpietrucha\Support\Filesystem\Path;
use Mpietrucha\Support\Str;

class Favicon implements FaviconInterface
{
    use HasFallback;
    use HasFaviconProvider;
    use HasFilesystem;
    use InteractsWithContent;
    use InteractsWithThrottle;
    use InteractsWithTime;
    use Makeable;

    protected string $domain;

    protected ?string $filename = null;

    protected ?string $relativePath = null;

    protected ?string $content = null;

    public function __construct(string $domain)
    {
        $this->domain = static::normalizeDomain($domain);
    }

    public static function for(string $domain): static
    {
        return static::make($domain);
    }

    public function getDomain(): string
    {
        return $this->domain;
    }

    public function getFilename(): string
    {
        if ($filename = $this->filename) {
            return $filename;
        }

        $faviconProviderName = $this->getFaviconProviderName();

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
        if ($this->isProviderThrottled()) {
            $this->getFaviconProviderName() |> FaviconProviderException::unavailable(...);
        }

        try {
            $faviconStream = $this->getDomain() |> $this->getFaviconProvider()->getStream(...);
        } catch (FaviconProviderException $faviconProviderException) {
            $this->throttleProvider();

            throw $faviconProviderException;
        }

        $relativePath = $this->getRelativePath();

        $temporaryPath = Qualifier::build(Str::random(), $relativePath);

        $filesystem = $this->getFilesystem();

        $filesystem->put($temporaryPath, $faviconStream ?? static::getMissingContent());

        $filesystem->move($temporaryPath, $relativePath);
    }

    protected static function getMissingContent(): string
    {
        return Str::none();
    }

    protected static function normalizeDomain(string $domain): string
    {
        $domain = Str::lower($domain);

        $domain = Str::chopStart($domain, 'http://');

        $domain = Str::chopStart($domain, 'https://');

        return Str::before(Str::chopStart($domain, 'www.'), Str::slash());
    }
}
