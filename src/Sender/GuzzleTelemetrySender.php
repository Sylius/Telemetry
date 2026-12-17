<?php

declare(strict_types=1);

namespace Sylius\Telemetry\Sender;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;

/** @internal */
final class GuzzleTelemetrySender implements TelemetrySenderInterface
{
    private const TIMEOUT = 5;

    /** @var string */
    private $url;

    /** @var ClientInterface */
    private $httpClient;

    public function __construct(string $url, ?ClientInterface $httpClient = null)
    {
        $this->url = $url;
        $this->httpClient = $httpClient ?? new Client();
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
