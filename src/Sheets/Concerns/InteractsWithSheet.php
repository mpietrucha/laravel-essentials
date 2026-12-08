<?php

namespace Mpietrucha\Laravel\Essentials\Sheets\Concerns;

use Mpietrucha\Laravel\Essentials\Sheets\Column;
use Mpietrucha\Laravel\Essentials\Sheets\Enums\ValueInputOption;
use Mpietrucha\Laravel\Essentials\Sheets\RecordSheet;
use Mpietrucha\Laravel\Essentials\Sheets\Row;
use Mpietrucha\Support\Forward\Concerns\Forwardable;

/**
 * @phpstan-import-type KeyedRowCollection from RecordSheet
 * @phpstan-import-type ArrayKeyCollection from RecordSheet
 *
 * @mixin RecordSheet
 *
 * @method static setFirstRowNumber(int $firstRowNumber)
 * @method static setKeyColumn(string $keyColumn)
 * @method static flush()
 * @method static upsertRows(KeyedRowCollection $keyedRows, ValueInputOption $valueInputOption = ValueInputOption::Raw)
 * @method static pruneRows(ArrayKeyCollection $expectedKeys)
 */
trait InteractsWithSheet
{
    use Forwardable;

    protected ?RecordSheet $sheet = null;

    /**
     * @param  array<mixed>  $arguments
     */
    public function __call(string $method, array $arguments): mixed
    {
        $forward = $this->getSheet() |> static::forward(...);

        $forward->decorate($this);

        return $forward->eval($method, $arguments);
    }

    abstract public function getSheetId(): int;

    abstract public function getSpreadsheetId(): string;

    public function getFirstColumn(): string
    {
        return Column::first();
    }

    public function getKeyColumn(): string
    {
        return $this->getFirstColumn();
    }

    public function getFirstRowNumber(): int
    {
        return Row::first();
    }

    public function getSheet(): RecordSheet
    {
        if ($this->sheet instanceof RecordSheet) {
            return $this->sheet;
        }

        $firstColumn = $this->getFirstColumn();

        $sheet = RecordSheet::make($this->getSheetId(), $this->getSpreadsheetId(), $firstColumn);

        $this->getFirstRowNumber() |> $sheet->setFirstRowNumber(...);

        return $this->sheet = $this->getKeyColumn() |> $sheet->setKeyColumn(...);
    }
}
