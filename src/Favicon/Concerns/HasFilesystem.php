<?php

namespace Mpietrucha\Laravel\Essentials\Favicon\Concerns;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use Mpietrucha\Support\Arr;

/**
 * @internal
 */
trait HasFilesystem
{
    use Flushable;

    protected ?Filesystem $filesystem = null;

    protected static ?Filesystem $defaultFilesystem = null;

    public static function setDefaultFilesystem(Filesystem $defaultFilesystem): void
    {
        static::$defaultFilesystem = $defaultFilesystem;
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

    public function setFilesystem(Filesystem $filesystem): static
    {
        $this->filesystem = $filesystem;

        return $this->flush();
    }

    public function getFilesystem(): Filesystem
    {
        return $this->filesystem ?? static::getDefaultFilesystem();
    }
}
