<?php

declare(strict_types=1);

namespace Sylius\Telemetry\Sender;

use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** @internal */
final class SymfonyHttpClientTelemetrySender implements TelemetrySenderInterface
{
    private const TIMEOUT = 5;

    /** @var string */
    private $url;

    /** @var HttpClientInterface */
    private $httpClient;

    public function __construct(string $url, ?HttpClientInterface $httpClient = null)
    {
        $this->url = $url;
        $this->httpClient = $httpClient ?? HttpClient::create();
    }

    /** @param array<string, mixed> $telemetryData */
    public function send(array $telemetryData): bool
    {
        try {
            $response = $this->httpClient->request('POST', $this->url, [
                'json' => $telemetryData,
                'timeout' => self::TIMEOUT,
                'headers' => [
                    'Content-Type' => 'application/json',
                    'User-Agent' => 'Sylius-Prism/1.0',
                ],
            ]);

            return $response->getStatusCode() === 200;
        } catch (\Throwable $exception) {
            return false;
        }
    }
}
