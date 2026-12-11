<?php

namespace Mpietrucha\Laravel\Essentials\Sheets;

use Google\Client as GoogleClient;
use Google\Service\Sheets;
use Google\Service\Sheets\BatchUpdateSpreadsheetRequest;
use Google\Service\Sheets\BatchUpdateValuesRequest;
use Google\Service\Sheets\GridProperties;
use Google\Service\Sheets\Request;
use Google\Service\Sheets\Resource\Spreadsheets;
use Google\Service\Sheets\Resource\SpreadsheetsValues;
use Google\Service\Sheets\Sheet as GoogleSheet;
use Google\Service\Sheets\SheetProperties;
use Google\Service\Sheets\ValueRange;
use GuzzleHttp\Client;
use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;
use Mpietrucha\Laravel\Essentials\Sheets\Enums\Dimension;
use Mpietrucha\Laravel\Essentials\Sheets\Enums\ValueInputOption;
use Mpietrucha\Laravel\Essentials\Sheets\Enums\ValueRenderOption;
use Mpietrucha\Support\Arr;
use Mpietrucha\Support\Concerns\Makeable;
use Mpietrucha\Support\Exceptions\RuntimeException;
use Revolution\Google\Sheets\Facades\Sheets as SheetsFacade;

/**
 * @phpstan-type CellValue string|int|float|bool
 * @phpstan-type Values list<list<CellValue>>
 * @phpstan-type RowValues array<array-key, CellValue>
 * @phpstan-type RowCollection Collection<int, RowValues>
 * @phpstan-type DimensionNumberCollection Collection<array-key, int>
 * @phpstan-type DimensionRange array{int, int}
 * @phpstan-type DimensionRangeCollection Collection<array-key, DimensionRange>
 */
class Sheet
{
    use Makeable;

    protected ?int $firstColumnNumber = null;

    protected ?Sheets $sheets = null;

    protected ?SheetProperties $sheetProperties = null;

    public function __construct(protected int $sheetId, protected string $spreadsheetId, protected ?string $firstColumn = null)
    {
    }

    public function setSheets(Sheets $sheets): static
    {
        $this->sheets = $sheets;

        return $this->flush();
    }

    public function getSheetId(): int
    {
        return $this->sheetId;
    }

    public function getSpreadsheetId(): string
    {
        return $this->spreadsheetId;
    }

    public function getFirstColumn(): string
    {
        return $this->firstColumn ?? Column::first();
    }

    public function getFirstColumnNumber(): int
    {
        if ($firstColumnNumber = $this->firstColumnNumber) {
            return $firstColumnNumber;
        }

        return $this->firstColumnNumber = $this->getFirstColumn() |> Column::toNumber(...);
    }

    public function getSheets(): Sheets
    {
        if ($this->sheets instanceof Sheets) {
            return $this->sheets;
        }

        $client = clone SheetsFacade::getService()->getClient();

        static::buildHttpClient($client) |> $client->setHttpClient(...);

        return $this->sheets = new Sheets($client);
    }

    public function getSpreadsheets(): Spreadsheets
    {
        /** @var Spreadsheets */
        return $this->getSheets()->spreadsheets;
    }

    public function getSpreadsheetsValues(): SpreadsheetsValues
    {
        /** @var SpreadsheetsValues */
        return $this->getSheets()->spreadsheets_values;
    }

    public function getSheetProperties(): SheetProperties
    {
        if ($this->sheetProperties instanceof SheetProperties) {
            return $this->sheetProperties;
        }

        $sheets = $this->getSpreadsheets()->get($this->getSpreadsheetId(), [
            'fields' => 'sheets(properties)',
        ])->getSheets() |> Collection::make(...);

        $sheetId = $this->getSheetId();

        $sheetProperties = $sheets->map(static function (GoogleSheet $sheet) use ($sheetId): ?SheetProperties {
            $sheetProperties = $sheet->getProperties();

            return $sheetProperties->getSheetId() === $sheetId ? $sheetProperties : null;
        })->filter()->first();

        return $this->sheetProperties = $sheetProperties ?? RuntimeException::throw('Sheet `%d` does not exist', $sheetId);
    }

    public function getGridProperties(): GridProperties
    {
        return $this->getSheetProperties()->getGridProperties();
    }

    public function getSheetName(): string
    {
        return $this->getSheetProperties()->getTitle();
    }

    public function getRowCount(): int
    {
        return $this->getGridProperties()->getRowCount();
    }

    public function getColumnCount(): int
    {
        return $this->getGridProperties()->getColumnCount();
    }

    public function flush(): static
    {
        $this->sheetProperties = null;

        return $this;
    }

    public function qualifyRange(string $range): string
    {
        $sheetName = $this->getSheetName();

        return Range::qualify($range, $sheetName);
    }

    /**
     * @return fluent-of<Values>
     */
    public function getValues(
        string $range,
        Dimension $dimension = Dimension::Rows,
        ValueRenderOption $valueRenderOption = ValueRenderOption::FormattedValue,
    ): Fluent {
        $range = $this->qualifyRange($range);

        $valueRange = $this->getSpreadsheetsValues()->get($this->getSpreadsheetId(), $range, [
            'majorDimension' => $dimension->value,
            'valueRenderOption' => $valueRenderOption->value,
        ]);

        /** @var Values|null $values */
        $values = $valueRange->getValues();

        return fluent($values);
    }

