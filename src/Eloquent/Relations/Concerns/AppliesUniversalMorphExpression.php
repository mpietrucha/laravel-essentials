<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Relations\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder;
use Mpietrucha\Laravel\Essentials\Eloquent\Expressions\UniversalMorphExpression;
use Mpietrucha\Support\Arr;

/**
 * @internal
 *
 * @phpstan-require-extends Relation<Model, Model, mixed>
 */
trait AppliesUniversalMorphExpression
{
    protected static function applyUniversalMorphExpression(Builder $builder, UniversalMorphExpression $expression): void
    {
        /** @phpstan-ignore argument.type */
        $builder->wheres = Arr::map($builder->wheres, static function (array $where) use ($expression): array {
            if (! $expression->shouldApply($where)) {
                return $where;
            }

            return [
                'type' => 'Expression',
                'column' => $expression,
                'boolean' => Arr::get($where, 'boolean'),
            ];
        });
    }
}
