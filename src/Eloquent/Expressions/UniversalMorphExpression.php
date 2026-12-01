<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Expressions;

use Illuminate\Contracts\Database\Query\ConditionExpression;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Grammars\Grammar;
use Illuminate\Database\Query\Grammars\MySqlGrammar;
use Illuminate\Database\Query\Grammars\PostgresGrammar;
use Illuminate\Database\Query\Grammars\SqlServerGrammar;
use Mpietrucha\Support\Arr;
use Mpietrucha\Support\Concerns\Makeable;
use Mpietrucha\Support\Instance;

class UniversalMorphExpression implements ConditionExpression
{
    use Makeable;

    public function __construct(protected Model $ownerModel, protected string $ownerKey, protected string $foreignKey, protected string $morphType)
    {
    }

    /**
     * @param  array<mixed>  $where
     */
    public function shouldApply(array $where): bool
    {
        if (Arr::get($where, 'type') !== 'Column') {
            return false;
        }

        $columns = Arr::only($where, ['first', 'second']) |> array_values(...);

        if (! in_array($this->ownerKey, $columns, true)) {
            return false;
        }

        return in_array($this->foreignKey, $columns, true);
    }

    public function getValue(Grammar $grammar): string
    {
        $ownerKey = $this->ownerKey |> $grammar->wrap(...);

        $foreignKey = $this->foreignKey |> $grammar->wrap(...);

        return sprintf(
            '(cast(%s as %s) = %s and %s = %s)',
            $ownerKey,
            $this->getOwnerKeyCastType($grammar),
            $foreignKey,
            $this->getTypedForeignKey($foreignKey, $grammar),
            $ownerKey,
        );
    }

    protected function getTypedForeignKey(string $foreignKey, Grammar $grammar): string
    {
        $foreignKeyCastType = $this->getForeignKeyCastType($grammar);

        if ($foreignKeyCastType === null) {
            return $foreignKey;
        }

        $morphType = $this->morphType |> $grammar->wrap(...);

        $morphClass = $this->ownerModel->getMorphClass() |> $grammar->escape(...);

        return sprintf(
            'case when %s = %s then cast(%s as %s) end',
            $morphType,
            $morphClass,
            $foreignKey,
            $foreignKeyCastType,
        );
    }

    protected function getOwnerKeyCastType(Grammar $grammar): string
    {
        return match (true) {
            $grammar instanceof PostgresGrammar => 'varchar',
            $grammar instanceof MySqlGrammar => 'char',
            $grammar instanceof SqlServerGrammar => 'nvarchar(36)',
            default => 'text',
        };
    }

    protected function getForeignKeyCastType(Grammar $grammar): ?string
    {
        if ($grammar instanceof SqlServerGrammar === $isPostgresGrammar = $grammar instanceof PostgresGrammar) {
            return null;
        }

        if (in_array($this->ownerModel->getKeyType(), ['int', 'integer'])) {
            return 'bigint';
        }

        $ownerModelTraits = $this->ownerModel |> Instance::traits(...);

        return match (true) {
            $ownerModelTraits->contains(HasUlids::class) => $isPostgresGrammar ? 'char(26)' : 'nchar(26)',
            $ownerModelTraits->contains(HasUuids::class) => $isPostgresGrammar ? 'uuid' : 'uniqueidentifier',
            default => null,
        };
    }
}
