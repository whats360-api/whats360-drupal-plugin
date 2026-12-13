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
 * Tests the eight device endpoints against a fake HTTP handler.
 *
 * @group whats360_order_alerts
 * @coversDefaultClass \Drupal\whats360_order_alerts\Api\Whats360Client
 */
class Whats360ClientDevicesTest extends UnitTestCase {

  /**
   * The recorded requests.
   */
  protected array $history = [];

  /**
   * Builds a client with a canned response.
   */
  protected function client(string $body, int $status = 200): Whats360Client {
    $this->history = [];
    $stack = HandlerStack::create(new MockHandler([new Response($status, [], $body)]));
    $stack->push(Middleware::history($this->history));
    $settings = $this->getMockBuilder(Settings::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['getToken', 'getApiBaseUrl'])
      ->getMock();
    $settings->method('getToken')->willReturn('token-123');
    $settings->method('getApiBaseUrl')->willReturn('https://whats360.live/api/v1');
    $redactor = $this->getMockBuilder(Redactor::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['redact'])
      ->getMock();
    $redactor->method('redact')->willReturnArgument(0);
    return new Whats360Client(new Client(['handler' => $stack]), new NullLogger(), $settings, $redactor);
  }

  /**
   * Every device call hits its documented path with its parameters.
   *
   * @dataProvider deviceProvider
   */
  public function testDevicePaths(string $method, string $path, array $arguments, array $expected): void {
    $client = $this->client('{"success":true,"count":1,"instances":[]}');
    $result = $client->{$method}(...$arguments);

    $this->assertTrue($result->ok);
    $request = $this->history[0]['request'];
    $this->assertSame('GET', $request->getMethod());
    $this->assertSame('/api/v1/' . $path, $request->getUri()->getPath());
    parse_str($request->getUri()->getQuery(), $query);
    $this->assertSame('token-123', $query['token']);
    foreach ($expected as $key => $value) {
      $this->assertSame($value, $query[$key]);
    }
  }

  /**
   * Data for testDevicePaths().
   */
  public static function deviceProvider(): array {
    return [
      ['listInstances', 'instances', [], []],
      ['instanceStatus', 'instances/status', ['device-1'], ['instance_id' => 'device-1']],
      ['instanceQr', 'instances/qr', ['device-1'], ['instance_id' => 'device-1']],
      ['instanceQrPage', 'instances/qr-page', ['device-1'], ['instance_id' => 'device-1']],
      ['createInstance', 'instances/create', ['new-device', 'New Device'], ['id' => 'new-device', 'name' => 'New Device']],
      ['connectInstance', 'instances/connect', ['device-1'], ['instance_id' => 'device-1']],
      ['disconnectInstance', 'instances/disconnect', ['device-1'], ['instance_id' => 'device-1']],
      ['deleteInstance', 'instances/delete', ['device-1'], ['instance_id' => 'device-1']],
    ];
  }

  /**
   * Creating a device without a name sends no name parameter.
   */
  public function testCreateWithoutName(): void {
    $client = $this->client('{"success":true}');
    $client->createInstance('new-device');
    parse_str($this->history[0]['request']->getUri()->getQuery(), $query);
    $this->assertArrayNotHasKey('name', $query);
  }

  /**
   * The instance list is returned as data.
   */
  public function testListInstancesData(): void {
    $client = $this->client('{"count":1,"instances":[{"id":"whats360user","status":"connected","phone":"201154257224"}],"success":true}');
    $result = $client->listInstances();
    $this->assertTrue($result->ok);
    $this->assertSame('whats360user', $result->data['instances'][0]['id']);
    $this->assertSame('connected', $result->data['instances'][0]['status']);
  }

  /**
   * A refused device call is reported as a failure with the service text.
   */
  public function testDeviceFailure(): void {
    $client = $this->client('{"success":false,"error":"device not found"}', 404);
    $result = $client->instanceStatus('missing');
    $this->assertFalse($result->ok);
    $this->assertSame(404, $result->httpCode);
    $this->assertSame('device not found', $result->error);
  }

  /**
   * No token means no request at all.
   */
  public function testNoTokenMakesNoRequest(): void {
    $client = $this->client('{"success":true}', 200);
    $settings = $this->getMockBuilder(Settings::class)
      ->disableOriginalConstructor()
      ->onlyMethods(['getToken', 'getApiBaseUrl'])
      ->getMock();
    $settings->method('getToken')->willReturn('');
    $settings->method('getApiBaseUrl')->willReturn('https://whats360.live/api/v1');
    $redactor = $this->getMockBuilder(Redactor::class)->disableOriginalConstructor()->onlyMethods(['redact'])->getMock();
    $client = new Whats360Client(new Client(['handler' => HandlerStack::create(new MockHandler([]))]), new NullLogger(), $settings, $redactor);
    $result = $client->listInstances();
    $this->assertFalse($result->ok);
    $this->assertSame('No API token configured.', $result->error);
  }

}
