<?php

namespace Mpietrucha\Laravel\Essentials\Sheets;

use Mpietrucha\Support\Arr;
use Mpietrucha\Support\Concerns\Compatible;
use Mpietrucha\Support\Exception\InvalidArgumentException;
use Mpietrucha\Support\Str;

abstract class Column
{
    use Compatible;

    public static function compatible(string $column): bool
    {
        return ctype_upper($column);
    }

    public static function fromNumber(int $number): string
    {
        if ($number < 1) {
            InvalidArgumentException::throw('Column number must be greater than zero');
        }

        $column = Str::none();

        $letters = range('A', 'Z');

        while ($number > 0) {
            $remainder = ($number - 1) % 26;

            $number = intdiv($number - 1, 26);

            $column = Arr::string($letters, $remainder) . $column;
        }

        return $column;
    }

    public static function toNumber(string $column): int
    {
        if (static::incompatible($column)) {
            InvalidArgumentException::throw('Invalid column `%s`', $column);
        }

        $letters = Str::of($column)->split(1);

        $letterNumbers = range('A', 'Z') |> array_flip(...);

        return $letters->reduce(static function (int $columnNumber, string $letter) use ($letterNumbers): int {
            $letterNumber = Arr::integer($letterNumbers, $letter);

            $letterNumber++;

            return $columnNumber * 26 + $letterNumber;
        }, 0);
    }
}
