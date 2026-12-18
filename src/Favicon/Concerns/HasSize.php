<?php

namespace Mpietrucha\Laravel\Essentials\Favicon\Concerns;

use Illuminate\Image\ImageException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Image;

/**
 * @internal
 *
 * @phpstan-type AllowedSizes array<mixed>
 * @phpstan-type AllowedSize int<1, max>
 */
trait HasSize
{
    use Flushable;

    /**
     * @var null|AllowedSizes
     */
    protected ?array $allowedSizes = null;

    protected ?int $rawSize = null;

    /**
     * @var null|AllowedSize
     */
    protected ?int $size = null;

    /**
     * @var null|AllowedSizes
     */
    protected static ?array $defaultAllowedSizes = null;

    protected static ?int $defaultSize = null;

    /**
     * @param  AllowedSizes  $defaultAllowedSizes
     */
    public static function setDefaultAllowedSizes(array $defaultAllowedSizes): void
    {
        static::$defaultAllowedSizes = $defaultAllowedSizes;
    }

    public static function setDefaultSize(int $defaultSize): void
    {
        static::$defaultSize = $defaultSize;
    }

    /**
     * @return AllowedSizes
     */
    public static function getDefaultAllowedSizes(): array
    {
        if (static::$defaultAllowedSizes |> is_array(...)) {
            /** @var AllowedSizes */
            return static::$defaultAllowedSizes;
        }

        $defaultAllowedSizes = config('essentials.favicon.sizes');

        if (! is_array($defaultAllowedSizes)) {
            $defaultAllowedSizes = [];
        }

        return static::$defaultAllowedSizes = $defaultAllowedSizes;
    }

    public static function getDefaultSize(): ?int
    {
        if (static::$defaultSize |> is_int(...)) {
            return static::$defaultSize;
        }

        $defaultAllowedSizes = static::getDefaultAllowedSizes();

        /** @phpstan-ignore argument.type */
        $defaultSize = filled($defaultAllowedSizes) ? max($defaultAllowedSizes) : null;

        if (! is_int($defaultSize)) {
            return null;
        }

        return static::$defaultSize = $defaultSize;
    }

    final public static function getMaxSizeIndicator(): int
    {
        return 0;
    }

    /**
     * @param  AllowedSizes  $allowedSizes
     */
    public function setAllowedSizes(array $allowedSizes): static
    {
        $this->allowedSizes = $allowedSizes;

        return $this->flush();
    }

    public function setSize(int $size): static
    {
        $this->rawSize = $size;

        return $this->flush();
    }

    public function withMaxSize(): static
    {
        return static::getMaxSizeIndicator() |> $this->setSize(...);
    }

    /**
     * @return AllowedSizes
     */
    public function getAllowedSizes(): array
    {
        return $this->allowedSizes ?? static::getDefaultAllowedSizes();
    }

    /**
     * @return null|AllowedSize
     */
    public function getSize(): ?int
    {
        if ($this->size |> is_int(...)) {
            /** @var AllowedSize */
            return $this->size;
        }

        return $this->size = $this->getNormalizedSize();
    }

    public function shouldResize(): bool
    {
        return $this->getSize() |> is_int(...);
    }

    protected function flushHasSize(): void
    {
        $this->size = null;
    }

    /**
     * @return null|AllowedSize
     */
    protected function getNormalizedSize(): ?int
    {
        $maxSizeIndicator = static::getMaxSizeIndicator();

        $size = max($maxSizeIndicator, $this->rawSize ?? static::getDefaultSize());

        if ($size === $maxSizeIndicator) {
            return null;
        }

        $allowedSizes = $this->getAllowedSizes() |> Collection::make(...);

        if ($allowedSizes->isEmpty()) {
            /** @var AllowedSize $size */
            return $size;
        }

        /** @var null|AllowedSize */
        return $allowedSizes->sort()->first(function (mixed $allowedSize) use ($size): bool {
            if (! is_int($allowedSize)) {
                return false;
            }

            return $allowedSize >= $size;
        });
    }

    protected function shouldResizeContent(string $content): bool
    {
        return $this->shouldResize();
    }

    protected function resize(string $content): string
    {
        if (! $this->shouldResizeContent($content)) {
            return $content;
        }

        /** @var AllowedSize $size */
        $size = $this->getSize();

        try {
            $content = Image::fromBytes($content)->scale($size, $size)->toBytes();
        } catch (ImageException) {
        }

        return $content;
    }
}
