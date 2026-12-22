<?php

declare(strict_types=1);

namespace Mpietrucha\PHPStan;

use Mpietrucha\Support\Filesystem\Path;
use Mpietrucha\Support\Str;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Process\PhpSubprocess;

abstract class Bootstrap
{
    protected static ?string $absolutePath = null;

    protected static ?string $inputArgument = null;

    protected static bool $due = true;

    public static function setAbsolutePath(string $absolutePath): void
    {
        static::$absolutePath = $absolutePath;
    }

    public static function getAbsolutePath(): string
    {
        if ($absolutePath = static::$absolutePath) {
            return $absolutePath;
        }

        return static::$absolutePath = Path::build('bootstrap.php', Path::directory(__DIR__));
    }

    public static function getInputArgument(): string
    {
        if (static::$inputArgument |> is_string(...)) {
            return static::$inputArgument;
        }

        return static::$inputArgument = new ArgvInput()->getFirstArgument() ?? Str::none();
    }

    public static function due(): bool
    {
        if (static::getInputArgument() === 'worker') {
            return false;
        }

        return static::$due;
    }

    public static function run(): void
    {
        if (! static::due()) {
            return;
        }

        $command = [
            static::getAbsolutePath(),
            static::getInputArgument(),
        ];

        new PhpSubprocess($command)->setTimeout(null)->mustRun();

        static::$due = false;
    }
}
