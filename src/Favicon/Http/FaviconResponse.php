<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Mpietrucha\Laravel\Essentials\Favicon;
use Mpietrucha\Laravel\Essentials\Favicon\Contracts\FaviconInterface;
use Mpietrucha\Support\Concerns\Makeable;

use function Illuminate\Support\days;

class FaviconResponse extends Response
{
    use Makeable;

    public function __construct(Request $request, FaviconInterface $favicon)
    {
        parent::__construct();

        $favicon->getLastModified() |> $this->setLastModified(...);

        $this->setPublic();

        $favicon->getMaxAge() |> $this->setMaxAge(...);

        if ($this->isNotModified($request)) {
            return;
        }

        $favicon->getContent() |> $this->setContent(...);

        $this->header('Content-Type', $favicon->getContentType());

        $this->header('Content-Length', $favicon->getContentLength());
    }

    public static function fallback(Request $request, Favicon $favicon): static
    {
        $fallback = $favicon->getFallback();

        return static::make($request, $fallback);
    }

    public static function invalidDomain(Request $request, Favicon $favicon): static
    {
        $response = static::fallback($request, $favicon);

        $maxAge = (int) days(365)->totalSeconds;

        return $response->setMaxAge($maxAge)->setImmutable();
    }
}
