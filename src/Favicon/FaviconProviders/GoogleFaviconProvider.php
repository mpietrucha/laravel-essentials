<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Favicon\FaviconProviders;

use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Mpietrucha\Laravel\Essentials\Favicon\Exceptions\FaviconProviderException;
use Mpietrucha\Laravel\Essentials\Favicon\FaviconProvider;

class GoogleFaviconProvider extends FaviconProvider
{
    public function getSize(): int
    {
        return 256;
    }

    public function getRequestUrl(): string
    {
        return 'https://www.google.com/s2/favicons';
    }

    /**
     * @return array<string, int|string>
     */
    public function getRequestQuery(string $domain): array
    {
        return [
            'domain' => $domain,
            'sz' => $this->getSize(),
        ];
    }

    public function getConnectTimeout(): int
    {
        return 2;
    }

    public function getTimeout(): int
    {
        return 5;
    }

    public function getResponse(string $domain): Response
    {
        $requestQuery = $this->getRequestQuery($domain);

        $request = $this->getTimeout() |> Http::timeout(...);

        $this->getConnectTimeout() |> $request->connectTimeout(...);

        return $request->get($this->getRequestUrl(), $requestQuery);
    }

    public function getStream(string $domain): mixed
    {
        try {
            $response = $this->getResponse($domain);

            if ($response->notFound()) {
                return null;
            }

            $response->throw();

            return $response->toPsrResponse()->getBody()->detach();
        } catch (HttpClientException $httpClientException) {
            FaviconProviderException::unavailable($this, $httpClientException);
        }
    }
}
