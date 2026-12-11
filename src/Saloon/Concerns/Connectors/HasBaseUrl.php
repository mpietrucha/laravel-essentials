<?php

namespace Mpietrucha\Laravel\Essentials\Saloon\Concerns\Connectors;

use Mpietrucha\Support\Exceptions\RuntimeException;
use Saloon\Http\Connector;

/**
 * @phpstan-require-extends Connector
 */
trait HasBaseUrl
{
    protected ?string $baseUrl = null;

    public function withBaseUrl(string $baseUrl): static
    {
        $this->baseUrl = $baseUrl;

        return $this;
    }

    public function resolveBaseUrl(): string
    {
        if ($this->baseUrl === null) {
            RuntimeException::throw('Base URL must be set or resolveBaseUrl() must be overridden');
        }

        return $this->baseUrl;
    }
}
