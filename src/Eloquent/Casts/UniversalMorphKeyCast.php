<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Eloquent\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Mpietrucha\Laravel\Essentials\Eloquent\Query\UniversalMorphKey;

/**
 * @implements CastsAttributes<mixed, mixed>
 *
 * @phpstan-type ModelAttributes array<string, mixed>
 */
class UniversalMorphKeyCast implements CastsAttributes
{
    /**
     * @param  list<string>  $keyNames
     * @return array<string>
     */
    public static function of(array $keyNames): array
    {
        return array_fill_keys($keyNames, get_called_class());
    }

    /**
     * @param  ModelAttributes  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return UniversalMorphKey::normalize($value);
    }

    /**
     * @param  ModelAttributes  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return UniversalMorphKey::normalize($value);
    }
}
