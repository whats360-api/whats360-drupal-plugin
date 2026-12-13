<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\EventSubscriber;

use Drupal\commerce_payment\Entity\PaymentInterface;
use Drupal\commerce_payment\Event\FailedPaymentEvent;
use Drupal\commerce_payment\Event\PaymentEvent;
use Drupal\commerce_payment\Event\PaymentEvents;
use Drupal\state_machine\Event\WorkflowTransitionEvent;
use Drupal\whats360_order_alerts\Integration\Commerce\CommerceOrderIntegration;
use Drupal\whats360_order_alerts\Service\SendService;
use Drupal\whats360_order_alerts\Service\Settings;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Turns Commerce payment events into queued Whats360 messages.
 *
 * A payment that is created already refunded, and a payment that moves to a
 * refunded state, are both read here. A payment that reaches "completed" is
 * not announced on its own: the order becoming fully paid is what the
 * merchant sees, and that is the order_paid event.
 */
class PaymentSubscriber implements EventSubscriberInterface {

  /**
   * States that mean money went back to the customer.
   */
  public const REFUNDED_STATES = ['refunded', 'partially_refunded'];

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
      PaymentEvents::PAYMENT_INSERT => ['onPaymentInsert', 0],
      'commerce_payment.post_transition' => ['onPaymentTransition', 0],
      PaymentEvents::PAYMENT_FAILURE => ['onPaymentFailure', 0],
    ];
  }

  /**
   * Reacts to a payment created in a refunded state.
   */
  public function onPaymentInsert(PaymentEvent $event): void {
    $payment = $event->getPayment();
    if (in_array((string) $payment->getState()->getId(), self::REFUNDED_STATES, TRUE)) {
      $this->handleRefund($payment);
    }
  }

  /**
   * Reacts to a payment that moved to a refunded state.
   */
  public function onPaymentTransition(WorkflowTransitionEvent $event): void {
    $payment = $event->getEntity();
    if (!$payment instanceof PaymentInterface) {
      return;
    }
    $to_state = (string) $event->getTransition()->getToState()->getId();
    if (!in_array($to_state, self::REFUNDED_STATES, TRUE)) {
      return;
    }
    $this->handleRefund($payment);
  }

  /**
   * Reacts to a failed payment attempt.
   *
   * FailedPaymentEvent::getPayment() may be NULL, so the order is read from the
   * event itself.
   */
  public function onPaymentFailure(FailedPaymentEvent $event): void {
    $order = $event->getOrder();
    $payment = $event->getPayment();
    $context = [
      'status' => 'failed',
      'extra' => 'attempt:' . gmdate('YmdHi'),
      'payment_id' => $payment ? (string) $payment->id() : '',
    ];
    try {
      $this->sendService->handle($this->integration->snapshot($order), 'order_failed', $context);
    }
    catch (\Throwable $e) {
      $this->logger->error('Whats360 could not queue a failed-payment message for order @order: @message', [
        '@order' => (string) $order->id(),
        '@message' => $e->getMessage(),
      ]);
    }
  }

  /**
   * Queues the order_refunded message once per payment.
   */
  protected function handleRefund(PaymentInterface $payment): void {
    $order = $payment->getOrder();
    if (!$order) {
      return;
    }
    $context = [
      'status' => (string) $payment->getState()->getId(),
      'extra' => 'payment:' . (string) $payment->id(),
    ];
    try {
      $this->sendService->handle($this->integration->snapshot($order), 'order_refunded', $context);
    }
    catch (\Throwable $e) {
      $this->logger->error('Whats360 could not queue a refund message for order @order: @message', [
        '@order' => (string) $order->id(),
        '@message' => $e->getMessage(),
      ]);
    }
  }

}
