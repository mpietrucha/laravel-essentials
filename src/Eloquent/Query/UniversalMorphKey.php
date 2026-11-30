<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Eloquent\Query;

use Mpietrucha\Support\Arr;

abstract class UniversalMorphKey
{
    public static function normalize(mixed $key): mixed
    {
        if (! is_int($key)) {
            return $key;
        }

        return (string) $key;
    }

    /**
     * @param  array<mixed>  $keys
     * @return array<mixed>
     */
    public static function normalizeMany(array $keys): array
    {
        return Arr::map($keys, static::normalize(...));
    }
}
