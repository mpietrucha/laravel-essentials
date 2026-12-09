<?php

namespace Mpietrucha\Laravel\Essentials\Sheets;

use Mpietrucha\Support\Arr;
use Mpietrucha\Support\Concerns\Compatible;
use Mpietrucha\Support\Exceptions\InvalidArgumentException;
use Mpietrucha\Support\Str;

abstract class Cell
{
    use Compatible;

    public static function compatible(string $cell): bool
    {
        [$column, $row] = static::elements($cell);

        return Column::compatible($column) && Row::compatible($row);
    }

    public static function build(string $column, int $row): string
    {
        static::ensureCellIsCompatible($cell = $column . $row);

        return $cell;
    }

    public static function column(string $cell): string
    {
        static::ensureCellIsCompatible($cell);

        /** @var string */
        return static::elements($cell) |> Arr::first(...);
    }

    public static function row(string $cell): int
    {
        static::ensureCellIsCompatible($cell);

        $row = static::elements($cell) |> Arr::last(...);

        return (int) $row;
    }

    /**
     * @return array{string, string}
     */
    protected static function elements(string $cell): array
    {
        $row = Str::after($cell, $column = Str::rtrim($cell, '0..9'));

        return [$column, $row];
    }

    protected static function ensureCellIsCompatible(string $cell): void
    {
        if (static::compatible($cell)) {
            return;
        }

        InvalidArgumentException::throw('Invalid cell `%s`', $cell);
    }
}
