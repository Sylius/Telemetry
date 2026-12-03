<?php

declare(strict_types=1);

namespace Sylius\Telemetry\Tests\Unit\DependencyInjection;

use PHPUnit\Framework\TestCase;
use Sylius\Telemetry\Sender\GuzzleTelemetrySender;
use Sylius\Telemetry\Sender\SymfonyHttpClientTelemetrySender;
use Sylius\Telemetry\DependencyInjection\SenderClassResolver;

final class SenderClassResolverTest extends TestCase
{
    /**
     * @return iterable<string, array{string|null, bool, bool, string|null}>
     */
    public static function provideCases(): iterable
    {
        yield '1.9 with both clients keeps Guzzle' => ['1.9.14-DEV', true, true, GuzzleTelemetrySender::class];
        yield '1.10 with both clients keeps Guzzle' => ['1.10.16', true, true, GuzzleTelemetrySender::class];
        yield '1.11 keeps Guzzle' => ['v1.11.19', false, true, GuzzleTelemetrySender::class];
        yield '1.11 without Guzzle falls back to Symfony' => ['1.11.0', true, false, SymfonyHttpClientTelemetrySender::class];
        yield '1.12 with Symfony HttpClient uses it' => ['1.12.20', true, true, SymfonyHttpClientTelemetrySender::class];
        yield '1.12 without Symfony HttpClient falls back to Guzzle' => ['1.12.20', false, true, GuzzleTelemetrySender::class];
        yield '1.14 uses Symfony' => ['1.14.22-DEV', true, true, SymfonyHttpClientTelemetrySender::class];
        yield '2.3 uses Symfony' => ['2.3.1', true, true, SymfonyHttpClientTelemetrySender::class];
        yield '10.0 uses Symfony' => ['10.0.0', true, true, SymfonyHttpClientTelemetrySender::class];
        yield 'unknown version prefers Symfony' => [null, true, true, SymfonyHttpClientTelemetrySender::class];
        yield 'unparsable version prefers Symfony' => ['dev-main', true, true, SymfonyHttpClientTelemetrySender::class];
        yield 'unknown version without Symfony uses Guzzle' => [null, false, true, GuzzleTelemetrySender::class];
        yield 'no client available' => ['2.3.1', false, false, null];
    }

    /**
     * @dataProvider provideCases
     */
    public function testItResolvesSenderClass(?string $version, bool $hasSymfony, bool $hasGuzzle, ?string $expected): void
    {
        $resolver = new SenderClassResolver(static function (string $class) use ($hasSymfony, $hasGuzzle): bool {
            if ('Symfony\Component\HttpClient\HttpClient' === $class) {
                return $hasSymfony;
            }

            if ('GuzzleHttp\Client' === $class) {
                return $hasGuzzle;
            }

            return false;
        });

        $this->assertSame($expected, $resolver->resolve($version));
    }
}
