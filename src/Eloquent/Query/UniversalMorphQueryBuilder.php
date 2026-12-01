<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Query;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Query\Builder;
use Mpietrucha\Laravel\Essentials\Eloquent\Models\Concerns\HasUniversalMorphs;
use Mpietrucha\Laravel\Essentials\Eloquent\Qualifiers\ColumnQualifier;
use Mpietrucha\Laravel\Essentials\Eloquent\UniversalMorph\Casts\UniversalMorphCast;
use Mpietrucha\Support\Concerns\Makeable;

/**
 * @phpstan-import-type ModelUniversalMorphKeyNames from HasUniversalMorphs
 */
class UniversalMorphQueryBuilder extends Builder
{
    use Makeable;

    /**
     * @var ModelUniversalMorphKeyNames
     */
    protected array $universalMorphKeyNames = [];

    /**
     * @param  ModelUniversalMorphKeyNames  $universalMorphKeyNames
     */
    public function withUniversalMorphKeyNames(array $universalMorphKeyNames): static
    {
        $this->universalMorphKeyNames = $universalMorphKeyNames;

        return $this;
    }

    public function newQuery(): static
    {
        /** @var static $query */
        $query = parent::newQuery();

        return $this->universalMorphKeyNames |> $query->withUniversalMorphKeyNames(...);
    }

    public function where(mixed $column, mixed $operator = null, mixed $value = null, mixed $boolean = 'and'): static
    {
        if (! $this->isUniversalMorphKeyName($column)) {
            /** @phpstan-ignore argument.type */
            return parent::where(...func_get_args());
        }

        /** @phpstan-ignore-next-line */
        [$value, $operator] = $this->prepareValueAndOperator($value, $operator, func_num_args() === 2);

        $value = UniversalMorphCast::getValue($value);

        return parent::where($column, $operator, $value, $boolean);
    }

    public function whereIn(mixed $column, mixed $values, mixed $boolean = 'and', mixed $not = false): static
    {
        if ($values instanceof Arrayable) {
            $values = $values->toArray();
        }

        $values = match (false) {
            $this->isUniversalMorphKeyName($column),
            is_array($values) => $values,
            default => UniversalMorphCast::getValues($values),
        };

        return parent::whereIn($column, $values, $boolean, $not);
    }

    protected function isUniversalMorphKeyName(mixed $column): bool
    {
        if (! is_string($column)) {
            return false;
        }

        $keyName = ColumnQualifier::column($column);

        return in_array($keyName, $this->universalMorphKeyNames);
    }
}
