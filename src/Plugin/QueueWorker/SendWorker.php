<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Plugin\QueueWorker;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Queue\Attribute\QueueWorker;
use Drupal\Core\Queue\QueueFactory;
use Drupal\Core\Queue\QueueWorkerBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\whats360_order_alerts\Api\SendResult;
use Drupal\whats360_order_alerts\Api\Whats360ClientInterface;
use Drupal\whats360_order_alerts\Service\LogRepository;
use Drupal\whats360_order_alerts\Service\SendService;
use Drupal\whats360_order_alerts\Service\Settings;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Sends one queued Whats360 message.
 */
#[QueueWorker(
  id: 'whats360_order_alerts_send',
  title: new TranslatableMarkup('Whats360 order alert sender'),
  cron: ['time' => 60],
)]
final class SendWorker extends QueueWorkerBase implements ContainerFactoryPluginInterface {

  /**
   * Maximum length of the stored API response.
   */
  protected const MAX_RESPONSE_LENGTH = 4000;

  /**
   * Backoff between attempts, in seconds, keyed by attempt number.
   */
  protected const BACKOFF = [60, 300, 900];

  /**
   * Constructs the worker.
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected Settings $settings,
    protected Whats360ClientInterface $client,
    protected LogRepository $log,
    protected QueueFactory $queueFactory,
    protected TimeInterface $time,
    protected LoggerInterface $logger,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new self(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('whats360_order_alerts.settings'),
      $container->get('whats360_order_alerts.client'),
      $container->get('whats360_order_alerts.log_repository'),
      $container->get('queue'),
      $container->get('datetime.time'),
      $container->get('logger.channel.whats360_order_alerts'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function processItem($data): void {
    $order_id = (int) ($data['order_id'] ?? 0);
    $event_key = (string) ($data['event_key'] ?? '');
    $recipient = (string) ($data['recipient'] ?? '');
    $fingerprint = (string) ($data['fingerprint'] ?? '');
    $attempt = (int) ($data['attempt'] ?? 0);
    $next_attempt = (int) ($data['next_attempt'] ?? 0);
    $log_id = (int) ($data['log_id'] ?? 0);

    if ($order_id === 0 || $event_key === '' || $recipient === '' || $fingerprint === '') {
      return;
    }

    // A retry that is not due yet goes back into the queue untouched.
    if ($next_attempt > $this->time->getRequestTime()) {
      $this->queueFactory->get(SendService::QUEUE_NAME)->createItem($data);
      return;
    }

    $message = (string) ($data['message'] ?? '');
    $device = (string) ($data['device'] ?? '');
    if ($device === '') {
      $device = $this->settings->getInstanceId($event_key);
    }
    if ($message === '') {
      $this->close($log_id, ['status' => 'failed', 'reason' => 'empty_message', 'attempts' => $attempt]);
      return;
    }

    // Sandbox never reaches the network. The API reference does not document a
    // sandbox parameter, so the module does not rely on one: it stops here.
    if ($this->settings->isSandbox()) {
      $this->close($log_id, [
        'status' => 'skipped',
        'reason' => 'sandbox',
        'message' => $message,
        'device' => $device,
      ]);
      return;
    }

    $claim = $this->log->claim($fingerprint, ['order_id' => $order_id, 'event_key' => $event_key]);
    if ($claim !== 'claimed') {
      $reason = match ($claim) {
        'sent', 'unknown' => 'already_sent',
        default => 'in_progress',
      };
      $this->close($log_id, [
        'status' => 'skipped',
        'reason' => $reason,
        'message' => $message,
        'device' => $device,
      ]);
      return;
    }

    try {
      $result = $this->client->sendText($device, $recipient, $message, substr($fingerprint, 0, 32));
    }
    catch (\Throwable $e) {
      // Nothing is known about the request, so the outcome is unknown and the
      // claim is kept: the message is never sent twice.
      $this->log->setClaimState($fingerprint, 'unknown');
      $this->logger->error('Whats360 send failed with an unexpected error: @message', ['@message' => $e->getMessage()]);
      $this->close($log_id, [
        'status' => 'unknown',
        'reason' => 'exception',
        'attempts' => $attempt + 1,
        'message' => $message,
        'device' => $device,
      ]);
      return;
    }

    if ($result->isSent()) {
      $this->log->setClaimState($fingerprint, 'sent');
      $this->close($log_id, [
        'status' => 'sent',
        'attempts' => $attempt + 1,
        'message' => $message,
        'device' => $device,
        'http_code' => $result->httpCode,
        'provider_message_id' => $result->messageId,
        'response' => $this->truncate($result->body),
      ]);
      return;
    }

    if ($result->outcome === SendResult::FAILED) {
      // Nothing reached the recipient, so the claim goes: the event can be
      // sent again, and a rate limited request is retried after a wait.
      $this->log->releaseClaim($fingerprint);
      $can_retry = $result->retryable && ($attempt + 1) < $this->settings->getRetries();
      if ($can_retry) {
        $data['attempt'] = $attempt + 1;
        $data['next_attempt'] = $this->time->getRequestTime() + $this->backoff($attempt);
        $this->queueFactory->get(SendService::QUEUE_NAME)->createItem($data);
      }
      $this->close($log_id, [
        'status' => 'failed',
        'reason' => $can_retry ? 'retry_scheduled' : 'permanent',
        'attempts' => $attempt + 1,
        'message' => $message,
        'device' => $device,
        'http_code' => $result->httpCode,
        'response' => $this->truncate($result->body),
      ]);
      return;
    }

    // Unknown: the service did not confirm the message. The claim is kept so it
    // is not sent again automatically and nobody receives it twice.
    $this->log->setClaimState($fingerprint, 'unknown');
    $this->close($log_id, [
      'status' => 'unknown',
      'reason' => 'unconfirmed',
      'attempts' => $attempt + 1,
      'message' => $message,
      'device' => $device,
      'http_code' => $result->httpCode,
      'response' => $this->truncate($result->body),
    ]);
  }

  /**
   * Updates the queued log row that belongs to this item.
   */
  protected function close(int $log_id, array $fields): void {
    if ($log_id === 0) {
      $this->log->insert($fields + ['status' => 'failed']);
      return;
    }
    $this->log->update($log_id, $fields);
  }

  /**
   * Gets the wait before the next attempt.
   */
  protected function backoff(int $attempt): int {
    return self::BACKOFF[min($attempt, count(self::BACKOFF) - 1)];
  }

  /**
   * Truncates a stored response.
   */
  protected function truncate(string $body): string {
    if (mb_strlen($body) > self::MAX_RESPONSE_LENGTH) {
      return mb_substr($body, 0, self::MAX_RESPONSE_LENGTH) . '...';
    }
    return $body;
  }

}
