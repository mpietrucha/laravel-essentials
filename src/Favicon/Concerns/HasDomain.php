<?php

namespace Mpietrucha\Laravel\Essentials\Favicon\Concerns;

use Mpietrucha\Support\Exceptions\RuntimeException;
use Mpietrucha\Support\Str;

/**
 * @internal
 */
trait HasDomain
{
    use Flushable;

    protected ?string $rawDomain = null;

    protected ?string $domain = null;

    public function setDomain(string $domain): static
    {
        $this->rawDomain = $domain;

        return $this->flush();
    }

    public function getDomain(): string
    {
        if ($this->rawDomain === null) {
            RuntimeException::throw('Domain is not set, call `%s::setDomain()` first', get_called_class());
        }

        if ($domain = $this->domain) {
            return $domain;
        }

        return $this->domain = $this->getNormalizedDomain();
    }

    protected function flushHasDomain(): void
    {
        $this->domain = null;
    }

    protected function getNormalizedDomain(): string
    {
        $domain = (string) $this->rawDomain |> Str::lower(...);

        $domain = Str::chopStart($domain, 'http://');

        $domain = Str::chopStart($domain, 'https://');

        return Str::before(Str::chopStart($domain, 'www.'), Str::slash());
    }
}
