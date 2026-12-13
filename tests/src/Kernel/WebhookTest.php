<?php

declare(strict_types=1);

namespace Drupal\Tests\whats360_order_alerts\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\whats360_order_alerts\Event\Whats360WebhookEvent;
use Symfony\Component\HttpFoundation\Request;

/**
 * Tests the incoming webhook.
 *
 * @group whats360_order_alerts
 */
class WebhookTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user', 'whats360_order_alerts'];

  /**
   * Captured events.
   */
  protected array $captured = [];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installConfig(['whats360_order_alerts']);
    $this->container->get('event_dispatcher')->addListener(
      Whats360WebhookEvent::EVENT_NAME,
      function (Whats360WebhookEvent $event) {
        $this->captured[] = $event->getType();
      }
    );
  }

  /**
   * Builds a controller call.
   */
  protected function post(string $body, array $headers = []): array {
    $request = Request::create('/whats360/webhook', 'POST', [], [], [], [], $body);
    foreach ($headers as $name => $value) {
      $request->headers->set($name, $value);
    }
    $controller = $this->container->get('whats360_order_alerts.webhook_controller');
    $response = $controller->handle($request);
    return [$response->getStatusCode(), json_decode((string) $response->getContent(), TRUE)];
  }

  /**
   * A disabled webhook answers 404 and dispatches nothing.
   */
  public function testDisabled(): void {
    [$code] = $this->post('{"type":"new_incoming_message"}');
    $this->assertSame(404, $code);
    $this->assertSame([], $this->captured);
  }

  /**
   * A wrong secret is refused.
   */
  public function testWrongSecret(): void {
    $this->config('whats360_order_alerts.settings')
      ->set('webhook_enabled', 1)
      ->set('webhook_secret', 'top-secret')
      ->save();
    [$code] = $this->post('{"type":"new_incoming_message"}', ['X-Webhook-Secret' => 'nope']);
    $this->assertSame(403, $code);
    $this->assertSame([], $this->captured);
  }

  /**
   * A correct secret with a known type dispatches the event.
   */
  public function testAccepted(): void {
    $this->config('whats360_order_alerts.settings')
      ->set('webhook_enabled', 1)
      ->set('webhook_secret', 'top-secret')
      ->save();
    [$code, $body] = $this->post('{"type":"new_incoming_message","data":{"body":"hi"}}', ['X-Webhook-Secret' => 'top-secret']);
    $this->assertSame(200, $code);
    $this->assertTrue($body['ok']);
    $this->assertSame(['new_incoming_message'], $this->captured);
  }

  /**
   * An unknown type is accepted but ignored.
   */
  public function testUnknownTypeIgnored(): void {
    $this->config('whats360_order_alerts.settings')
      ->set('webhook_enabled', 1)
      ->set('webhook_secret', 'top-secret')
      ->save();
    [$code, $body] = $this->post('{"type":"something_else"}', ['X-Webhook-Secret' => 'top-secret']);
    $this->assertSame(200, $code);
    $this->assertTrue($body['ignored']);
    $this->assertSame([], $this->captured);
  }

  /**
   * Bad JSON is refused.
   */
  public function testBadJson(): void {
    $this->config('whats360_order_alerts.settings')
      ->set('webhook_enabled', 1)
      ->set('webhook_secret', 'top-secret')
      ->save();
    [$code] = $this->post('not json', ['X-Webhook-Secret' => 'top-secret']);
    $this->assertSame(400, $code);
  }

}
