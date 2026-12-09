<?php

namespace Mpietrucha\Laravel\Essentials\Sheets;

use Mpietrucha\Support\Concerns\Compatible;
use Mpietrucha\Support\Exceptions\InvalidArgumentException;
use Mpietrucha\Support\Str;

/**
 * @phpstan-import-type RowValues from Sheet
 */
abstract class Range
{
    use Compatible;

    public static function separator(): string
    {
        /** @var non-empty-string */
        return Str::colon();
    }

    public static function compatible(string $range): bool
    {
        $elements = static::separator() |> Str::of($range)->explode(...);

        if ($elements->count() > 2) {
            return false;
        }

        return $elements->every(static function (string $element): bool {
            if (Column::compatible($element)) {
                return true;
            }

            if (Row::compatible($element)) {
                return true;
            }

            return Cell::compatible($element);
        });
    }

    public static function build(string $range, ?string $end = null, ?string $sheetName = null): string
    {
        if (is_string($end)) {
            $range .= static::separator() . $end;
        }

        static::ensureRangeIsCompatible($range);

        if ($sheetName === null) {
            return $range;
        }

        return static::qualify($range, $sheetName);
    }

    public static function qualify(string $range, string $sheetName): string
    {
        $quote = Str::quote();

        $sheetName = Str::replace($quote, $quote . $quote, $sheetName);

        return sprintf('%s%s%s!%s', $quote, $sheetName, $quote, $range);
    }

    public static function start(string $range): string
    {
        static::ensureRangeIsCompatible($range);

        return Str::before($range, static::separator());
    }

    public static function end(string $range): string
    {
        static::ensureRangeIsCompatible($range);

        return Str::afterLast($range, static::separator());
    }

    /**
     * @param  RowValues  $row
     */
    public static function fromRow(array $row, int $rowNumber, string $firstColumn, ?string $sheetName = null): string
    {
        $start = Cell::build($firstColumn, $rowNumber);

        $end = Cell::build(
            Column::toNumber($firstColumn) + count($row) - 1 |> Column::fromNumber(...),
            $rowNumber,
        );

        return static::build($start, $end, $sheetName);
    }

    protected static function ensureRangeIsCompatible(string $range): void
    {
        if (static::compatible($range)) {
            return;
        }

        InvalidArgumentException::throw('Invalid range `%s`', $range);
    }
}
