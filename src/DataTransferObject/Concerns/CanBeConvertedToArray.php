<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\DataTransferObject\Concerns;

use Illuminate\Support\Collection;
use Mpietrucha\Laravel\Essentials\DataTransferObject;
use Mpietrucha\Support\Arr;
use Mpietrucha\Support\Reflection;
use Mpietrucha\Support\Str;
use ReflectionProperty;

/**
 * @phpstan-require-extends DataTransferObject
 *
 * @phpstan-type ConvertedToArray array<string, mixed>
 * @phpstan-type ReflectionProperties array<int, ReflectionProperty>
 */
trait CanBeConvertedToArray
{
    /**
     * @return ConvertedToArray
     */
    public function toArray(): array
    {
        return $this->convertToArray(...) |> once(...);
    }

    /**
     * @return ConvertedToArray
     */
    protected function convertToArray(): array
    {
        $properties = static::getReflectionProperties();

        /** @var ConvertedToArray */
        return Collection::make($properties)->mapWithKeys(fn (ReflectionProperty $property): array => [
            $property->getName() |> Str::snake(...) => $property->getValue($this),
        ])->all();
    }

    /**
     * @return array<int, ReflectionProperty>
     */
    protected static function getReflectionProperties(): array
    {
        /** @var array<string, ReflectionProperties> $cache */
        static $cache = [];

        /** @var null|ReflectionProperties $properties */
        $properties = Arr::get($cache, $dto = get_called_class());

        if (is_array($properties)) {
            return $properties;
        }

        $properties = Reflection::make($dto)->getProperties(ReflectionProperty::IS_PUBLIC);

        Arr::set($cache, $dto, $properties);

        return $properties;
    }
}
