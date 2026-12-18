<?php

namespace Mpietrucha\Laravel\Essentials\Favicon\Concerns;

/**
 * @internal
 */
trait Flushable
{
    public function flush(): static
    {
        return $this;
    }
}
