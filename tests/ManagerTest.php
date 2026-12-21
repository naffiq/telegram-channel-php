<?php

declare(strict_types=1);

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use naffiq\telegram\channel\Manager;
use PHPUnit\Framework\TestCase;

final class ManagerTest extends TestCase
{
    private MockHandler $mock;
    private Manager $manager;

    protected function setUp(): void
    {
        $this->mock = new MockHandler();
        $this->manager = new Manager('123:fake', '@channel', client: new Client(['handler' => $this->mock]));
    }

    private function success(): void
    {
        $this->mock->append(new Response(200, [], '{"ok":true,"result":{"message_id":42}}'));
    }

    private function payload(string $method): array
    {
        $request = $this->mock->getLastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://api.telegram.org/bot123:fake/' . $method, (string) $request->getUri());
        return json_decode((string) $request->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }

    public function testMessage(): void
    {
        $this->success();
        $options = ['link_preview_options' => ['is_disabled' => true], 'parse_mode' => 'HTML'];
        $response = $this->manager->postMessage('Привет', $options + ['chat_id' => 'other', 'text' => 'other']);
        self::assertTrue($response->ok);
        self::assertSame(42, $response->getResult()->message_id);
        self::assertSame(['chat_id' => '@channel', 'text' => 'Привет'] + $options, $this->payload('sendMessage'));
    }

    public function testUpload(): void
    {
        $body = '';
        $this->mock->append(static function ($request) use (&$body) {
            $body = (string) $request->getBody();
            return new Response(200, [], '{"ok":true}');
        });
        $path = __DIR__ . '/photo.jpeg';
        $this->manager->postPhoto($path, 'Sample', [
            'show_caption_above_media' => true,
            'reply_parameters' => ['message_id' => 10],
        ]);
        $request = $this->mock->getLastRequest();
        self::assertStringEndsWith('/sendPhoto', $request->getUri()->getPath());
        self::assertStringContainsString('multipart/form-data', $request->getHeaderLine('Content-Type'));
        foreach (['filename="photo.jpeg"', file_get_contents($path), 'Sample', '{"message_id":10}', 'true'] as $part) {
            self::assertStringContainsString($part, $body);
        }
    }

    public function testRemoteMedia(): void
    {
        $this->success();
        $this->manager->postVideo('BAAC-id_123');
        self::assertSame(['chat_id' => '@channel', 'video' => 'BAAC-id_123'], $this->payload('sendVideo'));
        $this->success();
        $this->manager->postDocument('https://example.org/doc.pdf', 'PDF');
        self::assertSame(['chat_id' => '@channel', 'document' => 'https://example.org/doc.pdf', 'caption' => 'PDF'],
            $this->payload('sendDocument'));
    }

    public function testMissingFile(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->manager->postPhoto(__DIR__ . '/missing.jpg');
    }

    public function testRateLimit(): void
    {
        $this->mock->append(new Response(429, [],
            '{"ok":false,"error_code":429,"description":"Slow down","parameters":{"retry_after":5}}'));
        $response = $this->manager->postMessage('test');
        self::assertFalse($response->isOk());
        self::assertSame(429, $response->error_code);
        self::assertSame(5, $response->parameters->retry_after);
    }

    public function testBrokenJson(): void
    {
        $this->mock->append(new Response(502, [], 'Bad gateway'));
        $this->expectException(JsonException::class);
        $this->manager->postMessage('test');
    }

    public function testTransportFailure(): void
    {
        $this->mock->append(new RequestException('123:fake', new Request('POST', '/')));
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Telegram request failed.');
        $this->manager->postMessage('test');
    }
}
