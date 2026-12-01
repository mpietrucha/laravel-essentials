<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Relations\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOneOrMany;
use Mpietrucha\Laravel\Essentials\Eloquent\Casts\UniversalMorphCast;
use Mpietrucha\Laravel\Essentials\Eloquent\Expressions\UniversalMorphExpression;

/**
 * @internal
 *
 * @phpstan-require-extends MorphOneOrMany<Model, Model, mixed>
 */
trait HasUniversalMorphs
{
    use AppliesUniversalMorphExpression;

    public function getParentKey(): mixed
    {
        return parent::getParentKey() |> UniversalMorphCast::getValue(...);
    }

    /**
     * @param  list<string>|string  $columns
     */
    public function getRelationExistenceQuery(Builder $builder, Builder $parentBuilder, mixed $columns = ['*']): Builder
    {
        $builder = parent::getRelationExistenceQuery($builder, $parentBuilder, $columns);

        $expression = UniversalMorphExpression::make(
            $this->parent,
            $this->getQualifiedParentKeyName(),
            $this->getForeignKeyName() |> $builder->qualifyColumn(...),
            $this->getMorphType() |> $builder->qualifyColumn(...),
        );

        static::applyUniversalMorphExpression($builder->getQuery(), $expression);

        return $builder;
    }

    protected function whereInMethod(Model $model, mixed $key): string
    {
        return 'whereIn';
    }
}
