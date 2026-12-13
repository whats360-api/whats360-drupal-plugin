<?php

declare(strict_types=1);

namespace Drupal\Tests\whats360_order_alerts\Unit;

use Drupal\Tests\UnitTestCase;
use Drupal\whats360_order_alerts\Api\Whats360Client;
use Drupal\whats360_order_alerts\Service\Redactor;
use Drupal\whats360_order_alerts\Service\Settings;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Psr\Log\NullLogger;

/**
 * Tests the media endpoints against a fake HTTP handler.
 *
 * @group whats360_order_alerts
 * @coversDefaultClass \Drupal\whats360_order_alerts\Api\Whats360Client
 */
class Whats360ClientMediaTest extends UnitTestCase {

  /**
   * The recorded requests.
   */
  protected array $history = [];

  /**
   * Builds a client with a canned response.
   */
  protected function client(Response $response, string $token = 'token-123'): Whats360Client {
    $this->history = [];
    $stack = HandlerStack::create(new MockHandler([$response]));
    $stack->push(Middleware::history($this->history));
    $settings = $this->getMockBuilder(Settings::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['getToken', 'getApiBaseUrl'])
      ->getMock();
    $settings->method('getToken')->willReturn($token);
    $settings->method('getApiBaseUrl')->willReturn('https://whats360.live/api/v1');
    $redactor = $this->getMockBuilder(Redactor::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['redact'])
      ->getMock();
    $redactor->method('redact')->willReturnArgument(0);
    return new Whats360Client(new Client(['handler' => $stack]), new NullLogger(), $settings, $redactor);
  }

  /**
   * Each media type hits its own documented path with its own parameter.
   *
   * @dataProvider mediaProvider
   */
  public function testMediaPaths(string $method, string $path, string $url_key): void {
    $client = $this->client(new Response(200, [], '{"success":true,"response":{"id":"m1"}}'));
    $result = $client->{$method}('device-1', '201030741766@s.whatsapp.net', 'https://cdn.example.com/a.bin', 'A caption');

    $this->assertTrue($result->isSent());
    $this->assertSame('m1', $result->messageId);
    $request = $this->history[0]['request'];
    $this->assertSame('GET', $request->getMethod());
    $this->assertSame('/api/v1/' . $path, $request->getUri()->getPath());
    parse_str($request->getUri()->getQuery(), $query);
    $this->assertSame('token-123', $query['token']);
    $this->assertSame('device-1', $query['instance_id']);
    $this->assertSame('201030741766@s.whatsapp.net', $query['jid']);
    $this->assertSame('https://cdn.example.com/a.bin', $query[$url_key]);
    $this->assertSame('A caption', $query['caption']);
  }

  /**
   * Data for testMediaPaths().
   */
  public static function mediaProvider(): array {
    return [
      ['sendImage', 'send-image', 'imageurl'],
      ['sendVideo', 'send-video', 'videourl'],
      ['sendDocument', 'send-doc', 'docurl'],
    ];
  }

  /**
   * Audio has no caption in the API, so none is sent.
   */
  public function testAudioHasNoCaption(): void {
    $client = $this->client(new Response(200, [], '{"success":true}'));
    $client->sendAudio('device-1', '201030741766@s.whatsapp.net', 'https://cdn.example.com/a.mp3');
    parse_str($this->history[0]['request']->getUri()->getQuery(), $query);
    $this->assertArrayNotHasKey('caption', $query);
    $this->assertSame('https://cdn.example.com/a.mp3', $query['audiourl']);
  }

  /**
   * A refused media message is a failure, not a retry.
   */
  public function testRefusedMedia(): void {
    $client = $this->client(new Response(400, [], '{"success":false,"error":"bad url"}'));
    $result = $client->sendImage('device-1', 'jid', 'https://cdn.example.com/a.jpg');
    $this->assertSame('failed', $result->outcome);
    $this->assertFalse($result->retryable);
    $this->assertSame(400, $result->httpCode);
  }

}
