<?php

namespace Mpietrucha\Laravel\Essentials\Eloquent\Expressions;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Grammar;
use Illuminate\Database\Query\Grammars\MySqlGrammar;
use Illuminate\Database\Query\Grammars\PostgresGrammar;
use Illuminate\Database\Query\Grammars\SqlServerGrammar;
use Mpietrucha\Support\Concerns\Makeable;

class UniversalMorphOwnerKeyExpression implements Expression
{
    use Makeable;

    public function __construct(protected string $column)
    {
    }

    public function getValue(Grammar $grammar): string
    {
        $column = $this->column |> $grammar->wrap(...);

        $type = match (true) {
            $grammar instanceof PostgresGrammar => 'varchar',
            $grammar instanceof MySqlGrammar => 'char',
            $grammar instanceof SqlServerGrammar => 'nvarchar(36)',
            default => 'text',
        };

        return sprintf('cast(%s as %s)', $column, $type);
    }
}
