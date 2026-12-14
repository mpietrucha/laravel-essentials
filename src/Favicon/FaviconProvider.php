<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon;

use Mpietrucha\Laravel\Essentials\Favicon;
use Mpietrucha\Laravel\Essentials\Favicon\Contracts\FaviconProviderInterface;
use Mpietrucha\Support\Concerns\Makeable;
use Mpietrucha\Support\Instance;
use Mpietrucha\Support\Str;

abstract class FaviconProvider implements FaviconProviderInterface
{
    use Makeable;

    protected ?string $name = null;

    public static function getFavicon(string $domain): Favicon
    {
        $faviconProvider = static::make();

        return Favicon::for($domain)->setFaviconProvider($faviconProvider);
    }

    public function getName(): string
    {
        if ($name = $this->name) {
            return $name;
        }

        return $this->name = Instance::name($this) |> Str::kebab(...);
    }
}
