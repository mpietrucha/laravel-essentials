<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Eloquent\UniversalMorph\Relations;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Mpietrucha\Laravel\Essentials\Eloquent\Relations\Concerns\HasUniversalMorphs;

/**
 * @template TRelatedModel of Model
 * @template TDeclaringModel of Model
 *
 * @extends MorphOne<TRelatedModel, TDeclaringModel>
 */
class UniversalMorphOne extends MorphOne
{
    use HasUniversalMorphs;
}
