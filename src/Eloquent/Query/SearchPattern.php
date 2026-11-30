<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Eloquent\Query;

abstract class SearchPattern
{
    public static function contains(string $search): string
    {
        return sprintf('%%%s%%', $search);
    }

    public static function startsWith(string $search): string
    {
        return sprintf('%%%s', $search);
    }

    public static function endsWith(string $search): string
    {
        return sprintf('%s%%', $search);
    }
}
