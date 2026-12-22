<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon\Console\Commands;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\LazyCollection;
use League\Flysystem\DirectoryListing;
use League\Flysystem\FilesystemOperator;
use League\Flysystem\FilesystemReader;
use League\Flysystem\StorageAttributes;
use Mpietrucha\Laravel\Essentials\Console\Command;
use Mpietrucha\Laravel\Essentials\Favicon;
use Mpietrucha\Support\Filesystem\Path;
use Mpietrucha\Support\Str;

/**
 * @phpstan-type FaviconCollection LazyCollection<int, StorageAttributes>
 */
class ClearFaviconsCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'essentials:clear-favicons
                            {--domain= : Clear only favicons of the given domain}
                            {--provider= :  Clear only favicons of the given favicon provider name}
                            {--size= : Clear only favicons of the given size, or "max"}';

    /**
     * @var string
     */
    protected $description = 'Clear stored favicons';

    public function handle(): void
    {
        $filesystem = Favicon::getDefaultFilesystem();

        if (! $filesystem instanceof FilesystemAdapter) {
            $this->fail('Favicon filesystem must be a Laravel filesystem adapter.');
        }

        $driver = $filesystem->getDriver();

        $clearedFavicons = $this->getFavicons($driver)->tapEach(function (StorageAttributes $storageAttributes) use ($driver): void {
            $storageAttributes->path() |> $driver->delete(...);
        })->count();

        if ($clearedFavicons === 0) {
            $this->info('No favicons to clear.');

            return;
        }

        sprintf('%s favicon(s) cleared successfully.', $clearedFavicons) |> $this->info(...);
    }

    /**
     * @return FaviconCollection
     */
    protected function getFavicons(FilesystemOperator $driver): LazyCollection
    {
        /** @var FaviconCollection $favicons */
        $favicons = LazyCollection::make(fn (): DirectoryListing => $driver->listContents( /** @phpstan-ignore-line */
            Str::none(),
            FilesystemReader::LIST_DEEP,
        ));

        $pattern = $this->getPattern();

        return $favicons->filter(function (StorageAttributes $storageAttributes) use ($pattern): bool {
            if ($storageAttributes->isDir()) {
                return false;
            }

            return Str::is($pattern, $storageAttributes->path() |> Path::name(...));
        });
    }

    protected function getPattern(): string
    {
        $faviconProviderName = $this->getFaviconProviderName();

        $size = $this->getSize();

        return Favicon::buildFilename($this->getDomain(), $faviconProviderName, $size);
    }

    protected function getDomain(): ?string
    {
        /** @var null|string $domain */
        $domain = $this->option('domain');

        if ($domain === null) {
            return null;
        }

        return Favicon::for($domain)->getDomain();
    }

    protected function getFaviconProviderName(): ?string
    {
        /** @var null|string */
        return $this->option('provider');
    }

    protected function getSize(): ?int
    {
        $size = $this->option('size');

        if ($size === null) {
            return null;
        }

        $maxSizeFileIndicator = Favicon::getMaxSizeFileIndicator();

        if ($size === $maxSizeFileIndicator) {
            return Favicon::getMaxSizeIndicator();
        }

        if (filter_var($size, FILTER_VALIDATE_INT) === false || $size <= 0) {
            sprintf('Size must be a positive integer or `%s`.', $maxSizeFileIndicator) |> $this->fail(...);
        }

        return (int) $size;
    }
}
