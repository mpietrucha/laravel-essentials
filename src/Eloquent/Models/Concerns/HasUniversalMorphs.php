<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Mpietrucha\Laravel\Essentials\Eloquent\Casts\UniversalMorphKeyCast;
use Mpietrucha\Laravel\Essentials\Eloquent\Models\Attributes\MorphAttribute;
use Mpietrucha\Laravel\Essentials\Eloquent\Models\UniversalMorphs;
use Mpietrucha\Laravel\Essentials\Eloquent\Qualifiers\ColumnQualifier;
use Mpietrucha\Laravel\Essentials\Eloquent\Query\UniversalMorphQueryBuilder;
use Mpietrucha\Laravel\Essentials\Eloquent\Relations\UniversalMorphBelongsTo;
use Mpietrucha\Laravel\Essentials\Eloquent\Relations\UniversalMorphMany;
use Mpietrucha\Laravel\Essentials\Eloquent\Relations\UniversalMorphOne;
use Mpietrucha\Support\Arr;
use Mpietrucha\Support\Instance;

/**
 * @phpstan-require-extends Model
 *
 * @phpstan-type ModelUniversalMorphKeyNames list<string>
 *
 * @phpstan-import-type ModelUniversalMorphs from UniversalMorphs
 */
trait HasUniversalMorphs
{
    /**
     * @return ModelUniversalMorphs
     */
    public function universalMorphs(): array
    {
        if (property_exists($this, $universalMorphs = 'universalMorphs')) {
            /** @var ModelUniversalMorphs */
            return $this->$universalMorphs;
        }

        /** @phpstan-ignore argument.type */
        return Instance::namespace($this) |> UniversalMorphs::for(...);
    }

    /**
     * @return ModelUniversalMorphKeyNames
     */
    public function getUniversalMorphKeyNames(): array
    {
        $universalMorphs = $this->universalMorphs();

        /** @var ModelUniversalMorphKeyNames */
        return Arr::map($universalMorphs, MorphAttribute::id(...));
    }

    public function getUniversalMorphName(string $keyName): ?string
    {
        $column = ColumnQualifier::column($keyName);

        return Arr::first(
            $this->universalMorphs(),
            static fn (string $morphName): bool => MorphAttribute::id($morphName) === $column,
        );
    }

    public function hasUniversalMorphKeyName(string $keyName): bool
    {
        return $this->getUniversalMorphName($keyName) |> is_string(...);
    }

    protected function newBaseQueryBuilder(): UniversalMorphQueryBuilder
    {
        $connection = $this->getConnection();

        $queryBuilder = UniversalMorphQueryBuilder::make(
            $connection,
            $connection->getQueryGrammar(),
            $connection->getPostProcessor(),
        );

        return $this->getUniversalMorphKeyNames() |> $queryBuilder->withUniversalMorphKeyNames(...);
    }

    /**
     * @template TRelatedModel of Model
     * @template TDeclaringModel of Model
     *
     * @param  Builder<TRelatedModel>  $builder
     * @param  TDeclaringModel  $parentModel
     * @return MorphOne<TRelatedModel, TDeclaringModel>
     */
    protected function newMorphOne(Builder $builder, Model $parentModel, mixed $type, mixed $id, mixed $localKey): MorphOne
    {
        if (! static::usesUniversalMorphKeyName($builder, $id)) {
            return parent::newMorphOne($builder, $parentModel, $type, $id, $localKey);
        }

        return new UniversalMorphOne($builder, $parentModel, $type, $id, $localKey);
    }

    /**
     * @template TRelatedModel of Model
     * @template TDeclaringModel of Model
     *
     * @param  Builder<TRelatedModel>  $builder
     * @param  TDeclaringModel  $parentModel
     * @return MorphMany<TRelatedModel, TDeclaringModel>
     */
    protected function newMorphMany(Builder $builder, Model $parentModel, mixed $type, mixed $id, mixed $localKey): MorphMany
    {
        if (! static::usesUniversalMorphKeyName($builder, $id)) {
            return parent::newMorphMany($builder, $parentModel, $type, $id, $localKey);
        }

        return new UniversalMorphMany($builder, $parentModel, $type, $id, $localKey);
    }

    /**
     * @template TRelatedModel of Model
     * @template TDeclaringModel of Model
     *
     * @param  Builder<TRelatedModel>  $builder
     * @param  TDeclaringModel  $childModel
     * @return BelongsTo<TRelatedModel, TDeclaringModel>
     */
    protected function newBelongsTo(Builder $builder, Model $childModel, mixed $foreignKey, mixed $ownerKey, mixed $relation): BelongsTo
    {
        $morphName = $this->getUniversalMorphName($foreignKey);

        if ($morphName === null) {
            return parent::newBelongsTo($builder, $childModel, $foreignKey, $ownerKey, $relation);
        }

        $morphType = MorphAttribute::type($morphName);

        return new UniversalMorphBelongsTo($builder, $childModel, $foreignKey, $ownerKey, $relation, $morphType);
    }

    /**
     * @template TRelatedModel of Model
     *
     * @param  Builder<TRelatedModel>  $builder
     */
    protected static function usesUniversalMorphKeyName(Builder $builder, string $keyName): bool
    {
        $modelTraits = Instance::traits($model = $builder->getModel());

        if ($modelTraits->doesntContain(__TRAIT__)) {
            return false;
        }

        /** @var bool */
        return $model->hasUniversalMorphKeyName($keyName); /** @phpstan-ignore method.notFound */
    }

    protected function initializeHasUniversalMorphs(): void
    {
        if (UniversalMorphs::discovering()) {
            return;
        }

        $this->getUniversalMorphKeyNames() |> UniversalMorphKeyCast::for(...) |> $this->mergeCasts(...);
    }
}
