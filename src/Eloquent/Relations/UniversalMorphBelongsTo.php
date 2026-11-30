<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Relations;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Mpietrucha\Laravel\Essentials\Eloquent\Expressions\UniversalMorphForeignKeyExpression;
use Mpietrucha\Laravel\Essentials\Eloquent\Expressions\UniversalMorphOwnerKeyExpression;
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

        $ownerKeyName = $this->ownerKey |> $builder->qualifyColumn(...);

        $baseBuilder = $builder->getQuery();

        /** @phpstan-ignore argument.type */
        $baseBuilder->wheres = Arr::map($baseBuilder->wheres, static function (array $where) use ($ownerKeyName): array {
            if (Arr::get($where, 'type') !== 'Column') {
                return $where;
            }

            $replaceKey = match ($ownerKeyName) {
                Arr::get($where, $replaceKey = 'first') => $replaceKey,
                Arr::get($where, $replaceKey = 'second') => $replaceKey,
                default => null,
            };

            if ($replaceKey === null) {
                return $where;
            }

            Arr::set($where, $replaceKey, UniversalMorphOwnerKeyExpression::make($ownerKeyName));

            return $where;
        });

        $builder->whereColumn($this->getUniversalMorphForeignKeyExpression(), $ownerKeyName);

        return $builder;
    }

    protected function getUniversalMorphForeignKeyExpression(): UniversalMorphForeignKeyExpression
    {
        $foreignKeyName = $this->getQualifiedForeignKeyName();

        $morphType = $this->morphType |> $this->child->qualifyColumn(...);

        return UniversalMorphForeignKeyExpression::make($foreignKeyName, $morphType, $this->related);
    }
}
