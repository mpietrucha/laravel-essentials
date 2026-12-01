<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Relations\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Mpietrucha\Laravel\Essentials\Eloquent\Casts\UniversalMorphCast;
use Mpietrucha\Laravel\Essentials\Eloquent\Expressions\UniversalMorphExpression;

/**
 * @internal
 *
 * @phpstan-require-extends HasOneOrManyThrough<Model, Model, Model, mixed>
 */
trait HasUniversalMorphThroughs
{
    use AppliesUniversalMorphExpression;

    public function addConstraints(): void
    {
        if ($this->firstMorphType === null) {
            parent::addConstraints();

            return;
        }

        $builder = $this->getRelationQuery();

        /** @phpstan-ignore argument.type */
        $this->performJoin($builder);

        if (! static::$constraints) {
            return;
        }

        $localValue = Arr::get($this->farParent, $this->localKey) |> UniversalMorphCast::getValue(...);

        $builder->where($this->getQualifiedFirstKeyName(), $localValue);
    }

    public function addEagerConstraints(array $models): void
    {
        if ($this->firstMorphType === null) {
            parent::addEagerConstraints($models);

            return;
        }

        $localValues = $this->getKeys($models, $this->localKey) |> UniversalMorphCast::getValues(...);

        /** @phpstan-ignore argument.type */
        $this->whereInEager('whereIn', $this->getQualifiedFirstKeyName(), $localValues, $this->getRelationQuery());
    }

    public function getRelationExistenceQuery(Builder $builder, Builder $parentBuilder, mixed $columns = ['*']): Builder
    {
        /** @phpstan-ignore argument.type */
        $builder = parent::getRelationExistenceQuery($builder, $parentBuilder, $columns);

        if ($this->firstMorphType === null) {
            return $builder;
        }

        $expression = UniversalMorphExpression::make(
            $this->farParent,
            $this->getQualifiedLocalKeyName(),
            $this->getQualifiedFirstKeyName(),
            $this->firstMorphType |> $this->throughParent->qualifyColumn(...),
        );

        static::applyUniversalMorphExpression($builder->getQuery(), $expression);

        return $builder;
    }

    protected function performJoin(?Builder $builder = null): void
    {
        $builder ??= $this->query;

        parent::performJoin($builder);

        if ($this->secondMorphType === null) {
            return;
        }

        $expression = UniversalMorphExpression::make(
            $this->throughParent,
            $this->getQualifiedParentKeyName(),
            $this->getQualifiedFarKeyName(),
            $this->secondMorphType |> $this->related->qualifyColumn(...),
        );

        /** @var list<JoinClause> $joins */
        $joins = $builder->getQuery()->joins ?? [];

        Collection::make($joins)->each(function ($join) use ($expression): void {
            static::applyUniversalMorphExpression($join, $expression);
        });
    }
}
