<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Money;

use Brick\Math\RoundingMode;
use Brick\Money\Context;
use Brick\Money\Money;
use Mpietrucha\Support\Exceptions\InvalidArgumentException;
use Throwable;

abstract class MoneyFactory
{
    public static function getDefaultRoundingMode(): RoundingMode
    {
        return RoundingMode::HalfUp;
    }

    public static function from(mixed $money, mixed $currency = null, ?Context $context = null, ?RoundingMode $roundingMode = null): Money
    {
        if ($money instanceof Money) {
            return $money;
        }

        $currency = CurrencyFactory::from($currency);

        $roundingMode ??= static::getDefaultRoundingMode();

        return match (true) {
            is_string($money),
            is_float($money) => Money::of((string) $money, $currency, $context, $roundingMode),
            is_int($money) => Money::ofMinor($money, $currency, $context, $roundingMode),
            default => InvalidArgumentException::throw('Unexpected money of type `%s`', get_debug_type($money))
        };
    }

    public static function tryFrom(mixed $money, mixed $currency = null, ?Context $context = null, ?RoundingMode $roundingMode = null): ?Money
    {
        try {
            return static::from($money, $currency, $context, $roundingMode);
        } catch (Throwable) {
            return null;
        }
    }
}
