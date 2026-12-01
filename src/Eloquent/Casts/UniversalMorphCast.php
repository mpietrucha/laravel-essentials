<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Mpietrucha\Support\Arr;

/**
 * @phpstan-type ModelAttributes array<string, mixed>
 */
class UniversalMorphCast implements CastsAttributes
{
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
