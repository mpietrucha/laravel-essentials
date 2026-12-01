<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\UniversalMorph\Relations\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOneOrMany;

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
        return parent::getParentKey() |> UniversalMorphCast::normalize(...);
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
