<?php

namespace Mpietrucha\Laravel\Essentials\Sheets;

use Mpietrucha\Laravel\Essentials\Qualifier;
use Mpietrucha\Support\Exception\InvalidArgumentException;
use Mpietrucha\Support\Str;

/**
 * @phpstan-import-type Row from Sheet
 */
abstract class Range extends Qualifier
{
    public static function indicator(): string
    {
        return Str::colon();
    }

    public static function build(string $from, ?string $to = null, ?string $sheetName = null): string
    {
        $range = parent::build($from, $to);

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

    public static function from(string $range): string
    {
        $from = static::prefix($range);

        if (is_string($from)) {
            return $from;
        }

        InvalidArgumentException::throw('Invalid range `%s`', $range);
    }

    public function to(string $range): string
    {
        return static::suffix($range);
    }

    /**
     * @param  Row  $row
     */
    public static function fromRow(array $row, int $rowNumber, string $firstColumn, ?string $sheetName = null): string
    {
        $from = Cell::build($firstColumn, $rowNumber);

        $to = Cell::build(
            Column::toNumber($firstColumn) + count($row) - 1 |> Column::fromNumber(...),
            $rowNumber,
        );

        return static::build($from, $to, $sheetName);
    }
}
