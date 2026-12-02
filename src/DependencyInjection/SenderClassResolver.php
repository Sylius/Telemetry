<?php

declare(strict_types=1);

namespace Sylius\Telemetry\DependencyInjection;

use Sylius\Telemetry\Sender\GuzzleTelemetrySender;
use Sylius\Telemetry\Sender\SymfonyHttpClientTelemetrySender;
use Sylius\Telemetry\Sender\TelemetrySenderInterface;

/** @internal */
final class SenderClassResolver
{
    private const SYMFONY_HTTP_CLIENT_SINCE = '1.12';

    private const SYMFONY_HTTP_CLIENT_CLASS = 'Symfony\Component\HttpClient\HttpClient';

    private const GUZZLE_CLIENT_CLASS = 'GuzzleHttp\Client';

    /** @var callable(string): bool */
    private $classExists;

    public function __construct(?callable $classExists = null)
    {
        $this->classExists = $classExists ?? static function (string $class): bool {
            return class_exists($class);
        };
    }

    /** @return class-string<TelemetrySenderInterface>|null */
    public function resolve(?string $syliusVersion): ?string
    {
        $hasSymfonyHttpClient = ($this->classExists)(self::SYMFONY_HTTP_CLIENT_CLASS);
        $hasGuzzle = ($this->classExists)(self::GUZZLE_CLIENT_CLASS);

        if ($this->usedGuzzleBefore($syliusVersion) && $hasGuzzle) {
            return GuzzleTelemetrySender::class;
        }

        if ($hasSymfonyHttpClient) {
            return SymfonyHttpClientTelemetrySender::class;
        }

        if ($hasGuzzle) {
            return GuzzleTelemetrySender::class;
        }

        return null;
    }

    private function usedGuzzleBefore(?string $syliusVersion): bool
    {
        if (null === $syliusVersion || 1 !== preg_match('/^v?(\d+\.\d+)/', $syliusVersion, $matches)) {
            return false;
        }

        return version_compare($matches[1], self::SYMFONY_HTTP_CLIENT_SINCE, '<');
    }
}
