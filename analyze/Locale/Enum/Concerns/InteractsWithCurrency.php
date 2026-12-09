<?php

declare(strict_types=1);

use Mpietrucha\Laravel\Essentials\Locale\Enum\Contracts\CurrencyInterface;

enum InteractsWithCurrency: string implements CurrencyInterface
{
    use Mpietrucha\Laravel\Essentials\Locale\Enum\Concerns\InteractsWithCurrency;
}
