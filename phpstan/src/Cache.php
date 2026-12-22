<?php

namespace Mpietrucha\PHPStan;

use Illuminate\Support\Collection;
use Mpietrucha\Support\Filesystem;
use Mpietrucha\Support\Filesystem\Path;
use Mpietrucha\Support\Filesystem\Temporary;
use Mpietrucha\Support\Filesystem\Touch;
use Mpietrucha\Support\Str;
use Throwable;

/**
 * @internal
 *
 * @phpstan-type StorageCollection Collection<int, string>
 */
abstract class Cache
{
    protected static ?string $storageFile = null;

    protected static ?string $snapshot = null;

    protected static bool $shouldCommit = false;

    /**
     * @var null|StorageCollection
     */
    protected static ?Collection $storage = null;

    public static function setStorageFile(string $storageFile): void
    {
        static::$storageFile = $storageFile;
    }

    public static function setSnapshot(string $snapshot): void
    {
        static::$snapshot = $snapshot;
    }

    public static function getStorageFile(): string
    {
        if ($storageFile = static::$storageFile) {
            return $storageFile;
        }

        return static::$storageFile = Temporary::file('phpstan-cache.json');
    }

    public static function getSnapshot(): string
    {
        if (static::$snapshot |> is_string(...)) {
            return static::$snapshot;
        }

        try {
            $snapshot = Path::cwd('composer.lock') |> Filesystem::hash(...);
        } catch (Throwable) {
            $snapshot = null;
        }

        return static::$snapshot = $snapshot ?: Str::none();
    }

    public static function flush(): void
    {
        static::$storage = null;

        static::getStorageFile() |> Filesystem::delete(...);
    }

    public static function isDirty(string $value): bool
    {
        $snapshot = static::getSnapshot();

        if (static::getStorage()->doesntContain($snapshot)) {
            static::flush();

            static::record($snapshot);
        }

        if (static::getStorage()->doesntContain($value)) {
            static::record($value);

            return true;
        }

        return false;
    }

    public static function commit(): void
    {
        if (! static::$shouldCommit) {
            return;
        }

        static::$shouldCommit = false;

        Filesystem::put(static::getStorageFile(), static::getStorage()->toJson());
    }

    protected static function record(string $value): void
    {
        static::$shouldCommit = true;

        static::getStorage()->push($value);
    }

    /**
     * @return StorageCollection
     */
    protected static function getStorage(): Collection
    {
        if (static::$storage instanceof Collection) {
            return static::$storage;
        }

        $storageFile = static::getStorageFile() |> Touch::file(...);

        /** @var array<int, string> $storage */
        $storage = Filesystem::json($storageFile);

        return static::$storage = Collection::make($storage);
    }
}
