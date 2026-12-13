<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\EventSubscriber;

use Drupal\commerce_shipping\Entity\ShipmentInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\state_machine\Event\WorkflowTransitionEvent;
use Drupal\whats360_order_alerts\Integration\Commerce\CommerceOrderIntegration;
use Drupal\whats360_order_alerts\Service\SendService;
use Drupal\whats360_order_alerts\Service\Settings;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Turns a shipped Commerce shipment into a queued Whats360 message.
 *
 * This subscriber only does anything when commerce_shipping is installed and
 * a shipment actually moves to the shipped state.
 */
class ShipmentSubscriber implements EventSubscriberInterface {

  /**
   * Constructs the subscriber.
   */
  public function __construct(
    protected SendService $sendService,
    protected Settings $settings,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected CommerceOrderIntegration $integration,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    if (!interface_exists(ShipmentInterface::class)) {
      return [];
    }
    return [
      'commerce_shipment.post_transition' => ['onShipmentTransition', 0],
    ];
  }

  /**
   * Reacts to a shipment that moved to the shipped state.
   */
  public function onShipmentTransition(WorkflowTransitionEvent $event): void {
    $shipment = $event->getEntity();
    if (!$shipment instanceof ShipmentInterface) {
      return;
    }
    $to_state = (string) $event->getTransition()->getToState()->getId();
    if ($to_state !== 'shipped') {
      return;
    }
    $order = $shipment->getOrder();
    if (!$order) {
      return;
    }
    $tracking = (string) $shipment->getTrackingCode();
    $context = [
      'tracking_link' => $tracking,
      'status' => 'shipped',
      'extra' => 'shipment:' . (string) $shipment->id(),
    ];
    try {
      $this->sendService->handle($this->integration->snapshot($order), 'order_shipped', $context);
    }
    catch (\Throwable $e) {
      // A notification must never break the shipment flow.
    }
  }

}
