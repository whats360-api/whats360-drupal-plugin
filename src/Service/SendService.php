<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Service;

use Drupal\Core\Queue\QueueFactory;
use Drupal\whats360_order_alerts\Integration\OrderSnapshot;

/**
 * Decides whether an order event becomes a message, and queues the work.
 *
 * Nothing is sent from here: this runs inside the request that saves the
 * order, so the HTTP call happens in the queue worker. The message is built
 * now, from the snapshot the integration handed over, and a queued row is
 * written before the item is queued: a message that never gets processed still
 * leaves a trace.
 */
class SendService {

  /**
   * The queue name.
   */
  public const QUEUE_NAME = 'whats360_order_alerts_send';

  /**
   * Constructs the service.
   */
  public function __construct(
    protected Settings $settings,
    protected LogRepository $log,
    protected RecipientResolver $recipients,
    protected MessageBuilder $messageBuilder,
    protected TemplateRenderer $renderer,
    protected QueueFactory $queueFactory,
  ) {}

  /**
   * Handles one order event.
   *
   * @param \Drupal\whats360_order_alerts\Integration\OrderSnapshot $order
   *   The order, as the integration saw it.
   * @param string $event_key
   *   The module event key.
   * @param array $context
   *   Extra context: status (the new state), extra (a discriminator such as
   *   the payment ID), tracking_link.
   */
  public function handle(OrderSnapshot $order, string $event_key, array $context = []): void {
    if (!$this->settings->isEventEnabled($event_key)) {
      return;
    }
    if ($order->orderId === '') {
      return;
    }

    $not_ready = $this->settings->getNotReadyReason($event_key);
    if ($not_ready !== '') {
      $this->logSkip($order, $event_key, $not_ready);
      return;
    }

    $resolved = $this->recipients->resolve($this->settings->getRecipients($event_key), $order->customerPhone);
    if ($resolved['jids'] === []) {
      $reason = $resolved['reason'] !== '' ? $resolved['reason'] : 'no_usable_recipient';
      $this->logSkip($order, $event_key, $reason, implode(', ', $resolved['invalid']));
      return;
    }

    $message = $this->messageBuilder->build($order, $event_key, $context);
    $problem = $this->renderer->problem($message);
    if ($problem !== '') {
      $this->logSkip($order, $event_key, $problem, '', $message);
      return;
    }

    $device = $this->settings->getInstanceId($event_key);
    $status = (string) ($context['status'] ?? '');
    $extra = (string) ($context['extra'] ?? '');
    $queue = $this->queueFactory->get(self::QUEUE_NAME);

    foreach ($resolved['jids'] as $jid) {
      $fingerprint = $this->fingerprint($event_key, $order->orderId, $jid, $status, $extra);
      $log_id = $this->log->insert([
        'event_key' => $event_key,
        'order_id' => (int) $order->orderId,
        'order_number' => $order->orderNumber,
        'recipient' => $jid,
        'status' => 'queued',
        'attempts' => 0,
        'message' => $message,
        'device' => $device,
        'fingerprint' => $fingerprint,
        'context' => $this->encodeContext($context),
      ]);
      $queue->createItem([
        'order_id' => (int) $order->orderId,
        'order_number' => $order->orderNumber,
        'event_key' => $event_key,
        'recipient' => $jid,
        'device' => $device,
        'fingerprint' => $fingerprint,
        'message' => $message,
        'attempt' => 0,
        'next_attempt' => 0,
        'log_id' => $log_id,
      ]);
    }
  }

  /**
   * Builds the deduplication fingerprint for one message.
   *
   * The order, the event, the new status, the recipient and the discriminator
   * are all in the hash, exactly like the Whats360 plugins: an order that goes
   * back to an earlier status is a new event, while the same event arriving
   * twice is the duplicate that is stopped.
   */
  public function fingerprint(string $event_key, string $entity_id, string $recipient, string $status = '', string $extra = '', string $integration = 'commerce'): string {
    return hash('sha256', implode('|', [$entity_id, $event_key, $status, $recipient, $extra, $integration]));
  }

  /**
   * Writes one skipped row, at most once an hour per reason.
   */
  public function logSkip(OrderSnapshot $order, string $event_key, string $reason, string $recipient = '', string $message = ''): void {
    $order_id = (int) $order->orderId;
    if ($this->log->hasRecentSkip($order_id, $event_key, $reason)) {
      return;
    }
    $this->log->insert([
      'event_key' => $event_key,
      'order_id' => $order_id,
      'order_number' => $order->orderNumber,
      'recipient' => $recipient,
      'status' => 'skipped',
      'reason' => $reason,
      'attempts' => 0,
      'message' => $message,
      'device' => $this->settings->getInstanceId($event_key),
    ]);
  }

  /**
   * Encodes the stored context, keeping it short and valid JSON.
   */
  protected function encodeContext(array $context): string {
    $safe = [];
    foreach ($context as $key => $value) {
      if (is_scalar($value) || $value === NULL) {
        $safe[(string) $key] = is_string($value) ? mb_substr($value, 0, 500) : $value;
      }
    }
    return (string) json_encode($safe, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  }

}
