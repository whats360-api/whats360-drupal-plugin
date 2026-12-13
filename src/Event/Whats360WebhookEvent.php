<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Event;

use Drupal\Component\EventDispatcher\Event;

/**
 * One event received from Whats360 on the incoming webhook.
 *
 * The documented triggers are new_incoming_message, outgoing_message_sent,
 * message_send_failed, subscription_ending and numbered_option_reply.
 */
class Whats360WebhookEvent extends Event {

  /**
   * The event name.
   */
  public const EVENT_NAME = 'whats360_order_alerts.webhook';

  /**
   * Constructs the event.
   */
  public function __construct(
    protected string $type,
    protected array $payload,
  ) {}

  /**
   * Gets the trigger type, for example new_incoming_message.
   */
  public function getType(): string {
    return $this->type;
  }

  /**
   * Gets the payload as received.
   */
  public function getPayload(): array {
    return $this->payload;
  }

}
