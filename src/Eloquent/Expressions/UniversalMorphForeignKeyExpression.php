<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Expressions;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Grammar;
use Illuminate\Database\Query\Grammars\PostgresGrammar;
use Illuminate\Database\Query\Grammars\SqlServerGrammar;
use Mpietrucha\Support\Concerns\Makeable;
use Mpietrucha\Support\Instance;

class UniversalMorphForeignKeyExpression implements Expression
{
    use Makeable;

    public function __construct(protected string $foreignKey, protected string $morphType, protected Model $model)
    {
    }

    public function getValue(Grammar $grammar): string
    {
        $foreignKey = $this->foreignKey |> $grammar->wrap(...);

        $type = $this->getType($grammar);

        if ($type === null) {
            return $foreignKey;
        }

        $morphClass = $this->model->getMorphClass() |> $grammar->escape(...);

        $morphType = $this->morphType |> $grammar->wrap(...);

        return sprintf('case when %s = %s then cast(%s as %s) end', $morphType, $morphClass, $foreignKey, $type);
    }

    protected function getType(Grammar $grammar): ?string
    {
        if ($grammar instanceof SqlServerGrammar === $isPostgresGrammar = $grammar instanceof PostgresGrammar) {
            return null;
        }

        $modelKeyType = $this->model->getKeyType();

        if ($modelKeyType === 'int' || $modelKeyType === 'integer') {
            return 'bigint';
        }

        $modelTraits = $this->model |> Instance::traits(...);

        return match (true) {
            $modelTraits->contains(HasUlids::class) => $isPostgresGrammar ? 'char(26)' : 'nchar(26)',
            $modelTraits->contains(HasUuids::class) => $isPostgresGrammar ? 'uuid' : 'uniqueidentifier',
            default => null,
        };
    }
}
