<?php

namespace Mpietrucha\Laravel\Essentials;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Hashing\HashManager;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Mpietrucha\Laravel\Essentials\Auth\CachedEloquentUserProvider;
use Mpietrucha\Laravel\Essentials\Console\Commands\GenerateIdeHelpersCommand;
use Mpietrucha\Laravel\Essentials\Console\Commands\LintCommand;
use Mpietrucha\Laravel\Essentials\Eloquent\Models\UniversalMorphRepository;
use Mpietrucha\Laravel\Essentials\Favicon\Console\Commands\ClearFaviconsCommand;
use Mpietrucha\Laravel\Essentials\Macro\Console\Commands\ClearMixinCacheCommand;
use Mpietrucha\Laravel\Essentials\Macro\Console\Commands\GenerateMixinAnalyzersCommand;
use Mpietrucha\Laravel\Essentials\Mixins\BlueprintMixin;
use Mpietrucha\Laravel\Essentials\Mixins\EloquentBuilderMixin;
use Mpietrucha\Laravel\Essentials\Mixins\QueryBuilderMixin;
use Mpietrucha\Laravel\Essentials\Money\Console\Commands\NormalizePricesCommand;
use Mpietrucha\Laravel\Essentials\Money\Console\Commands\TouchStalePhasesCommand;
use Mpietrucha\Laravel\Essentials\Money\ExchangerServiceRegistry;
use Mpietrucha\Laravel\Essentials\Money\HasPriceAutoloader;
use Mpietrucha\Laravel\Essentials\Money\Models\Discount;
use Mpietrucha\Laravel\Essentials\PackageTools\Package;
use Mpietrucha\Laravel\Essentials\PackageTools\PackageServiceProvider;
use Mpietrucha\Laravel\Essentials\Translation\Console\Commands\SyncTranslationsCommand;
use Mpietrucha\Laravel\Essentials\Translation\SpatieTranslationLoaderManager;
use Mpietrucha\Laravel\Essentials\Validation\Rules\Domain;
use Mpietrucha\Support\Arr\Concerns\InteractsWithArray;
use Mpietrucha\Support\Filesystem\Temporary;
use Mpietrucha\Support\Instance\BindExceptionHandler;
use Mpietrucha\Support\Number\Concerns\InteractsWithNumber;
use Mpietrucha\Support\Str\Concerns\InteractsWithString;
use Throwable;

class LaravelEssentialsServiceProvider extends PackageServiceProvider
{
    public function configure(Package $package): void
    {
        $package->name('laravel-essentials');

        $package->hasTranslations();
        $package->hasRoute('favicon');
        $package->hasConfigFile('essentials');

        $package->hasMixins([
            Arr::class => InteractsWithArray::class,
            Str::class => InteractsWithString::class,
            Blueprint::class => BlueprintMixin::class,
            Number::class => InteractsWithNumber::class,
            QueryBuilder::class => QueryBuilderMixin::class,
            EloquentBuilder::class => EloquentBuilderMixin::class,
        ]);

        $package->hasConsoleCommands([
            LintCommand::class,
            ClearFaviconsCommand::class,
            ClearMixinCacheCommand::class,
            NormalizePricesCommand::class,
            SyncTranslationsCommand::class,
            GenerateIdeHelpersCommand::class,
            TouchStalePhasesCommand::class,
            GenerateMixinAnalyzersCommand::class,
        ]);

        $package->hasMigration('create_discounts_table');
    }

    public function bootingPackage(): void
    {
        $this->configureExceptionHandler();

        $this->scheduleNormalizePrices();
        $this->scheduleTouchStalePhases();

        $this->extendCacheClearedCommand();
        $this->extendEloquentUserProvider();

        UniversalMorphRepository::flushAfterMigrations();
    }

    public function packageBooted(): void
    {
        $this->registerValidatorRules();
    }

    public function registeringPackage(): void
    {
        storage_path('framework/cache') |> Temporary::use(...);

        HasPriceAutoloader::register();

        BindExceptionHandler::dontRegister();

        ExchangerServiceRegistry::registerAll();

        config([
            'translation-loader.translation_manager' => SpatieTranslationLoaderManager::class,
        ]);
    }

    public function packageRegistered(): void
    {
        Discount::enabled() |> $this->package->runsMigrations(...);
    }

    protected function scheduleNormalizePrices(): void
    {
        if (! config('essentials.money.normalize_prices.schedule')) {
            return;
        }

        $this->schedule()->command(NormalizePricesCommand::class)->daily()->runInBackground()->withoutOverlapping();
    }

    protected function scheduleTouchStalePhases(): void
    {
        if (Discount::disabled()) {
            return;
        }

        if (! config('essentials.money.discounts.touch_stale_phases.schedule')) {
            return;
        }

        $this->schedule()->command(TouchStalePhasesCommand::class)->everyMinute()->withoutOverlapping();
    }

    protected function configureExceptionHandler(): void
    {
        $this->callAfterResolving(ExceptionHandler::class, static function (ExceptionHandler $exceptionHandler): void {
            $exceptionHandler->reportable(static function (Throwable $throwable): true {
                BindExceptionHandler::transform($throwable);

                return true;
            });

            $exceptionHandler->renderable(static function (Throwable $throwable): null {
                BindExceptionHandler::transform($throwable);

                return null;
            });
        });
    }

    protected function registerValidatorRules(): void
    {
        Domain::register();
    }

    protected function extendCacheClearedCommand(): void
    {
        Event::listen('cache:cleared', static function (): void {
            Artisan::call('essentials:clear-mixin-cache');

            Temporary::flush();
        });
    }

    protected function extendEloquentUserProvider(): void
    {
        auth()->provider('cached', static function (Application $application, array $config): CachedEloquentUserProvider {
            $hashManager = $application->get(HashManager::class);

            $model = Arr::string($config, 'model');

            return new CachedEloquentUserProvider($hashManager, $model);
        });
    }
}
