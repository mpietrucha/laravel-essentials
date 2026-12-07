<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Sheets;

use Mpietrucha\Laravel\Essentials\Qualifier;
use Mpietrucha\Support\Exception\InvalidArgumentException;
use Mpietrucha\Support\Str;

abstract class Cell extends Qualifier
{
    public static function indicator(): string
    {
        return Str::none();
    }

    public static function build(string $column, null|int|string $row = null): string
    {
        if (is_int($row)) {
            $row = (string) $row;
        }

        return parent::build($column, $row);
    }

    public static function column(string $cell): string
    {
        $column = static::prefix($cell);

        if (is_string($column)) {
            return $column;
        }

        InvalidArgumentException::throw('Invalid cell `%s`', $cell);
    }

    public static function row(string $cell): string
    {
        return static::suffix($cell);
    }
}
