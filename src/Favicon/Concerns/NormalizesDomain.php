<?php

namespace Mpietrucha\Laravel\Essentials\Favicon\Concerns;

use Mpietrucha\Support\Str;

trait NormalizesDomain
{
    public static function normalizeDomain(string $domain): string
    {
        $domain = Str::lower($domain);

        $domain = Str::chopStart($domain, 'http://');

        $domain = Str::chopStart($domain, 'https://');

        return Str::before(Str::chopStart($domain, 'www.'), Str::slash());
    }
}
