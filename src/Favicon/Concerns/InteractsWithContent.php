<?php

namespace Mpietrucha\Laravel\Essentials\Favicon\Concerns;

use League\MimeTypeDetection\FinfoMimeTypeDetector;
use Mpietrucha\Laravel\Essentials\Favicon\Contracts\FaviconInterface;
use Mpietrucha\Support\Str;

/**
 * @internal
 *
 * @phpstan-require-implements FaviconInterface
 */
trait InteractsWithContent
{
    public static function getMissingContent(): string
    {
        return Str::none();
    }

    public function getContentType(): string
    {
        $contentType = $this->getContent() |> new FinfoMimeTypeDetector()->detectMimeTypeFromBuffer(...);

        return $contentType ?? 'application/octet-stream';
    }

    public function getContentLength(): string
    {
        return $this->getContent() |> strlen(...) |> strval(...);
    }
}
