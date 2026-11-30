<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Relations;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Mpietrucha\Laravel\Essentials\Eloquent\Expressions\UniversalMorphForeignKeyExpression;
use Mpietrucha\Support\Arr;

/**
 * @template TRelatedModel of Model
 * @template TDeclaringModel of Model
 *
 * @extends BelongsTo<TRelatedModel, TDeclaringModel>
 */
class UniversalMorphBelongsTo extends BelongsTo
{
    /**
     * @param  Builder<TRelatedModel>  $builder
     * @param  TDeclaringModel  $childModel
     */
    public function __construct(Builder $builder, Model $childModel, string $foreignKey, string $ownerKey, string $relationName, protected string $morphType)
    {
        parent::__construct($builder, $childModel, $foreignKey, $ownerKey, $relationName);
    }

    /**
     * @param  Builder<TRelatedModel>  $builder
     * @param  Builder<TDeclaringModel>  $parentBuilder
     * @param  array<int, string>|string  $columns
     * @return Builder<TRelatedModel>
     */
    public function getRelationExistenceQuery(Builder $builder, Builder $parentBuilder, mixed $columns = ['*']): Builder
    {
        $builder = parent::getRelationExistenceQuery($builder, $parentBuilder, $columns);

        $foreignKeyName = $this->getQualifiedForeignKeyName();

        $expression = UniversalMorphForeignKeyExpression::make(
            $foreignKeyName,
            $this->morphType |> $this->child->qualifyColumn(...),
            $this->related,
        );

        $baseBuilder = $builder->getQuery();

        /** @phpstan-ignore argument.type */
        $baseBuilder->wheres = Arr::map($baseBuilder->wheres, static function (array $where) use ($foreignKeyName, $expression): array {
            if (Arr::get($where, 'type') !== 'Column') {
                return $where;
            }

            if (Arr::get($where, $first = 'first') === $foreignKeyName) {
                Arr::set($where, $first, $expression);
            }

            if (Arr::get($where, $second = 'second') === $foreignKeyName) {
                Arr::set($where, $second, $expression);
            }

            return $where;
        });

        return $builder;
    }
}
