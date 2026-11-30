<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;

class HasUniversalMorphs extends Model
{
    use Mpietrucha\Laravel\Essentials\Eloquent\Models\Concerns\HasUniversalMorphs;
}
