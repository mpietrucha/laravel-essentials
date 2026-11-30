<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Query;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Query\Builder;
use Mpietrucha\Laravel\Essentials\Eloquent\Qualifiers\ColumnQualifier;
use Mpietrucha\Support\Arr;
use Mpietrucha\Support\Concerns\Makeable;

class UniversalMorphQueryBuilder extends Builder
{
    use Makeable;

    /**
     * @var list<string>
     */
    protected array $universalMorphKeys = [];

    public static function normalizeUniversalMorphKey(mixed $key): mixed
    {
        if (! is_int($key)) {
            return $key;
        }

        return (string) $key;
    }

    /**
     * @param  array<mixed>  $keys
     * @return array<mixed>
     */
    public static function normalizeUniversalMorphKeys(array $keys): array
    {
        return Arr::map($keys, static::normalizeUniversalMorphKey(...));
    }

    /**
     * @param  list<string>  $universalMorphKeys
     */
    public function withUniversalMorphKeys(array $universalMorphKeys): static
    {
        $this->universalMorphKeys = $universalMorphKeys;

        return $this;
    }

    public function newQuery(): static
    {
        /** @var static $query */
        $query = parent::newQuery();

        return $this->universalMorphKeys |> $query->withUniversalMorphKeys(...);
    }

    public function where(mixed $column, mixed $operator = null, mixed $value = null, mixed $boolean = 'and'): static
    {
        if (! $this->isUniversalMorphKey($column)) {
            /** @phpstan-ignore argument.type */
            return parent::where(...func_get_args());
        }

        /** @phpstan-ignore-next-line */
        [$value, $operator] = $this->prepareValueAndOperator($value, $operator, func_num_args() === 2);

        $value = static::normalizeUniversalMorphKey($value);

        return parent::where($column, $operator, $value, $boolean);
    }

    public function whereIn(mixed $column, mixed $values, mixed $boolean = 'and', mixed $not = false): static
    {
        if ($values instanceof Arrayable) {
            $values = $values->toArray();
        }

        $values = match (false) {
            $this->isUniversalMorphKey($column),
            is_array($values) => $values,
            default => static::normalizeUniversalMorphKeys($values),
        };

        return parent::whereIn($column, $values, $boolean, $not);
    }

    protected function isUniversalMorphKey(mixed $column): bool
    {
        if (! is_string($column)) {
            return false;
        }

        $column = ColumnQualifier::column($column);

        return in_array($column, $this->universalMorphKeys);
    }
}
