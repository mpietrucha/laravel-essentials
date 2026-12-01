<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Relations\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough;
use Illuminate\Database\Query\JoinClause;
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

        /** @phpstan-ignore argument.type */
        $this->performJoin($builder = $this->getRelationQuery());

        if (! static::$constraints) {
            return;
        }

        $localValue = $this->getLocalKeyName() |> $this->farParent->getAttribute(...) |> UniversalMorphCast::getValue(...);

        $builder->where($this->getQualifiedFirstKeyName(), $localValue);
    }

    public function addEagerConstraints(array $models): void
    {
        if ($this->firstMorphType === null) {
            parent::addEagerConstraints($models);

            return;
        }

        $localValues = $this->getKeys($models, $this->getLocalKeyName()) |> UniversalMorphCast::getValues(...);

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
        if (! $builder instanceof Builder) {
            $this->getQuery() |> $this->performJoin(...);

            return;
        }

        parent::performJoin($builder);

        if ($this->secondMorphType === null) {
            return;
        }

        $expression = UniversalMorphExpression::make(
            $this->throughParent,
            $this->getQualifiedParentKeyName(),
            $this->getQualifiedFarKeyName(),
            $this->secondMorphType |> $this->getRelated()->qualifyColumn(...),
        );

        /** @var Collection<int, JoinClause> $joins */
        $joins = $builder->getQuery()->joins |> Collection::make(...);

        $joins->each(static fn (JoinClause $joinClause) => static::applyUniversalMorphExpression($joinClause, $expression));
    }
}
