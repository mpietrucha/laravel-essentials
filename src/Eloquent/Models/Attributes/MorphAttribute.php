<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Eloquent\Models\Attributes;

abstract class MorphAttribute
{
    public static function id(string $name): string
    {
        return sprintf('%s_id', $name);
    }

    public static function type(string $name): string
    {
        return sprintf('%s_type', $name);
    }
}
