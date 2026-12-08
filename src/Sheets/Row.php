<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Sheets;

use Mpietrucha\Support\Concerns\Compatible;
use Mpietrucha\Support\Number;

abstract class Row
{
    use Compatible;

    public static function first(): int
    {
        return 1;
    }

    public static function compatible(string $row): bool
    {
        if (! ctype_digit($row)) {
            return false;
        }

        return Number::numericGreaterThanZero($row);
    }
}
