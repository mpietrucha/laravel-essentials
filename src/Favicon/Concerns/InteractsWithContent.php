<?php

namespace Mpietrucha\Laravel\Essentials\Favicon\Concerns;

use League\MimeTypeDetection\FinfoMimeTypeDetector;
use Mpietrucha\Laravel\Essentials\Favicon\Contracts\FaviconInterface;

/**
 * @internal
 *
 * @phpstan-require-implements FaviconInterface
 */
trait InteractsWithContent
{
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
