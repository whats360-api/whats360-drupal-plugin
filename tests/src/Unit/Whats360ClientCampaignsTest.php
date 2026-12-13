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
 * Tests the nine campaign endpoints against a fake HTTP handler.
 *
 * @group whats360_order_alerts
 * @coversDefaultClass \Drupal\whats360_order_alerts\Api\Whats360Client
 */
class Whats360ClientCampaignsTest extends UnitTestCase {

  /**
   * The recorded requests.
   */
  protected array $history = [];

  /**
   * Builds a client with a canned response.
   */
  protected function client(string $body = '{"success":true}', int $status = 200): Whats360Client {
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
   * Every campaign action uses its documented method and path.
   *
   * @dataProvider campaignProvider
   */
  public function testCampaignEndpoints(string $method, string $path, string $verb, array $expected): void {
    $client = $this->client();
    $result = $client->{$method}(...$expected['arguments']);
    $this->assertTrue($result->ok, 'The call failed: ' . $result->error);

    $request = $this->history[0]['request'];
    $this->assertSame($verb, $request->getMethod());
    $this->assertSame('/api/v1/' . $path, $request->getUri()->getPath());
    parse_str($request->getUri()->getQuery(), $query);
    $this->assertSame('token-123', $query['token']);
    foreach ($expected['query'] ?? [] as $key => $value) {
      $this->assertSame($value, $query[$key]);
    }
  }

  /**
   * Data for testCampaignEndpoints().
   */
  public static function campaignProvider(): array {
    return [
      ['listCampaigns', 'campaigns', 'GET', ['arguments' => ['device-1'], 'query' => ['instance_id' => 'device-1']]],
      ['campaignStatus', 'campaigns/status', 'GET', ['arguments' => ['device-1', 'c1'], 'query' => ['instance_id' => 'device-1', 'campaign_id' => 'c1']]],
      ['startCampaign', 'campaigns/start', 'POST', ['arguments' => ['device-1', 'c1'], 'query' => ['campaign_id' => 'c1']]],
      ['pauseCampaign', 'campaigns/pause', 'POST', ['arguments' => ['device-1', 'c1'], 'query' => ['campaign_id' => 'c1']]],
      ['resumeCampaign', 'campaigns/resume', 'POST', ['arguments' => ['device-1', 'c1'], 'query' => ['campaign_id' => 'c1']]],
      ['stopCampaign', 'campaigns/stop', 'POST', ['arguments' => ['device-1', 'c1'], 'query' => ['campaign_id' => 'c1']]],
      ['deleteCampaign', 'campaigns/delete', 'POST', ['arguments' => ['device-1', 'c1'], 'query' => ['campaign_id' => 'c1']]],
    ];
  }

  /**
   * Creating a campaign posts the documented JSON body.
   */
  public function testCreateCampaignBody(): void {
    $client = $this->client();
    $result = $client->createCampaign('device-1', [
      'name' => 'Ramadan offer',
      'message_content' => 'Hello {{name}}',
      'daily_limit' => 500,
      'batch_size' => 20,
      'send_hour_start' => 8,
      'send_hour_end' => 22,
    ]);
    $this->assertTrue($result->ok);
    $request = $this->history[0]['request'];
    $this->assertSame('POST', $request->getMethod());
    $this->assertSame('/api/v1/campaigns/create', $request->getUri()->getPath());
    $body = json_decode((string) $request->getBody(), TRUE);
    $this->assertSame('Ramadan offer', $body['name']);
    $this->assertSame('Hello {{name}}', $body['message_content']);
    $this->assertSame(500, $body['daily_limit']);
    parse_str($request->getUri()->getQuery(), $query);
    $this->assertSame('device-1', $query['instance_id']);
  }

  /**
   * Adding recipients posts the documented recipients array.
   */
  public function testAddRecipientsBody(): void {
    $client = $this->client();
    $result = $client->addCampaignRecipients('device-1', 'c1', [
      ['phone' => '201000000001', 'name' => 'Ahmed'],
      ['phone' => '201000000002', 'variables' => ['name' => 'Sara']],
    ]);
    $this->assertTrue($result->ok);
    $request = $this->history[0]['request'];
    $this->assertSame('/api/v1/campaigns/recipients', $request->getUri()->getPath());
    parse_str($request->getUri()->getQuery(), $query);
    $this->assertSame('c1', $query['campaign_id']);
    $body = json_decode((string) $request->getBody(), TRUE);
    $this->assertCount(2, $body['recipients']);
    $this->assertSame('201000000001', $body['recipients'][0]['phone']);
    $this->assertSame('Sara', $body['recipients'][1]['variables']['name']);
  }

  /**
   * Documented limits are enforced before anything is sent.
   *
   * @dataProvider invalidProvider
   */
  public function testRefusesInvalidFields(array $fields, string $error): void {
    $client = $this->client();
    $result = $client->createCampaign('device-1', $fields);
    $this->assertFalse($result->ok);
    $this->assertSame($error, $result->error);
    $this->assertSame([], $this->history, 'No request should have been made');
  }

  /**
   * Data for testRefusesInvalidFields().
   */
  public static function invalidProvider(): array {
    return [
      [['message_content' => 'x'], 'name_required'],
      [['name' => 'x'], 'message_required'],
      [['name' => 'x', 'message_content' => 'y', 'daily_limit' => 0], 'daily_limit_out_of_range'],
      [['name' => 'x', 'message_content' => 'y', 'daily_limit' => 1001], 'daily_limit_out_of_range'],
      [['name' => 'x', 'message_content' => 'y', 'batch_size' => 51], 'batch_size_out_of_range'],
      [['name' => 'x', 'message_content' => 'y', 'send_hour_start' => 24], 'hour_out_of_range'],
      [['name' => 'x', 'message_content' => 'y', 'campaign_type' => 'spam'], 'bad_campaign_type'],
    ];
  }

  /**
   * Recipients without a phone are refused.
   */
  public function testRefusesRecipientWithoutPhone(): void {
    $client = $this->client();
    $result = $client->addCampaignRecipients('device-1', 'c1', [['name' => 'Ahmed']]);
    $this->assertSame('recipient_without_phone', $result->error);
    $this->assertSame([], $this->history);
  }

  /**
   * An empty recipient list is refused.
   */
  public function testRefusesEmptyRecipients(): void {
    $client = $this->client();
    $result = $client->addCampaignRecipients('device-1', 'c1', []);
    $this->assertSame('no_recipients', $result->error);
  }

}