    /**
     * @param  RowCollection  $rows
     */
    public function writeRows(Collection $rows, ValueInputOption $valueInputOption = ValueInputOption::Raw): static
    {
        if ($rows->isEmpty()) {
            return $this;
        }

        $this->appendRows($rows->keys()->max() - $this->getRowCount());

        $lastColumnNumber = $this->getFirstColumnNumber() + $rows->max(count(...)) - 1;

        $this->appendColumns($lastColumnNumber - $this->getColumnCount());

        $valueRanges = $rows->map(function (array $row, int $rowNumber): ValueRange {
            $valueRange = new ValueRange;

            Range::fromRow(
                $row,
                $rowNumber,
                $this->getFirstColumn(),
                $this->getSheetName(),
            ) |> $valueRange->setRange(...);

            [array_values($row)] |> $valueRange->setValues(...);

            return $valueRange;
        })->values()->all();

        $batchUpdateValuesRequest = new BatchUpdateValuesRequest([
            'data' => $valueRanges,
            'valueInputOption' => $valueInputOption->value,
        ]);

        $this->getSpreadsheetsValues()->batchUpdate($this->getSpreadsheetId(), $batchUpdateValuesRequest);

        return $this;
    }

    public function appendRows(int $count): static
    {
        $rowCount = $this->getRowCount() + $this->appendDimension(Dimension::Rows, $count);

        $this->getGridProperties()->setRowCount($rowCount);

        return $this;
    }

    public function appendColumns(int $count): static
    {
        $columnCount = $this->getColumnCount() + $this->appendDimension(Dimension::Columns, $count);

        $this->getGridProperties()->setColumnCount($columnCount);

        return $this;
    }

    public function appendDimension(Dimension $dimension, int $count): int
    {
        if ($count < 1) {
            return 0;
        }

        $appendDimension = [
            'length' => $count,
            'sheetId' => $this->getSheetId(),
            'dimension' => $dimension->value,
        ];

        $this->batchUpdate(['appendDimension' => $appendDimension]);

        return $count;
    }

    /**
     * @param  DimensionNumberCollection  $rowNumbers
     */
    public function deleteRows(Collection $rowNumbers): static
    {
        $rowRanges = static::buildDimensionRanges($rowNumbers);

        $rowCount = $this->getRowCount() - $this->deleteDimension(Dimension::Rows, $rowRanges);

        $this->getGridProperties()->setRowCount($rowCount);

        return $this;
    }

    /**
     * @param  DimensionNumberCollection  $columnNumbers
     */
    public function deleteColumns(Collection $columnNumbers): static
    {
        $columnRanges = static::buildDimensionRanges($columnNumbers);

        $columnCount = $this->getColumnCount() - $this->deleteDimension(Dimension::Columns, $columnRanges);

        $this->getGridProperties()->setColumnCount($columnCount);

        return $this;
    }

    /**
     * @param  DimensionRangeCollection  $ranges
     */
    public function deleteDimension(Dimension $dimension, Collection $ranges): int
    {
        if ($ranges->isEmpty()) {
            return 0;
        }

        $requests = $ranges->map(function (array $range) use ($dimension): array {
            [$first, $last] = $range;

            $deleteDimensionRange = [
                'endIndex' => $last,
                'startIndex' => $first - 1,
                'dimension' => $dimension->value,
                'sheetId' => $this->getSheetId(),
            ];

            return ['deleteDimension' => ['range' => $deleteDimensionRange]];
        })->values();

        $requests = $requests->sortByDesc($startIndexKey = 'deleteDimension.range.startIndex');

        $this->batchUpdate(...$requests);

        return $requests->sum(static function (array $request) use ($startIndexKey): int {
            $startIndex = Arr::integer($request, $startIndexKey);

            $endIndex = Arr::integer($request, 'deleteDimension.range.endIndex');

            return $endIndex - $startIndex;
        });
    }

    /**
     * @param  array<mixed>  $requests
     */
    protected function batchUpdate(array ...$requests): void
    {
        $requests = Collection::make($requests)->map(static function (array $request): Request {
            return new Request($request);
        })->all();

        $batchUpdateSpreadsheetRequest = new BatchUpdateSpreadsheetRequest([
            'requests' => $requests,
        ]);

        $this->getSpreadsheets()->batchUpdate($this->getSpreadsheetId(), $batchUpdateSpreadsheetRequest);
    }

    protected static function buildHttpClient(GoogleClient $client): Client
    {
        /** @var string $basePath */
        $basePath = $client->getConfig('base_path');

        return new Client([
            'base_uri' => $basePath,
            'http_errors' => false,
            'decode_content' => 'gzip',
        ]);
    }

    /**
     * @param  DimensionNumberCollection  $numbers
     * @return DimensionRangeCollection
     */
    protected static function buildDimensionRanges(Collection $numbers): Collection
    {
        $numbers = $numbers->unique()->sort()->values();

        $numberGroups = $numbers->groupBy(static fn (int $number, int $index): int => $number - $index);

        /** @var DimensionRangeCollection */
        return $numberGroups->map(static fn (Collection $numberGroup): array => [
            $numberGroup->first(),
            $numberGroup->last(),
        ])->values();
    }
}
