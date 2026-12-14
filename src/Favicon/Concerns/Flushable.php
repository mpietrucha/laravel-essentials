<?php

namespace Mpietrucha\Laravel\Essentials\Favicon\Concerns;

trait Flushable
{
    public function flush(): static
    {
        return $this;
    }
}
