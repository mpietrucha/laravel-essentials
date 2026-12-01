<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Mpietrucha\Laravel\Essentials\Eloquent\Models\Concerns\HasUniversalMorphs;
use Mpietrucha\Support\Arr;

/**
 * @phpstan-type ModelAttributes array<string, mixed>
 *
 * @phpstan-import-type ModelUniversalMorphKeyNames from HasUniversalMorphs
 *
 * @implements CastsAttributes<mixed, mixed>
 */
class UniversalMorphCast implements CastsAttributes
{
    /**
     * @param  ModelUniversalMorphKeyNames  $universalMorphKeyNames
     * @return array<string, class-string<static>>
     */
    public static function for(array $universalMorphKeyNames): array
    {
        return array_fill_keys($universalMorphKeyNames, get_called_class());
    }

    public static function getValue(mixed $value): mixed
    {
        if (! is_int($value)) {
            return $value;
        }

        return (string) $value;
    }

    /**
     * @param  array<mixed>  $values
     * @return array<mixed>
     */
    public static function getValues(array $values): array
    {
        return Arr::map($values, static::getValue(...));
    }

    /**
     * @param  ModelAttributes  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return static::getValue($value);
    }

    /**
     * @param  ModelAttributes  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return static::getValue($value);
    }
}
