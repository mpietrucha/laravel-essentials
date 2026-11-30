<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Eloquent\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Mpietrucha\Laravel\Essentials\Eloquent\Query\UniversalMorphQueryBuilder;

/**
 * @implements CastsAttributes<mixed, mixed>
 *
 * @phpstan-type ModelAttributes array<string, mixed>
 */
class UniversalMorphKeyCast implements CastsAttributes
{
    /**
     * @param  ModelAttributes  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return UniversalMorphQueryBuilder::normalizeUniversalMorphKey($value);
    }

    /**
     * @param  ModelAttributes  $attributes
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): mixed
    {
        return UniversalMorphQueryBuilder::normalizeUniversalMorphKey($value);
    }
}
