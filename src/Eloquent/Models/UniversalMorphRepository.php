<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use Mpietrucha\Laravel\Essentials\Eloquent\Models\Attributes\MorphAttribute;
use Mpietrucha\Laravel\Essentials\Eloquent\Models\Concerns\HasUniversalMorphs;
use Mpietrucha\Laravel\Essentials\Facade;
use Mpietrucha\Support\Str;

/**
 * @phpstan-import-type ModelUniversalMorphs from HasUniversalMorphs
 *
 * @phpstan-type ModelClass class-string<Model>
 * @phpstan-type RepositoryCollection Collection<string, ModelUniversalMorphs>
 * @phpstan-type ModelColumnCollection Collection<string, string>
 */
abstract class UniversalMorphRepository
{
    protected static bool $discovering = false;

    /**
     * @var null|RepositoryCollection
     */
    protected static ?Collection $repository = null;

    public static function discovering(): bool
    {
        return static::$discovering;
    }

    /**
     * @param  ModelClass  $modelClass
     * @return ModelUniversalMorphs
     */
    public static function discover(string $modelClass): array
    {
        static::$discovering = true;

        try {
            return static::discoverModelUniversalMorphs($modelClass);
        } finally {
            static::$discovering = false;
        }
    }

    /**
     * @param  ModelClass  $modelClass
     * @return ModelUniversalMorphs
     */
    public static function for(string $modelClass): array
    {
        $universalMorphs = static::getRepository()->get($modelClass);

        if (is_array($universalMorphs)) {
            return $universalMorphs;
        }

        static::set($modelClass, $universalMorphs = static::discover($modelClass));

        return $universalMorphs;
    }

    /**
     * @param  ModelClass  $modelClass
     * @param  ModelUniversalMorphs  $universalMorphs
     */
    public static function set(string $modelClass, array $universalMorphs): void
    {
        static::getRepository()->put($modelClass, $universalMorphs);

        $repositoryCacheKey = static::getRepositoryCacheKey();

        cache()->forever($repositoryCacheKey, static::getRepository()->all());
    }

    public static function flush(): void
    {
        static::$repository = null;

        static::getRepositoryCacheKey() |> cache()->forget(...);
    }

    public static function flushAfterMigrations(): void
    {
        Event::listen(MigrationsEnded::class, static::flush(...));
    }

    protected static function getRepositoryCacheKey(): string
    {
        return 'essentials:eloquent:universal-morphs:repository';
    }

    /**
     * @param  ModelClass  $modelClass
     * @return ModelUniversalMorphs
     */
    protected static function discoverModelUniversalMorphs(string $modelClass): array
    {
        $morphTypeIndicator = Str::none() |> MorphAttribute::type(...);

        $columns = static::getModelColumns($modelClass);

        /** @var ModelUniversalMorphs */
        return $columns->map(static function (string $columnType, string $columnName) use ($columns, $morphTypeIndicator): ?string {
            $morphName = Str::chopEnd($columnName, $morphTypeIndicator);

            if ($morphName === $columnName) {
                return null;
            }

            $morphKeyName = MorphAttribute::id($morphName);

            return $columns->get($morphKeyName) === $columnType ? $morphName : null;
        })->filter()->values()->all();
    }

    /**
     * @param  ModelClass  $modelClass
     * @return ModelColumnCollection
     */
    protected static function getModelColumns(string $modelClass): Collection
    {
        $modelFacade = Facade::for($modelClass);

        $table = $modelFacade::getTable();

        $columns = $modelFacade::getConnection()->getSchemaBuilder()->getColumns($table);

        /** @var ModelColumnCollection */
        return Collection::make($columns)->pluck('type_name', 'name');
    }

    /**
     * @return RepositoryCollection
     */
    protected static function getRepository(): Collection
    {
        if (static::$repository instanceof Collection) {
            return static::$repository;
        }

        /** @var null|array<string, ModelUniversalMorphs> */
        $repository = static::getRepositoryCacheKey() |> cache()->get(...);

        return static::$repository = Collection::make($repository);
    }
}
