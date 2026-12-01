<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Eloquent\UniversalMorph\Relations;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Mpietrucha\Laravel\Essentials\Eloquent\Relations\Concerns\HasUniversalMorphs;

/**
 * @template TRelatedModel of Model
 * @template TDeclaringModel of Model
 *
 * @extends MorphMany<TRelatedModel, TDeclaringModel>
 */
class UniversalMorphMany extends MorphMany
{
    use HasUniversalMorphs;
}
