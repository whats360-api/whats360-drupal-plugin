<?php

declare(strict_types=1);

namespace Drupal\Tests\whats360_order_alerts\Unit;

use Drupal\Tests\UnitTestCase;
use Drupal\Tests\whats360_order_alerts\StubWhats360Client;
use Drupal\whats360_order_alerts\Api\MediaUrlGuard;
use Drupal\whats360_order_alerts\Api\SendResult;
use Drupal\whats360_order_alerts\Service\MediaSender;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

/**
 * Tests the media send path.
 *
 * @group whats360_order_alerts
 * @coversDefaultClass \Drupal\whats360_order_alerts\Service\MediaSender
 */
class MediaSenderTest extends UnitTestCase {

  /**
   * Builds a sender with a guard whose HEAD answers with a small file.
   */
  protected function sender(StubWhats360Client $client): MediaSender {
    $guard = new MediaUrlGuard(new Client([
      'handler' => HandlerStack::create(new MockHandler([
        new Response(200, ['Content-Length' => '2048']),
      ])),
    ]));
    return new MediaSender($client, $guard);
  }

  /**
   * A good URL reaches the client.
   */
  public function testSendsWhenTheUrlIsGood(): void {
    $client = new StubWhats360Client();
    $result = $this->sender($client)->send('image', 'device-1', 'jid', 'https://cdn.example.com/a.jpg', 'Hi');
    $this->assertTrue($result->isSent());
    $this->assertTrue($client->called);
  }

  /**
   * A bad URL never reaches the client.
   */
  public function testRefusesBadUrlWithoutCallingTheClient(): void {
    $client = new StubWhats360Client();
    $result = $this->sender($client)->send('image', 'device-1', 'jid', 'http://cdn.example.com/a.jpg');
    $this->assertSame(SendResult::FAILED, $result->outcome);
    $this->assertSame('not_https', $result->error);
    $this->assertFalse($client->called);
  }

  /**
   * An unknown type is refused.
   */
  public function testRefusesUnknownType(): void {
    $client = new StubWhats360Client();
    $result = $this->sender($client)->send('sticker', 'device-1', 'jid', 'https://cdn.example.com/a.jpg');
    $this->assertSame('unknown_media_type', $result->error);
    $this->assertFalse($client->called);
  }

}
