<?php

namespace Mpietrucha\Laravel\Essentials\Favicon\Concerns;

use League\MimeTypeDetection\FinfoMimeTypeDetector;
use Mpietrucha\Support\Str;

/**
 * @internal
 */
trait HasContent
{
    public static function getFallbackContent(): string
    {
        return Str::none();
    }

    public static function getFallbackContentType(): string
    {
        return 'application/octet-stream';
    }

    public function getContent(): string
    {
        return static::getFallbackContent();
    }

    public function getContentType(): string
    {
        $contentType = $this->getContent() |> new FinfoMimeTypeDetector()->detectMimeTypeFromBuffer(...);

        return $contentType ?? static::getFallbackContentType();
    }

    public function getContentLength(): string
    {
        return $this->getContent() |> strlen(...) |> strval(...);
    }
}
