<?php

namespace Mpietrucha\Laravel\Essentials\Sheets;

use Illuminate\Support\Collection;
use Mpietrucha\Laravel\Essentials\Sheets\Enums\Dimension;
use Mpietrucha\Laravel\Essentials\Sheets\Enums\ValueInputOption;
use Mpietrucha\Laravel\Essentials\Sheets\Enums\ValueRenderOption;
use Mpietrucha\Support\Arr;
use Mpietrucha\Support\Exception\InvalidArgumentException;

/**
 * @phpstan-import-type RowValues from Sheet
 *
 * @phpstan-type KeyCollection Collection<int, array-key>
 * @phpstan-type KeyedRowCollection Collection<array-key, RowValues>
 * @phpstan-type KeyRowNumberCollection Collection<array-key, int>
 * @phpstan-type ArrayKeyCollection Collection<array-key, array-key>
 */
class RecordSheet extends Sheet
{
    protected int $firstRowNumber = 1;

    protected ?string $keyColumn = null;

    protected ?int $keyColumnNumber = null;

    /**
     * @var null|KeyCollection
     */
    protected ?Collection $keys = null;

    public function setFirstRowNumber(int $firstRowNumber): static
    {
        $this->firstRowNumber = $firstRowNumber;

        return $this->flush();
    }

    public function setKeyColumn(int|string $keyColumn): static
    {
        $this->keyColumn = is_int($keyColumn) ? Column::fromNumber($keyColumn) : $keyColumn;

        return $this->flush();
    }

    public function getKeyColumn(): string
    {
        return $this->keyColumn ?? $this->getFirstColumn();
    }

    public function getKeyColumnNumber(): int
    {
        if ($keyColumnNumber = $this->keyColumnNumber) {
            return $keyColumnNumber;
        }

        return $this->keyColumnNumber = $this->getKeyColumn() |> Column::toNumber(...);
    }

    public function getFirstRowNumber(): int
    {
        return $this->firstRowNumber;
    }

    /**
     * @return KeyCollection
     */
    public function getKeys(): Collection
    {
        if ($this->keys instanceof Collection) {
            return $this->keys;
        }

        $keyColumn = $this->getKeyColumn();

        $range = Range::build(
            Cell::build($keyColumn, $this->getFirstRowNumber()),
            $keyColumn,
        );

        $keys = $this->getValues($range, Dimension::Columns, ValueRenderOption::UnformattedValue)->collect('0');

        return $this->keys = $keys->map(static function (mixed $key): string {
            /** @var scalar $key */
            return (string) $key;
        }) |> $this->numberKeys(...);
    }

    public function flush(): static
    {
        $this->keys = null;
        $this->keyColumnNumber = null;

        return parent::flush();
    }

    /**
     * @param  KeyedRowCollection  $keyedRows
     */
    public function upsertRows(Collection $keyedRows, ValueInputOption $valueInputOption = ValueInputOption::Raw): static
    {
        $keyRowNumbers = $this->assignRowNumbers($keyedRows);

        $rows = $keyedRows->mapWithKeys(function (array $row, int|string $key) use ($keyRowNumbers): array {
            /** @var int $rowNumber */
            $rowNumber = $keyRowNumbers->get($key);

            return [$rowNumber => $this->fillKeyColumn($row, $key)];
        });

        return $this->writeRows($rows, $valueInputOption);
    }

    /**
     * @param  ArrayKeyCollection  $expectedKeys
     */
    public function pruneRows(Collection $expectedKeys): static
    {
        $keys = $this->getKeys();

        $duplicates = $keys->duplicates();

        $staleRowNumbers = $keys->diff($expectedKeys)->union($duplicates)->keys();

        $this->deleteRows($staleRowNumbers);

        $this->keys = $keys->except($staleRowNumbers) |> $this->numberKeys(...);

        return $this;
    }

    /**
     * @param  RowValues  $row
     * @return RowValues
     */
    protected function fillKeyColumn(array $row, int|string $key): array
    {
        $keyIndex = $this->getKeyColumnNumber() - $this->getFirstColumnNumber();

        $row = array_values($row);

        if (Arr::exists($row, $keyIndex)) {
            Arr::set($row, $keyIndex, (string) $key);

            /** @var RowValues $row */
            return $row;
        }

        $keyColumn = $this->getKeyColumn();

        InvalidArgumentException::throw('Row of key `%s` has no key column `%s`', $key, $keyColumn);
    }

    /**
     * @param  KeyedRowCollection  $keyedRows
     * @return KeyRowNumberCollection
     */
    protected function assignRowNumbers(Collection $keyedRows): Collection
    {
        $keys = $keyedRows->keys();

        $existingKeys = $this->getKeys();

        $existingKeys = $keys->diff($existingKeys) |> $existingKeys->concat(...) |> $this->numberKeys(...);

        $this->keys = $existingKeys;

        return $existingKeys->reverse()->flip()->only($keys);
    }

    /**
     * @param  ArrayKeyCollection  $keys
     * @return KeyCollection
     */
    protected function numberKeys(Collection $keys): Collection
    {
        $firstRowNumber = $this->getFirstRowNumber();

        return $keys->values()->keyBy(static fn (mixed $key, int $index): int => $firstRowNumber + $index);
    }
}
