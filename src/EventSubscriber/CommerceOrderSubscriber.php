<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\EventSubscriber;

use Drupal\commerce_order\Entity\OrderInterface;
use Drupal\commerce_order\Event\OrderEvent;
use Drupal\commerce_order\Event\OrderEvents;
use Drupal\state_machine\Event\WorkflowTransitionEvent;
use Drupal\whats360_order_alerts\Integration\Commerce\CommerceOrderIntegration;
use Drupal\whats360_order_alerts\Service\SendService;
use Drupal\whats360_order_alerts\Service\Settings;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Turns Commerce order events into queued Whats360 messages.
 *
 * The event keys are the ones the Whats360 plugins use. Commerce has fewer
 * order states than WooCommerce, so a transition is mapped to the family key
 * that means the same thing to the merchant.
 */
class CommerceOrderSubscriber implements EventSubscriberInterface {

  /**
   * States that mean "the order is being prepared".
   */
  public const PROCESSING_STATES = ['validation', 'fulfillment'];

  /**
   * Constructs the subscriber.
   */
  public function __construct(
    protected SendService $sendService,
    protected Settings $settings,
    protected LoggerInterface $logger,
    protected CommerceOrderIntegration $integration,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      'commerce_order.post_transition' => ['onOrderTransition', 0],
      OrderEvents::ORDER_PAID => ['onOrderPaid', 0],
    ];
  }

  /**
   * Reacts to an order state transition.
   */
  public function onOrderTransition(WorkflowTransitionEvent $event): void {
    $order = $event->getEntity();
    if (!$order instanceof OrderInterface) {
      return;
    }
    $transition_id = (string) $event->getTransition()->getId();
    $to_state = (string) $event->getTransition()->getToState()->getId();
    if ($transition_id === '') {
      return;
    }
    foreach ($this->mapTransition($transition_id, $to_state) as $event_key) {
      $this->handle($order, $event_key, [
        'status' => $to_state,
        'extra' => $transition_id . ':' . $to_state,
      ]);
    }
  }

  /**
   * Maps one transition to the module event keys it should fire.
   *
   * @param string $transition_id
   *   The workflow transition ID.
   * @param string $to_state
   *   The state the order moved to.
   *
   * @return string[]
   *   The event keys. A placement that lands in a preparing state fires both
   *   order_placed and order_processing, because it means both things.
   */
  public function mapTransition(string $transition_id, string $to_state): array {
    if ($transition_id === 'cancel' || $to_state === 'canceled') {
      return ['order_cancelled'];
    }
    if ($transition_id === 'place') {
      $keys = ['order_placed'];
      if (in_array($to_state, self::PROCESSING_STATES, TRUE)) {
        $keys[] = 'order_processing';
      }
      return $keys;
    }
    if ($to_state === 'completed') {
      return ['order_delivered'];
    }
    if (in_array($to_state, self::PROCESSING_STATES, TRUE)) {
      return ['order_processing'];
    }
    return ['order_status_changed'];
  }

  /**
   * Reacts to an order becoming fully paid.
   */
  public function onOrderPaid(OrderEvent $event): void {
    $order = $event->getOrder();
    $this->handle($order, 'order_paid', [
      'status' => (string) $order->getState()->getId(),
      'extra' => 'paid',
    ]);
  }

  /**
   * Queues the message, never letting a failure break the order save.
   */
  protected function handle(OrderInterface $order, string $event_key, array $context = []): void {
    try {
      $this->sendService->handle($this->integration->snapshot($order), $event_key, $context);
    }
    catch (\Throwable $e) {
      $this->logger->error('Whats360 could not queue an @event message for order @order: @message', [
        '@event' => $event_key,
        '@order' => (string) $order->id(),
        '@message' => $e->getMessage(),
      ]);
    }
  }

}
