<?php

namespace Mpietrucha\Laravel\Essentials\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Hashing\Hasher;
use Mpietrucha\Support\Exceptions\InvalidArgumentException;

class CachedEloquentUserProvider extends EloquentUserProvider
{
    public function __construct(Hasher $hasher, string $model)
    {
        parent::__construct($hasher, $model);

        $this->flushCache(...) |> $model::updated(...);
        $this->flushCache(...) |> $model::deleted(...);
    }

    #[\Override]
    public function retrieveById(mixed $identifier): ?Authenticatable
    {
        $cacheKey = $this->getCacheKey($identifier);

        $cacheTtl = $this->getCacheTtl();

        return cache()->remember($cacheKey, $cacheTtl, fn () => parent::retrieveById($identifier));
    }

    protected function getCacheKey(mixed $identifier): string
    {
        if (! is_scalar($identifier)) {
            InvalidArgumentException::throw('Auth identifier must be a scalar value');
        }

        return sprintf('essentials:auth:providers:users:%s', $identifier);
    }

    protected function getCacheTtl(): int
    {
        return config()->integer('auth.providers.users.cache.ttl', 60 * 60 * 24);
    }

    protected function flushCache(Authenticatable $authenticatable): void
    {
        $authenticatable->getAuthIdentifier() |> $this->getCacheKey(...) |> cache()->forget(...);
    }
}
