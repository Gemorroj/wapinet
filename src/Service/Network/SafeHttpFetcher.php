<?php

declare(strict_types=1);

namespace App\Service\Network;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;
use Uri\Rfc3986\Uri;

final readonly class SafeHttpFetcher
{
    private const int MAX_REDIRECTS = 3;

    public function __construct(
        private HttpClientInterface $httpClient,
        private OutboundUrlGuard $guard,
    ) {
    }

    public function get(string $url, int $timeout = 10, int $maxDuration = 60): ResponseInterface
    {
        for ($redirect = 0; $redirect <= self::MAX_REDIRECTS; ++$redirect) {
            $target = $this->guard->resolve($url);

            $options = [
                'max_redirects' => 0,
                'proxy' => '',
                'timeout' => $timeout,
                'max_duration' => $maxDuration,
                'buffer' => false,
            ];

            if ($target->host !== $target->ip) {
                $options['resolve'] = [$target->host => $target->ip];
            }

            $response = $this->httpClient->request('GET', $target->url, $options);
            $status = $response->getStatusCode();

            if ($status < 300 || $status >= 400) {
                return $response;
            }

            $location = $response->getHeaders(false)['location'][0] ?? null;

            if (null === $location) {
                return $response;
            }

            $response->cancel();
            $url = $this->absoluteUrl($location, $target->url);
        }

        throw new OutboundUrlBlockedException('Слишком много редиректов.');
    }

    /**
     * @return \Generator<int, string>
     */
    public function stream(ResponseInterface $response): \Generator
    {
        foreach ($this->httpClient->stream($response) as $chunk) {
            if ($chunk->isTimeout()) {
                throw new \RuntimeException('Превышено время ожидания при загрузке.');
            }

            yield $chunk->getContent();
        }
    }

    private function absoluteUrl(string $location, string $base): string
    {
        $location = \trim($location);

        if ('' === $location) {
            return $base;
        }

        $baseUri = Uri::parse($base);

        if (null === $baseUri) {
            return $location;
        }

        return Uri::parse($location, $baseUri)?->toRawString() ?? $location;
    }
}
