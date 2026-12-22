<?php

declare(strict_types=1);

require_once getcwd() . '/vendor/autoload.php';

use Illuminate\Support\Facades\Artisan;
use Mpietrucha\Laravel\Essentials\Console\Commands\GenerateIdeHelpersCommand;
use Mpietrucha\Laravel\Essentials\Macro\Console\Commands\GenerateMixinAnalyzersCommand;
use Mpietrucha\PHPStan\Cache;
use Mpietrucha\PHPStan\ClearResultCache;
use Mpietrucha\PHPStan\GenerateIdeHelpers;
use Mpietrucha\PHPStan\GenerateMixinAnalyzers;
use Mpietrucha\PHPStan\Laravel;
use Mpietrucha\PHPStan\Lock;

Laravel::bootstrap();

if (ClearResultCache::due()) {
    Lock::flush();
    Cache::flush();
}

$lock = Lock::acquire();

if (GenerateIdeHelpers::due()) {
    Artisan::call(GenerateIdeHelpersCommand::class);
}

if (GenerateMixinAnalyzers::due()) {
    Artisan::call(GenerateMixinAnalyzersCommand::class);
}

Cache::commit();

$lock->release();
