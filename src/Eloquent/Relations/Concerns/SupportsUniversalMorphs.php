<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Relations\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOneOrMany;
use Mpietrucha\Laravel\Essentials\Eloquent\Expressions\UniversalMorphForeignKeyExpression;
use Mpietrucha\Laravel\Essentials\Eloquent\Expressions\UniversalMorphOwnerKeyExpression;
use Mpietrucha\Laravel\Essentials\Eloquent\Query\UniversalMorphKey;
use Mpietrucha\Support\Arr;

/**
 * @phpstan-require-extends MorphOneOrMany<Model, Model, mixed>
 */
trait SupportsUniversalMorphs
{
    public function getParentKey(): mixed
    {
        return parent::getParentKey() |> UniversalMorphKey::normalize(...);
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

            $replaceKey = match ($parentKeyName) {
                Arr::get($where, $replaceKey = 'first') => $replaceKey,
                default => null,
            };

            if ($replaceKey === null) {
                return $where;
            }

            Arr::set($where, $replaceKey, UniversalMorphOwnerKeyExpression::make($parentKeyName));

            return $where;
        });

        $builder->whereColumn($this->getUniversalMorphForeignKeyExpression($builder), $parentKeyName);

        return $builder;
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $builder
     */
    protected function getUniversalMorphForeignKeyExpression(Builder $builder): UniversalMorphForeignKeyExpression
    {
        $foreignKeyName = $this->getForeignKeyName() |> $builder->qualifyColumn(...);

        $morphType = $this->getMorphType() |> $builder->qualifyColumn(...);

        return UniversalMorphForeignKeyExpression::make($foreignKeyName, $morphType, $this->parent);
    }

    protected function whereInMethod(Model $model, mixed $key): string
    {
        return 'whereIn';
    }
}
