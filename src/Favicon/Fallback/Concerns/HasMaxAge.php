<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon\Fallback\Concerns;

/**
 * @internal
 */
trait HasMaxAge
{
    protected ?int $maxAge = null;

    protected static ?int $defaultMaxAge = null;

    public static function setDefaultMaxAge(int $defaultMaxAge): void
    {
        static::$defaultMaxAge = $defaultMaxAge;
    }

    public static function getDefaultMaxAge(): int
    {
        if (static::$defaultMaxAge |> is_int(...)) {
            /** @var int */
            return static::$defaultMaxAge;
        }

        $defaultMaxAge = config('essentials.favicon.fallback.max_age');

        if (! is_int($defaultMaxAge)) {
            $defaultMaxAge = 0;
        }

        return static::$defaultMaxAge = $defaultMaxAge;
    }

    public function setMaxAge(int $maxAge): static
    {
        $this->maxAge = $maxAge;

        return $this;
    }

    public function getMaxAge(): int
    {
        $maxAge = $this->maxAge ?? static::getDefaultMaxAge();

        return max(0, $maxAge);
    }
}
