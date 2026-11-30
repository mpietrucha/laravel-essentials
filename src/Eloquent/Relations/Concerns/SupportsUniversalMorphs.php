<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Relations\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOneOrMany;
use Mpietrucha\Laravel\Essentials\Eloquent\Expressions\UniversalMorphKeyExpression;
use Mpietrucha\Laravel\Essentials\Eloquent\Query\UniversalMorphQueryBuilder;
use Mpietrucha\Support\Arr;

/**
 * @phpstan-require-extends MorphOneOrMany<Model, Model, mixed>
 */
trait SupportsUniversalMorphs
{
    public function getParentKey(): mixed
    {
        $parentKey = parent::getParentKey();

        return UniversalMorphQueryBuilder::normalizeUniversalMorphKey($parentKey);
    }

    /**
     * @param  list<string>|string  $columns
     */
    public function getRelationExistenceQuery(Builder $builder, Builder $parentBuilder, mixed $columns = ['*']): Builder
    {
        $builder = parent::getRelationExistenceQuery($builder, $parentBuilder, $columns);

        $parentKeyName = $this->getQualifiedParentKeyName();

        $baseBuilder = $builder->getQuery();

        /** @phpstan-ignore argument.type */
        $baseBuilder->wheres = Arr::map($baseBuilder->wheres, static function (array $where) use ($parentKeyName): array {
            if (Arr::get($where, 'type') !== 'Column') {
                return $where;
            }

            if (Arr::get($where, $first = 'first') !== $parentKeyName) {
                return $where;
            }

            Arr::set($where, $first, UniversalMorphKeyExpression::make($parentKeyName));

            return $where;
        });

        return $builder;
    }

    protected function whereInMethod(Model $model, mixed $key): string
    {
        return 'whereIn';
    }

    /**
     * @param  list<Model>  $models
     * @return array<mixed>
     */
    protected function getKeys(array $models, mixed $key = null): array
    {
        /** @phpstan-ignore argument.type */
        $keys = parent::getKeys($models, $key);

        return UniversalMorphQueryBuilder::normalizeUniversalMorphKeys($keys);
    }
}
