<?php

namespace Mpietrucha\Laravel\Essentials\DataTransferObject\Concerns;

use Illuminate\Support\Fluent;
use Mpietrucha\Laravel\Essentials\DataTransferObject;
use Mpietrucha\Support\Exceptions\RuntimeException;
use Throwable;

/**
 * @phpstan-require-extends DataTransferObject
 */
trait Buildable
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): static
    {
        return fluent($data) |> static::fromFluent(...);
    }

    /**
     * @param  Fluent<string, mixed>  $data
     */
    abstract public static function fromFluent(Fluent $data): static;

    public static function build(mixed ...$arguments): static
    {
        try {
            return static::make(...$arguments);
        } catch (Throwable $throwable) {
            RuntimeException::usePrevious($throwable);

            RuntimeException::throw('Failed to build DataTransferObject from given arguments');
        }
    }
}
