<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Relations;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Mpietrucha\Laravel\Essentials\Eloquent\Expressions\UniversalMorphExpression;
use Mpietrucha\Laravel\Essentials\Eloquent\Relations\Concerns\AppliesUniversalMorphExpression;

/**
 * @template TRelatedModel of Model
 * @template TDeclaringModel of Model
 *
 * @extends BelongsTo<TRelatedModel, TDeclaringModel>
 */
class UniversalMorphBelongsTo extends BelongsTo
{
    use AppliesUniversalMorphExpression;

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

        $expression = UniversalMorphExpression::make(
            $this->related,
            $this->ownerKey |> $builder->qualifyColumn(...),
            $this->getQualifiedForeignKeyName(),
            $this->morphType |> $this->child->qualifyColumn(...),
        );

        static::applyUniversalMorphExpression($builder->getQuery(), $expression);

        return $builder;
    }
}
