<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Relations;

/**
 * @template TRelatedModel of Model
 * @template TIntermediateModel of Model
 * @template TDeclaringModel of Model
 *
 * @extends HasManyThrough<TRelatedModel, TIntermediateModel, TDeclaringModel>
 */
class UniversalMorphHasManyThrough
{
    use HasUniversalMorphThroughs;

    /**
     * @param  Builder<TRelatedModel>  $builder
     * @param  TDeclaringModel  $farParentModel
     * @param  TIntermediateModel  $throughParentModel
     */
    public function __construct(Builder $builder, Model $farParentModel, Model $throughParentModel, string $firstKey, string $secondKey, string $localKey, string $secondLocalKey, protected ?string $firstMorphType = null, protected ?string $secondMorphType = null)
    {
        parent::__construct($builder, $farParentModel, $throughParentModel, $firstKey, $secondKey, $localKey, $secondLocalKey);
    }

    /**
     * @return UniversalMorphHasOneThrough<TRelatedModel, TIntermediateModel, TDeclaringModel>
     */
    public function one(): UniversalMorphHasOneThrough
    {
        return UniversalMorphHasOneThrough::noConstraints(fn (): UniversalMorphHasOneThrough => new UniversalMorphHasOneThrough(
            tap($this->getQuery(), static fn (Builder $builder) => $builder->getQuery()->joins = []),
            $this->farParent,
            $this->throughParent,
            $this->getFirstKeyName(),
            $this->getForeignKeyName(),
            $this->getLocalKeyName(),
            $this->getSecondLocalKeyName(),
            $this->firstMorphType,
            $this->secondMorphType,
        ));
    }
}
