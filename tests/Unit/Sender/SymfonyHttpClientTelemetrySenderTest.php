<?php

declare(strict_types=1);

namespace Sylius\Telemetry\Tests\Unit\Sender;

use PHPUnit\Framework\TestCase;
use Sylius\Telemetry\Sender\SymfonyHttpClientTelemetrySender;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class SymfonyHttpClientTelemetrySenderTest extends TestCase
{
    protected function setUp(): void
    {
        if (!class_exists(MockHttpClient::class)) {
            $this->markTestSkipped('symfony/http-client is not installed.');
        }
    }

    public function testItPostsJsonWithHeaders(): void
    {
        $captured = [];
        $client = new MockHttpClient(static function (string $method, string $url, array $options) use (&$captured): MockResponse {
            $captured = ['method' => $method, 'url' => $url, 'options' => $options];

            return new MockResponse('', ['http_code' => 200]);
        });

        $result = (new SymfonyHttpClientTelemetrySender('https://prism.example/telemetry', $client))->send(['schema_version' => 3]);

        $this->assertTrue($result);
        $this->assertSame('POST', $captured['method']);
        $this->assertSame('https://prism.example/telemetry', $captured['url']);
        $this->assertSame('{"schema_version":3}', $captured['options']['body']);
        $this->assertContains('User-Agent: Sylius-Prism/1.0', $captured['options']['headers']);
        $this->assertContains('Content-Type: application/json', $captured['options']['headers']);
        $this->assertEquals(5, $captured['options']['timeout']);
        $this->assertNotSame(false, $captured['options']['verify_peer'] ?? true);
    }

    public function testItReturnsFalseOnNonOkStatus(): void
    {
        $client = new MockHttpClient(new MockResponse('', ['http_code' => 500]));

        $this->assertFalse((new SymfonyHttpClientTelemetrySender('https://prism.example/telemetry', $client))->send([]));
    }

    public function testItReturnsFalseOnTransportError(): void
    {
        $client = new MockHttpClient(static function (): MockResponse {
            throw new TransportException('down');
        });

        $this->assertFalse((new SymfonyHttpClientTelemetrySender('https://prism.example/telemetry', $client))->send([]));
    }
}
