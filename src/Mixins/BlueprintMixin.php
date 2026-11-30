<?php

namespace Mpietrucha\Laravel\Essentials\Mixins;

use Illuminate\Database\Schema\Blueprint;
use Mpietrucha\Laravel\Essentials\Eloquent\Models\Attributes\MorphAttribute;

/**
 * @phpstan-require-extends Blueprint
 */
trait BlueprintMixin
{
    public function universalMorphs(string $name, ?string $index = null, bool $nullable = false): void
    {
        $type = MorphAttribute::type($name);
        $id = MorphAttribute::id($name);

        $this->string($type)->nullable($nullable);
        $this->string($id, 36)->nullable($nullable);

        $this->index([$type, $id], $index);
    }

    public function nullableUniversalMorphs(string $name, ?string $index = null): void
    {
        $this->universalMorphs($name, $index, true);
    }
}
