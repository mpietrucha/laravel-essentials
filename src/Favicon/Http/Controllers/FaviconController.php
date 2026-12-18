<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon\Http\Controllers;

use Illuminate\Http\Request;
use Mpietrucha\Laravel\Essentials\Favicon;
use Mpietrucha\Laravel\Essentials\Favicon\Exceptions\FaviconException;
use Mpietrucha\Laravel\Essentials\Favicon\Http\FaviconResponse;
use Mpietrucha\Laravel\Essentials\Validation\Rules\Domain;
use Throwable;

class FaviconController
{
    public function __invoke(Request $request, string $domain): FaviconResponse
    {
        $favicon = Favicon::for($domain, $request->integer('size') ?: null);

        if ($favicon->getDomain() |> Domain::incompatible(...)) {
            return FaviconResponse::invalidDomain($request, $favicon);
        }

        try {
            return FaviconResponse::make($request, $favicon);
        } catch (Throwable $throwable) {
            FaviconException::reportIfReportable($throwable);
        }

        return FaviconResponse::fallback($request, $favicon);
    }
}
