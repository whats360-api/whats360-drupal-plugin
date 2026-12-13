<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Service;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Database\IntegrityConstraintViolationException;
use Drupal\Core\Database\Statement\FetchAs;

/**
 * Reads and writes the message log and the send claims.
 *
 * The statuses are the ones the Whats360 plugins use: queued, sent, failed,
 * skipped and unknown.
 */
class LogRepository {

  /**
   * The log table.
   */
  public const LOG_TABLE = 'whats360_order_alerts_log';

  /**
   * The claim table.
   */
  public const CLAIM_TABLE = 'whats360_order_alerts_claim';

  /**
   * Seconds an in-flight claim may sit before it is treated as abandoned.
   */
  public const PENDING_TTL = 1800;

  /**
   * Hours a finished claim is kept.
   */
  public const KEEP_HOURS = 48;

  /**
   * Constructs the repository.
   */
  public function __construct(
    protected Connection $database,
    protected TimeInterface $time,
    protected ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Inserts one log row and returns its ID.
   */
  public function insert(array $row): int {
    $row += [
      'created' => $this->time->getRequestTime(),
      'event_key' => '',
      'status' => 'failed',
      'attempts' => 0,
    ];
    return (int) $this->database->insert(self::LOG_TABLE)
      ->fields($row)
      ->execute();
  }

  /**
   * Updates one log row.
   */
  public function update(int $id, array $fields): void {
    if ($fields === []) {
      return;
    }
    $this->database->update(self::LOG_TABLE)
      ->fields($fields)
      ->condition('id', $id)
      ->execute();
  }

  /**
   * Returns whether a matching skip row was already written recently.
   */
  public function hasRecentSkip(int $order_id, string $event_key, string $reason, int $window = 3600): bool {
    $query = $this->database->select(self::LOG_TABLE, 'l')
      ->condition('order_id', $order_id)
      ->condition('event_key', $event_key)
      ->condition('status', 'skipped')
      ->condition('reason', $reason)
      ->condition('created', $this->time->getRequestTime() - $window, '>=');
    $query->addExpression('COUNT(1)');
    return (int) $query->execute()->fetchField() > 0;
  }

  /**
   * Tries to claim a fingerprint.
   *
   * The claim is a single INSERT against a primary key, so exactly one caller
   * can take it; every other caller reads the state already stored.
   *
   * @return string
   *   'claimed' when this caller now owns the fingerprint, otherwise the state
   *   already stored: 'pending', 'sent' or 'unknown'.
   */
  public function claim(string $fingerprint, array $meta = []): string {
    $now = $this->time->getRequestTime();
    try {
      $this->database->insert(self::CLAIM_TABLE)
        ->fields([
          'fingerprint' => $fingerprint,
          'state' => 'pending',
          'created' => $now,
          'changed' => $now,
          'order_id' => $meta['order_id'] ?? NULL,
          'event_key' => $meta['event_key'] ?? '',
        ])
        ->execute();
      return 'claimed';
    }
    catch (IntegrityConstraintViolationException $e) {
      $state = $this->database->select(self::CLAIM_TABLE, 'c')
        ->fields('c', ['state'])
        ->condition('fingerprint', $fingerprint)
        ->execute()
        ->fetchField();
      return is_string($state) && $state !== '' ? $state : 'pending';
    }
  }

  /**
   * Stores the state of a claim.
   */
  public function setClaimState(string $fingerprint, string $state): void {
    $this->database->update(self::CLAIM_TABLE)
      ->fields(['state' => $state, 'changed' => $this->time->getRequestTime()])
      ->condition('fingerprint', $fingerprint)
      ->execute();
  }

  /**
   * Releases a claim so a later attempt can take it again.
   */
  public function releaseClaim(string $fingerprint): void {
    $this->database->delete(self::CLAIM_TABLE)
      ->condition('fingerprint', $fingerprint)
      ->execute();
  }

  /**
   * Releases claims stuck in flight, for example after a fatal error.
   */
  public function releaseStaleClaims(int $seconds = self::PENDING_TTL): int {
    return (int) $this->database->delete(self::CLAIM_TABLE)
      ->condition('state', 'pending')
      ->condition('changed', $this->time->getRequestTime() - $seconds, '<')
      ->execute();
  }

  /**
   * Deletes finished claims after the keep window.
   */
  public function pruneClaims(): int {
    return (int) $this->database->delete(self::CLAIM_TABLE)
      ->condition('state', ['sent', 'unknown'], 'IN')
      ->condition('changed', $this->time->getRequestTime() - (self::KEEP_HOURS * 3600), '<')
      ->execute();
  }

  /**
   * Deletes log rows older than the retention period.
   */
  public function pruneOldEntries(): int {
    $days = $this->configFactory->get(Settings::CONFIG_NAME)->get('retention_days') ?? 30;
    $days = max(1, min(365, (int) $days));
    return (int) $this->database->delete(self::LOG_TABLE)
      ->condition('created', $this->time->getRequestTime() - ($days * 86400), '<')
      ->execute();
  }

  /**
   * Closes queued rows whose queue item never came back.
   */
  public function closeOrphanQueued(int $age = 3600): int {
    return (int) $this->database->update(self::LOG_TABLE)
      ->fields(['status' => 'failed', 'reason' => 'queue_lost'])
      ->condition('status', 'queued')
      ->condition('created', $this->time->getRequestTime() - $age, '<')
      ->execute();
  }

  /**
   * Builds the filtered query used by the log page.
   */
  protected function buildQuery(array $filters) {
    $query = $this->database->select(self::LOG_TABLE, 'l');
    if (!empty($filters['status'])) {
      $query->condition('status', $filters['status']);
    }
    if (!empty($filters['event_key'])) {
      $query->condition('event_key', $filters['event_key']);
    }
    if (!empty($filters['order_id'])) {
      $query->condition('order_id', (int) $filters['order_id']);
    }
    return $query;
  }

  /**
   * Loads log rows, newest first.
   */
  public function getEntries(array $filters = [], int $limit = 50, int $offset = 0): array {
    $query = $this->buildQuery($filters);
    $query->fields('l')
      ->orderBy('created', 'DESC')
      ->orderBy('id', 'DESC')
      ->range($offset, $limit);
    return $query->execute()->fetchAll(FetchAs::Associative);
  }

  /**
   * Counts log rows that match the filters.
   */
  public function countEntries(array $filters = []): int {
    $query = $this->buildQuery($filters);
    $query->addExpression('COUNT(1)');
    return (int) $query->execute()->fetchField();
  }

  /**
   * Counts rows per day and status for the last N days.
   *
   * @return array
   *   Keyed by Y-m-d, each with sent, failed, skipped, unknown and queued.
   */
  public function countByDay(int $days = 7): array {
    $since = $this->time->getRequestTime() - ($days * 86400);
    $query = $this->database->select(self::LOG_TABLE, 'l');
    $query->fields('l', ['created', 'status']);
    $query->condition('created', $since, '>=');
    $rows = $query->execute()->fetchAll(FetchAs::Associative);
    // The day is computed in PHP, so the query works on every database.
    $out = [];
    foreach ($rows as $row) {
      $day = gmdate('Y-m-d', (int) $row['created']);
      $status = (string) $row['status'];
      $out[$day][$status] = ($out[$day][$status] ?? 0) + 1;
    }
    krsort($out);
    return $out;
  }

  /**
   * Counts rows per status, for the whole table.
   */
  public function countByStatus(): array {
    $query = $this->database->select(self::LOG_TABLE, 'l');
    $query->addField('l', 'status');
    $query->addExpression('COUNT(1)', 'total');
    $query->groupBy('status');
    $counts = ['queued' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0, 'unknown' => 0];
    foreach ($query->execute()->fetchAll(FetchAs::Associative) as $row) {
      $counts[(string) $row['status']] = (int) $row['total'];
    }
    return $counts;
  }

}
