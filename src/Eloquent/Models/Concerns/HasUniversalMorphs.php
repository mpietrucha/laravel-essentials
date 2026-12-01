<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Arr;
use Mpietrucha\Laravel\Essentials\Eloquent\Casts\UniversalMorphCast;
use Mpietrucha\Laravel\Essentials\Eloquent\Models\UniversalMorphRepository;
use Mpietrucha\Laravel\Essentials\Eloquent\Models\UniversalMorphsRepository;
use Mpietrucha\Laravel\Essentials\Eloquent\Qualifiers\ColumnQualifier;
use Mpietrucha\Laravel\Essentials\Eloquent\Query\UniversalMorphQueryBuilder;
use Mpietrucha\Laravel\Essentials\Eloquent\UniversalMorph\Relations\UniversalMorphBelongsTo;
use Mpietrucha\Laravel\Essentials\Eloquent\UniversalMorph\Relations\UniversalMorphHasManyThrough;
use Mpietrucha\Laravel\Essentials\Eloquent\UniversalMorph\Relations\UniversalMorphHasOneThrough;
use Mpietrucha\Laravel\Essentials\Eloquent\UniversalMorph\Relations\UniversalMorphMany;
use Mpietrucha\Laravel\Essentials\Eloquent\UniversalMorph\Relations\UniversalMorphOne;
use Mpietrucha\Support\Instance;

/**
 * @phpstan-require-extends Model
 *
 * @phpstan-type ModelUniversalMorphKeyNames list<string>
 *
 * @phpstan-import-type ModelUniversalMorphs from UniversalMorphRepository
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

        return get_called_class() |> UniversalMorphRepository::for(...);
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

        $builder = UniversalMorphQueryBuilder::make(
            $connection,
            $connection->getQueryGrammar(),
            $connection->getPostProcessor(),
        );

        return $this->getUniversalMorphKeyNames() |> $builder->withUniversalMorphKeyNames(...);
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
        $morphType = static::getUniversalMorphType($builder->getModel(), $id);

        if ($morphType === null) {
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
        $morphType = static::getUniversalMorphType($builder->getModel(), $id);

        if ($morphType === null) {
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
        $morphType = static::getUniversalMorphType($this, $foreignKey);

        if ($morphType === null) {
            return parent::newBelongsTo($builder, $childModel, $foreignKey, $ownerKey, $relation);
        }

        return new UniversalMorphBelongsTo($builder, $childModel, $foreignKey, $ownerKey, $relation, $morphType);
    }

    /**
     * @template TRelatedModel of Model
     * @template TIntermediateModel of Model
     * @template TDeclaringModel of Model
     *
     * @param  Builder<TRelatedModel>  $builder
     * @param  TDeclaringModel  $farParentModel
     * @param  TIntermediateModel  $throughParentModel
     * @return HasManyThrough<TRelatedModel, TIntermediateModel, TDeclaringModel>
     */
    protected function newHasManyThrough(Builder $builder, Model $farParentModel, Model $throughParentModel, mixed $firstKey, mixed $secondKey, mixed $localKey, mixed $secondLocalKey): HasManyThrough
    {
        $firstMorphType = static::getUniversalMorphType($throughParentModel, $firstKey);

        $secondMorphType = static::getUniversalMorphType($builder->getModel(), $secondKey);

        if ($firstMorphType === null && $secondMorphType === null) {
            return parent::newHasManyThrough($builder, $farParentModel, $throughParentModel, $firstKey, $secondKey, $localKey, $secondLocalKey);
        }

        return new UniversalMorphHasManyThrough($builder, $farParentModel, $throughParentModel, $firstKey, $secondKey, $localKey, $secondLocalKey, $firstMorphType, $secondMorphType);
    }

    /**
     * @template TRelatedModel of Model
     * @template TIntermediateModel of Model
     * @template TDeclaringModel of Model
     *
     * @param  Builder<TRelatedModel>  $builder
     * @param  TDeclaringModel  $farParentModel
     * @param  TIntermediateModel  $throughParentModel
     * @return HasOneThrough<TRelatedModel, TIntermediateModel, TDeclaringModel>
     */
    protected function newHasOneThrough(Builder $builder, Model $farParentModel, Model $throughParentModel, mixed $firstKey, mixed $secondKey, mixed $localKey, mixed $secondLocalKey): HasOneThrough
    {
        $firstMorphType = static::getUniversalMorphType($throughParentModel, $firstKey);

        $secondMorphType = static::getUniversalMorphType($builder->getModel(), $secondKey);

        if ($firstMorphType === null && $secondMorphType === null) {
            return parent::newHasOneThrough($builder, $farParentModel, $throughParentModel, $firstKey, $secondKey, $localKey, $secondLocalKey);
        }

        return new UniversalMorphHasOneThrough($builder, $farParentModel, $throughParentModel, $firstKey, $secondKey, $localKey, $secondLocalKey, $firstMorphType, $secondMorphType);
    }

    protected static function getUniversalMorphType(Model $model, string $keyName): ?string
    {
        if (Instance::traits($model)->doesntContain(__TRAIT__)) {
            return null;
        }

        /** @var null|string $morphName */
        $morphName = $model->getUniversalMorphName($keyName); /** @phpstan-ignore method.notFound */
        if ($morphName === null) {
            return null;
        }

        return MorphAttribute::type($morphName);
    }

    protected function initializeHasUniversalMorphs(): void
    {
        if (UniversalMorphsRepository::discovering()) {
            return;
        }

        $this->getUniversalMorphKeyNames() |> UniversalMorphCast::for(...) |> $this->mergeCasts(...);
    }
}
