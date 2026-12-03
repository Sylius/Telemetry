<?php

declare(strict_types=1);

namespace Sylius\Telemetry\Tests\Unit\Sender;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Sylius\Telemetry\Sender\GuzzleTelemetrySender;

final class GuzzleTelemetrySenderTest extends TestCase
{
    public function testItPostsJsonWithHeadersAndKeepsSslVerification(): void
    {
        $history = [];
        $client = $this->createClient([new Response(200)], $history);

        $result = (new GuzzleTelemetrySender('https://prism.example/telemetry', $client))->send(['schema_version' => 3]);

        $this->assertTrue($result);
        $this->assertCount(1, $history);
        $request = $history[0]['request'];
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('https://prism.example/telemetry', (string) $request->getUri());
        $this->assertSame('Sylius-Prism/1.0', $request->getHeaderLine('User-Agent'));
        $this->assertSame('application/json', $request->getHeaderLine('Content-Type'));
        $this->assertSame('{"schema_version":3}', (string) $request->getBody());
        $this->assertSame(5, $history[0]['options']['timeout']);
        $this->assertNotSame(false, $history[0]['options']['verify'] ?? true);
    }

    public function testItVerifiesSslByDefault(): void
    {
        $sender = new GuzzleTelemetrySender('https://prism.example/telemetry');

        $property = new \ReflectionProperty(GuzzleTelemetrySender::class, 'httpClient');
        $property->setAccessible(true);
        $client = $property->getValue($sender);

        $this->assertInstanceOf(Client::class, $client);
        $this->assertNotSame(false, $this->getClientConfig($client, 'verify'));
    }

    public function testItReturnsFalseOnNonOkStatus(): void
    {
        $history = [];
        $client = $this->createClient([new Response(500)], $history);

        $this->assertFalse((new GuzzleTelemetrySender('https://prism.example/telemetry', $client))->send([]));
    }

    public function testItReturnsFalseOnTransportError(): void
    {
        $history = [];
        $client = $this->createClient([new ConnectException('down', new Request('POST', 'https://prism.example'))], $history);

        $this->assertFalse((new GuzzleTelemetrySender('https://prism.example/telemetry', $client))->send([]));
    }

    /**
     * @param array<int, mixed> $queue
     * @param array<int, array<string, mixed>> $history
     */
    private function createClient(array $queue, array &$history): Client
    {
        $stack = HandlerStack::create(new MockHandler($queue));
        $stack->push(Middleware::history($history));

        return new Client(['handler' => $stack, 'http_errors' => false]);
    }

    /** @return mixed */
    private function getClientConfig(Client $client, string $option)
    {
        if (method_exists($client, 'getConfig')) {
            return $client->getConfig($option);
        }

        $property = new \ReflectionProperty(Client::class, 'config');
        $property->setAccessible(true);

        return $property->getValue($client)[$option] ?? null;
    }
}
