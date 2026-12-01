<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Eloquent\Relations;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Mpietrucha\Laravel\Essentials\Eloquent\Relations\Concerns\HasUniversalMorphThroughs;

/**
 * @template TRelatedModel of Model
 * @template TIntermediateModel of Model
 * @template TDeclaringModel of Model
 *
 * @extends HasOneThrough<TRelatedModel, TIntermediateModel, TDeclaringModel>
 */
class UniversalMorphHasOneThrough extends HasOneThrough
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
}
