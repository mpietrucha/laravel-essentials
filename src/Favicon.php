<?php

namespace Mpietrucha\Laravel\Essentials;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToRetrieveMetadata;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\InteractsWithContent;
use Mpietrucha\Laravel\Essentials\Favicon\Contracts\FaviconInterface;
use Mpietrucha\Laravel\Essentials\Favicon\Contracts\FaviconProviderInterface;
use Mpietrucha\Laravel\Essentials\Favicon\FallbackFavicon;
use Mpietrucha\Support\Arr;
use Mpietrucha\Support\Concerns\Makeable;
use Mpietrucha\Support\Exceptions\InvalidArgumentException;
use Mpietrucha\Support\Filesystem\Path;
use Mpietrucha\Support\Instance;
use Mpietrucha\Support\Str;

class Favicon implements FaviconInterface
{
    use InteractsWithContent;
    use Makeable;

    protected string $domain;

    protected ?Filesystem $filesystem = null;

    protected ?FaviconProviderInterface $faviconProvider = null;

    protected ?int $ttl = null;

    protected ?string $fallbackPath = null;

    protected ?string $filename = null;

    protected ?string $relativePath = null;

    protected ?CarbonInterface $lastModified = null;

    protected ?string $content = null;

    protected static ?Filesystem $defaultFilesystem = null;

    protected static ?FaviconProviderInterface $defaultFaviconProvider = null;

    public function __construct(string $domain)
    {
        $this->domain = static::normalizeDomain($domain);
    }

    public static function for(string $domain): static
    {
        return static::make($domain);
    }

    public static function getDefaultFilesystem(): Filesystem
    {
        if (static::$defaultFilesystem instanceof Filesystem) {
            return static::$defaultFilesystem;
        }

        $config = config()->array('essentials.favicon.disk');

        Arr::set($config, 'throw', true);

        return static::$defaultFilesystem = Storage::build($config);
    }

    public static function getDefaultFaviconProvider(): FaviconProviderInterface
    {
        if (static::$defaultFaviconProvider instanceof FaviconProviderInterface) {
            return static::$defaultFaviconProvider;
        }

        $defaultFaviconProvider = config()->string('essentials.favicon.provider') |> resolve(...);

        if (! $defaultFaviconProvider instanceof FaviconProviderInterface) {
            InvalidArgumentException::throw('Provider must implement `%s`', FaviconProviderInterface::class);
        }

        return static::$defaultFaviconProvider = $defaultFaviconProvider;
    }

    public function setFilesystem(Filesystem $filesystem): static
    {
        $this->filesystem = $filesystem;

        return $this;
    }

    public function setFaviconProvider(FaviconProviderInterface $faviconProvider): static
    {
        $this->faviconProvider = $faviconProvider;

        $this->filename = null;
        $this->relativePath = null;

        return $this;
    }

    public function setTtl(int $ttl): static
    {
        $this->ttl = $ttl;

        return $this;
    }

    public function setFallbackPath(string $fallbackPath): static
    {
        $this->fallbackPath = $fallbackPath;

        return $this;
    }

    public function getDomain(): string
    {
        return $this->domain;
    }

    public function getFilesystem(): Filesystem
    {
        return $this->filesystem ?? static::getDefaultFilesystem();
    }

    public function getFaviconProvider(): FaviconProviderInterface
    {
        return $this->faviconProvider ?? static::getDefaultFaviconProvider();
    }

    public function getTtl(): int
    {
        return $this->ttl ?? config()->integer('essentials.favicon.ttl');
    }

    public function getFallbackPath(): string
    {
        if ($fallbackPath = $this->fallbackPath) {
            return $fallbackPath;
        }

        /** @var null|string $fallbackPath */
        $fallbackPath = config('essentials.favicon.fallback.path');

        return $this->fallbackPath = $fallbackPath ?? FallbackFavicon::getDefaultFallbackPath();
    }

    public function getFallback(): FaviconInterface
    {
        return $this->getFallbackPath() |> FallbackFavicon::get(...);
    }

    public function getFilename(): string
    {
        if ($filename = $this->filename) {
            return $filename;
        }

        $faviconProvider = $this->getFaviconProvider() |> Instance::name(...);

        $domain = $this->getDomain();

        return $this->filename = Qualifier::hash($faviconProvider, $domain);
    }

    public function getRelativePath(): string
    {
        if ($relativePath = $this->relativePath) {
            return $relativePath;
        }

        return $this->relativePath = $this->getFilename() |> Path::shard(...);
    }

    public function getLastModified(): CarbonInterface
    {
        if ($this->lastModified instanceof CarbonInterface) {
            return $this->lastModified;
        }

        $lastModified = $this->getFreshLastModified();

        if (! $lastModified instanceof CarbonInterface) {
            $this->store();

            return $this->lastModified = $this->getFreshLastModified() ?? Date::now();
        }

        $this->lastModified = $lastModified;

        if ($this->getMaxAge() || $this->isThrottled()) {
            return $lastModified;
        }

        return tap($lastModified, fn () => $this->store(...) |> defer(...));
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

        $this->getLastModified();

        $content = $this->getRelativePath() |> $this->getFilesystem()->get(...);

        if ($content === static::getMissingContent()) {
            $content = null;
        }

        return $this->content = $content ?? $this->getFallback()->getContent();
    }

    protected function store(): void
    {
        $faviconStream = $this->getDomain() |> $this->getFaviconProvider()->getStream(...);

        $relativePath = $this->getRelativePath();

        $temporaryPath = Qualifier::build(Str::random(), $relativePath);

        $filesystem = $this->getFilesystem();

        $filesystem->put($temporaryPath, $faviconStream ?? static::getMissingContent());

        $filesystem->move($temporaryPath, $relativePath);
    }

    protected function getFreshLastModified(): ?CarbonInterface
    {
        try {
            $lastModified = $this->getRelativePath() |> $this->getFilesystem()->lastModified(...);
        } catch (UnableToRetrieveMetadata) {
            return null;
        }

        return Date::createFromTimestamp($lastModified);
    }

    protected function isThrottled(): bool
    {
        $cacheTtl = config('essentials.favicon.throttle');

        if (! is_int($cacheTtl) || $cacheTtl < 1) {
            return false;
        }

        $filename = $this->getFilename();

        $cacheKey = sprintf('essentials:favicon:%s', $filename);

        return cache()->add($cacheKey, true, $cacheTtl) === false;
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
