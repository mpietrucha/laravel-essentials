<?php

namespace Mpietrucha\Laravel\Essentials\Favicon\Concerns;

use Mpietrucha\Laravel\Essentials\Validation\Rules\Domain;
use Mpietrucha\Support\Exceptions\RuntimeException;
use Mpietrucha\Support\Str;

trait HasDomain
{
    use Flushable;

    protected ?string $domain = null;

    public static function normalizeDomain(string $domain): string
    {
        $domain = Str::lower($domain);

        $domain = Str::chopStart($domain, 'http://');

        $domain = Str::chopStart($domain, 'https://');

        return Str::before(Str::chopStart($domain, 'www.'), Str::slash());
    }

    public function setDomain(string $domain): static
    {
        $this->domain = static::normalizeDomain($domain);

        return $this->flush();
    }

    public function getDomain(): string
    {
        if ($this->domain === null) {
            RuntimeException::throw('Domain is not set, call `%s::setDomain()` first', get_called_class());
        }

        return $this->domain;
    }

    public function domainIsValid(): bool
    {
        return $this->getDomain() |> Domain::compatible(...);
    }

    final public function domainIsInvalid(): bool
    {
        return ! $this->domainIsValid();
    }
}
