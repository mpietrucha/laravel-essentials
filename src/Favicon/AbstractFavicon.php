<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon;

use Mpietrucha\Laravel\Essentials\Favicon\Concerns\HasContent;
use Mpietrucha\Laravel\Essentials\Favicon\Concerns\HasSize;
use Mpietrucha\Laravel\Essentials\Favicon\Contracts\FaviconInterface;
use Mpietrucha\Support\Concerns\Cloneable;
use Mpietrucha\Support\Concerns\Makeable;

abstract class AbstractFavicon implements FaviconInterface
{
    use Cloneable;
    use HasContent;
    use HasSize;
    use Makeable;

    public function flush(): static
    {
        $this->flushHasSize();

        return $this;
    }
}
