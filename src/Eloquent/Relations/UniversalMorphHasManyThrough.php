<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Relations;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Mpietrucha\Laravel\Essentials\Eloquent\Relations\Concerns\HasUniversalMorphThroughs;

/**
 * @template TRelatedModel of Model
 * @template TIntermediateModel of Model
 * @template TDeclaringModel of Model
 *
 * @extends HasManyThrough<TRelatedModel, TIntermediateModel, TDeclaringModel>
 */
class UniversalMorphHasManyThrough extends HasManyThrough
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
            $this->getBuilderWithoutJoins(),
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

    /**
     * @return Builder<TRelatedModel>
     */
    protected function getBuilderWithoutJoins(): Builder
    {
        $builder = $this->getQuery();

        $builder->getQuery()->joins = [];

        return $builder;
    }
}
