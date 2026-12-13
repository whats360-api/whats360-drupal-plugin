<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\whats360_order_alerts\Event\Whats360WebhookEvent;
use Drupal\whats360_order_alerts\Service\Redactor;
use Drupal\whats360_order_alerts\Service\Settings;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Receives the events Whats360 sends to this site.
 */
final class WebhookController extends ControllerBase {

  /**
   * The triggers the module accepts.
   */
  public const TYPES = [
    'new_incoming_message',
    'outgoing_message_sent',
    'message_send_failed',
    'subscription_ending',
    'numbered_option_reply',
  ];

  /**
   * Constructs the controller.
   */
  public function __construct(
    protected Settings $settings,
    protected EventDispatcherInterface $eventDispatcher,
    protected Redactor $redactor,
    protected LoggerInterface $logger,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new self(
      $container->get('whats360_order_alerts.settings'),
      $container->get('event_dispatcher'),
      $container->get('whats360_order_alerts.redactor'),
      $container->get('logger.channel.whats360_order_alerts'),
    );
  }

  /**
   * Handles one webhook delivery.
   */
  public function handle(Request $request): JsonResponse {
    if (!$this->settings->get('webhook_enabled', FALSE)) {
      return new JsonResponse(['ok' => FALSE, 'error' => 'disabled'], 404);
    }
    $secret = trim((string) $this->settings->get('webhook_secret', ''));
    if ($secret === '') {
      return new JsonResponse(['ok' => FALSE, 'error' => 'no_secret'], 403);
    }
    $given = (string) $request->headers->get('X-Webhook-Secret', (string) $request->query->get('secret', ''));
    if (!hash_equals($secret, $given)) {
      $this->logger->warning('Whats360 webhook refused: the secret did not match.');
      return new JsonResponse(['ok' => FALSE, 'error' => 'forbidden'], 403);
    }

    $payload = json_decode((string) $request->getContent(), TRUE);
    if (!is_array($payload)) {
      return new JsonResponse(['ok' => FALSE, 'error' => 'bad_json'], 400);
    }
    $type = (string) ($payload['type'] ?? $payload['event'] ?? '');
    if (!in_array($type, self::TYPES, TRUE)) {
      $this->logger->notice('Whats360 webhook with an unknown type: @type', ['@type' => $this->redactor->redact($type)]);
      return new JsonResponse(['ok' => TRUE, 'ignored' => TRUE]);
    }

    $this->logger->info('Whats360 webhook received: @type', ['@type' => $type]);
    $this->eventDispatcher->dispatch(new Whats360WebhookEvent($type, $payload), Whats360WebhookEvent::EVENT_NAME);

    return new JsonResponse(['ok' => TRUE]);
  }

}
