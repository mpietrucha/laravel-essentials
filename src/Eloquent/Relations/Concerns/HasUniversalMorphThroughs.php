<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Relations\Concerns;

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

    }

    public function addEagerConstraints(array $models): void
    {

    }

    public function getRelationExistenceQuery(Builder $builder, Builder $parentBuilder, mixed $columns = ['*']): Builder
    {

    }

    protected function performJoin(?Builder $builder = null): void
    {

    }
}
