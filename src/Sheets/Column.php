<?php

namespace Mpietrucha\Laravel\Essentials\Sheets;

use Illuminate\Support\Collection;
use Mpietrucha\Support\Arr;
use Mpietrucha\Support\Exception\InvalidArgumentException;
use Mpietrucha\Support\Str;

abstract class Column
{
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
        $columnLetters = str_split($column) |> Collection::make(...);

        if ($columnLetters->isEmpty()) {
            InvalidArgumentException::throw('Column cannot be empty');
        }

        $letterNumbers = range('A', 'Z') |> array_flip(...);

        return $columnLetters->reduce(static function (int $columnNumber, string $letter) use ($letterNumbers): int {
            $letterNumber = Arr::get($letterNumbers, $letter);

            if (is_int($letterNumber)) {
                return $columnNumber * 26 + $letterNumber + 1;
            }

            InvalidArgumentException::throw('Column must consist of uppercase letters only');
        }, 0);
    }
}
