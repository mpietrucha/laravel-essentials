<?php

namespace Mpietrucha\Laravel\Essentials\Favicon\Concerns;

/**
 * @internal
 */
trait HasTtl
{
    protected ?int $ttl = null;

    protected static ?int $defaultTtl = null;

    public static function setDefaultTtl(int $defaultTtl): void
    {
        static::$defaultTtl = $defaultTtl;
    }

    public static function getDefaultTtl(): int
    {
        if (static::$defaultTtl |> is_int(...)) {
            /** @var int */
            return static::$defaultTtl;
        }

        $defaultTtl = config('essentials.favicon.ttl');

        if (! is_int($defaultTtl)) {
            $defaultTtl = 0;
        }

        return static::$defaultTtl = $defaultTtl;
    }

    public function setTtl(int $ttl): static
    {
        $this->ttl = $ttl;

        return $this;
    }

    public function getTtl(): int
    {
        $ttl = $this->ttl ?? static::getDefaultTtl();

        return max(0, $ttl);
    }
}
