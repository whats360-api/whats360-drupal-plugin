<?php

declare(strict_types=1);

namespace Drupal\Tests\whats360_order_alerts\Kernel;

use Drupal\commerce_order\Entity\Order;
use Drupal\commerce_order\Entity\OrderItem;
use Drupal\commerce_price\Price;
use Drupal\Tests\commerce_order\Kernel\OrderKernelTestBase;
use Drupal\whats360_order_alerts\Api\SendResult;
use Drupal\whats360_order_alerts\Api\Whats360ClientInterface;
use Drupal\whats360_order_alerts\Service\SendService;

/**
 * Tests the order event to queued message flow against real Commerce.
 *
 * @group whats360_order_alerts
 */
class CommerceEventTest extends OrderKernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'whats360_order_alerts',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installSchema('whats360_order_alerts', [
      'whats360_order_alerts_log',
      'whats360_order_alerts_claim',
    ]);
    $this->installConfig(['whats360_order_alerts']);
    $this->config('whats360_order_alerts.settings')
      ->set('token', 'test-token')
      ->set('instance_id', 'device-1')
      ->set('recipients', '201030741766')
      ->set('terms_accepted', '1')
      ->set('events.order_placed.enabled', 1)
      ->save();
  }

  /**
   * Creates a draft order.
   */
  protected function createOrder(): Order {
    $order_item = OrderItem::create([
      'type' => 'default',
      'quantity' => 2,
      'unit_price' => new Price('10.00', 'USD'),
    ]);
    $order_item->save();
    $order = Order::create([
      'type' => 'default',
      'state' => 'draft',
      'mail' => 'buyer@example.com',
      'store_id' => $this->store->id(),
      'order_items' => [$order_item],
      'uid' => $this->user,
    ]);
    $order->save();
    return $order;
  }

  /**
   * Placing an order writes one queued row and one queue item.
   */
  public function testOrderPlacedQueuesOneMessage(): void {
    $order = $this->createOrder();
    $order->getState()->applyTransitionById('place');
    $order->save();

    $rows = $this->container->get('whats360_order_alerts.log_repository')->getEntries();
    $this->assertCount(1, $rows);
    $this->assertSame('queued', $rows[0]['status']);
    $this->assertSame('order_placed', $rows[0]['event_key']);
    $this->assertSame('201030741766@s.whatsapp.net', $rows[0]['recipient']);
    $this->assertStringContainsString('received successfully', (string) $rows[0]['message']);

    $queue = $this->container->get('queue')->get(SendService::QUEUE_NAME);
    $this->assertSame(1, $queue->numberOfItems());
  }

  /**
   * Saving an order again without a transition does not queue a second message.
   */
  public function testResaveDoesNotQueueAgain(): void {
    $order = $this->createOrder();
    $order->getState()->applyTransitionById('place');
    $order->save();
    $order->save();
    $order->save();

    $queue = $this->container->get('queue')->get(SendService::QUEUE_NAME);
    $this->assertSame(1, $queue->numberOfItems());
  }

  /**
   * The worker sends the queued message and closes the row as sent.
   */
  public function testWorkerSendsAndRecordsTheMessageId(): void {
    $this->useClient(new SendResult(SendResult::SENT, 200, '{"success":true,"response":{"id":"wamid.1"}}', 'wamid.1'));
    $order = $this->createOrder();
    $order->getState()->applyTransitionById('place');
    $order->save();

    $this->processQueue();

    $rows = $this->container->get('whats360_order_alerts.log_repository')->getEntries();
    $this->assertSame('sent', $rows[0]['status']);
    $this->assertSame('wamid.1', $rows[0]['provider_message_id']);
    $this->assertSame(200, (int) $rows[0]['http_code']);
  }

  /**
   * A refused message is not retried and the claim is released.
   */
  public function testRefusedMessageIsNotRetried(): void {
    $this->useClient(new SendResult(SendResult::FAILED, 401, '{"success":false,"error":"bad token"}', '', 'bad token', FALSE));
    $order = $this->createOrder();
    $order->getState()->applyTransitionById('place');
    $order->save();
    $this->processQueue();

    $rows = $this->container->get('whats360_order_alerts.log_repository')->getEntries();
    $this->assertSame('failed', $rows[0]['status']);
    $this->assertSame('permanent', $rows[0]['reason']);
    $this->assertSame(0, $this->container->get('queue')->get(SendService::QUEUE_NAME)->numberOfItems());
  }

  /**
   * An unconfirmed message keeps its claim and is not sent again.
   */
  public function testUnknownOutcomeKeepsTheClaim(): void {
    $this->useClient(new SendResult(SendResult::UNKNOWN, 503, 'gateway', '', 'gateway', FALSE));
    $order = $this->createOrder();
    $order->getState()->applyTransitionById('place');
    $order->save();
    $this->processQueue();

    $rows = $this->container->get('whats360_order_alerts.log_repository')->getEntries();
    $this->assertSame('unknown', $rows[0]['status']);
    $fingerprint = (string) $rows[0]['fingerprint'];
    $this->assertNotSame('claimed', $this->container->get('whats360_order_alerts.log_repository')->claim($fingerprint));
  }

  /**
   * Sandbox mode records the message and sends nothing.
   */
  public function testSandboxNeverSends(): void {
    $called = FALSE;
    $this->useClient(NULL, $called);
    $this->config('whats360_order_alerts.settings')->set('sandbox', 1)->save();
    $order = $this->createOrder();
    $order->getState()->applyTransitionById('place');
    $order->save();
    $this->processQueue();

    $rows = $this->container->get('whats360_order_alerts.log_repository')->getEntries();
    $this->assertSame('skipped', $rows[0]['status']);
    $this->assertSame('sandbox', $rows[0]['reason']);
    $this->assertFalse($called);
  }

  /**
   * Swaps the HTTP client for a stub.
   */
  protected function useClient(?SendResult $result, bool &$called = FALSE): void {
    $client = new class($result, $called) implements Whats360ClientInterface {

      /**
       * Constructs the stub.
       */
      public function __construct(
        protected ?SendResult $result,
        protected bool &$called,
      ) {}

      /**
       * {@inheritdoc}
       */
      public function sendText(string $device_id, string $jid, string $message, string $idempotency_key = ''): SendResult {
        $this->called = TRUE;
        return $this->result ?? new SendResult(SendResult::SENT, 200, '{}', '');
      }

    };
    $this->container->set('whats360_order_alerts.client', $client);
  }

  /**
   * Processes every queued item once.
   */
  protected function processQueue(): void {
    $queue = $this->container->get('queue')->get(SendService::QUEUE_NAME);
    $worker = $this->container->get('plugin.manager.queue_worker')->createInstance(SendService::QUEUE_NAME);
    while ($item = $queue->claimItem()) {
      $worker->processItem($item->data);
      $queue->deleteItem($item);
    }
  }

}
