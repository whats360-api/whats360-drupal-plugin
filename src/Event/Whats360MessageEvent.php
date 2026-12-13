<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Event;

use Drupal\whats360_order_alerts\Integration\OrderSnapshot;
use Drupal\Component\EventDispatcher\Event;

/**
 * Allows other modules to change a Whats360 message before it is queued.
 */
class Whats360MessageEvent extends Event {

  /**
   * The event name.
   */
  public const EVENT_NAME = 'whats360_order_alerts.message';

  /**
   * Constructs the event.
   *
   * @param \Drupal\whats360_order_alerts\Integration\OrderSnapshot $order
   *   The order the message is about.
   * @param string $eventKey
   *   The module event key, for example order_placed.
   * @param string $message
   *   The rendered message.
   * @param array $context
   *   Extra context values, such as payment_amount.
   */
  public function __construct(
    protected OrderSnapshot $order,
    protected string $eventKey,
    protected string $message,
    protected array $context = [],
  ) {}

  /**
   * Gets the order.
   */
  public function getOrder(): OrderSnapshot {
    return $this->order;
  }

  /**
   * Gets the module event key.
   */
  public function getEventKey(): string {
    return $this->eventKey;
  }

  /**
   * Gets the message.
   */
  public function getMessage(): string {
    return $this->message;
  }

  /**
   * Sets the message.
   */
  public function setMessage(string $message): void {
    $this->message = $message;
  }

  /**
   * Gets the context.
   */
  public function getContext(): array {
    return $this->context;
  }

}
