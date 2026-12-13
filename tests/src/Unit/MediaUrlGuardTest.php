<?php

declare(strict_types=1);

namespace Drupal\Tests\whats360_order_alerts\Unit;

use Drupal\Tests\UnitTestCase;
use Drupal\whats360_order_alerts\Api\MediaUrlGuard;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

/**
 * Tests the media URL checks.
 *
 * @group whats360_order_alerts
 * @coversDefaultClass \Drupal\whats360_order_alerts\Api\MediaUrlGuard
 */
class MediaUrlGuardTest extends UnitTestCase {

  /**
   * Builds a guard whose HEAD requests answer with the given length.
   */
  protected function guard(?int $length = 1024, int $status = 200): MediaUrlGuard {
    $mock = new MockHandler([new Response($status, $length === NULL ? [] : ['Content-Length' => (string) $length])]);
    return new MediaUrlGuard(new Client(['handler' => HandlerStack::create($mock)]));
  }

  /**
   * A good https URL with the right extension passes.
   *
   * @dataProvider goodProvider
   */
  public function testAcceptsGoodUrls(string $url, string $type): void {
    $this->assertSame(['ok' => TRUE, 'error' => ''], $this->guard()->check($url, $type));
  }

  /**
   * Data for testAcceptsGoodUrls().
   */
  public static function goodProvider(): array {
    return [
      ['https://cdn.example.com/a.jpg', 'image'],
      ['https://cdn.example.com/a.jpeg', 'image'],
      ['https://cdn.example.com/a.webp', 'image'],
      ['https://cdn.example.com/a.mp4', 'video'],
      ['https://cdn.example.com/a.mp3', 'audio'],
      ['https://cdn.example.com/a.pdf', 'document'],
    ];
  }

  /**
   * Bad URLs are refused with a named reason.
   *
   * @dataProvider badProvider
   */
  public function testRefusesBadUrls(string $url, string $type, string $reason): void {
    $this->assertSame(['ok' => FALSE, 'error' => $reason], $this->guard()->check($url, $type));
  }

  /**
   * Data for testRefusesBadUrls().
   */
  public static function badProvider(): array {
    return [
      ['', 'image', 'empty_url'],
      ['not a url', 'image', 'invalid_url'],
      ['http://cdn.example.com/a.jpg', 'image', 'not_https'],
      ['https://127.0.0.1/a.jpg', 'image', 'private_host'],
      ['https://localhost/a.jpg', 'image', 'private_host'],
      ['https://10.0.0.5/a.jpg', 'image', 'private_host'],
      ['https://192.168.1.10/a.jpg', 'image', 'private_host'],
      ['https://cdn.example.com/a.exe', 'document', 'bad_extension'],
      ['https://cdn.example.com/a.pdf', 'image', 'bad_extension'],
    ];
  }

  /**
   * A file over the limit is refused.
   */
  public function testRefusesLargeFile(): void {
    $guard = $this->guard(MediaUrlGuard::MAX_BYTES + 1);
    $this->assertSame(['ok' => FALSE, 'error' => 'too_large'], $guard->check('https://cdn.example.com/a.pdf', 'document'));
  }

  /**
   * A server that answers with an error is refused.
   */
  public function testRefusesUnreachableFile(): void {
    $guard = $this->guard(100, 404);
    $this->assertSame(['ok' => FALSE, 'error' => 'unreachable'], $guard->check('https://cdn.example.com/a.pdf', 'document'));
  }

  /**
   * A server that sends no length is accepted: the API answers for itself.
   */
  public function testAcceptsUnknownLength(): void {
    $guard = $this->guard(NULL);
    $this->assertSame(['ok' => TRUE, 'error' => ''], $guard->check('https://cdn.example.com/a.pdf', 'document'));
  }

}
