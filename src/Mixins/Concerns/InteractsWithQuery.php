<?php

namespace Mpietrucha\Laravel\Essentials\Mixins\Concerns;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Mpietrucha\Laravel\Essentials\Eloquent\Qualifiers\ColumnQualifier;
use Mpietrucha\Support\Str;

/**
 * @internal
 */
trait InteractsWithQuery
{
    public function updateColumn(string $column, mixed $value): int
    {
        $attributes = [
            $column => $value,
        ];

        return $this->update($attributes);
    }

    public function buildQualifiedColumn(string $column, ?string $table = null): string
    {
        if (Str::contains($column, Str::dot())) {
            return $column;
        }

        $table = match (true) {
            is_string($table) => $table,
            $this instanceof QueryBuilder,
            $this instanceof EloquentBuilder => $this->from,
            default => Str::none(),
        };

        if ($table instanceof Expression) {
            $table = $this->getGrammar() |> $table->getValue(...);
        }

        return ColumnQualifier::build(
            $column,
            Str::afterLast((string) $table, 'as') |> Str::trim(...) |> Str::nullWhenEmpty(...)
        );
    }
}
