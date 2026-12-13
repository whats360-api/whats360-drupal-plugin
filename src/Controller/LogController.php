<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Datetime\DateFormatterInterface;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\whats360_order_alerts\Service\LogRepository;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Shows the message log.
 */
final class LogController extends ControllerBase {

  /**
   * Rows per page.
   */
  public const PER_PAGE = 50;

  /**
   * Constructs the controller.
   */
  public function __construct(
    protected LogRepository $log,
    protected DateFormatterInterface $dateFormatter,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new self(
      $container->get('whats360_order_alerts.log_repository'),
      $container->get('date.formatter'),
    );
  }

  /**
   * Builds the log page.
   */
  public function overview(Request $request): array {
    $status = (string) $request->query->get('status', '');
    $event_key = (string) $request->query->get('event', '');
    $order_id = (string) $request->query->get('order', '');
    $page = max(0, (int) $request->query->get('page', 0));

    $filters = array_filter([
      'status' => $status,
      'event_key' => $event_key,
      'order_id' => $order_id,
    ]);
    $rows = $this->log->getEntries($filters, self::PER_PAGE, $page * self::PER_PAGE);
    $counts = $this->log->countByStatus();

    $build['summary'] = [
      '#markup' => '<p>' . $this->t('Queued @queued · Sent @sent · Failed @failed · Skipped @skipped · Unknown @unknown', [
        '@queued' => $counts['queued'] ?? 0,
        '@sent' => $counts['sent'] ?? 0,
        '@failed' => $counts['failed'] ?? 0,
        '@skipped' => $counts['skipped'] ?? 0,
        '@unknown' => $counts['unknown'] ?? 0,
      ]) . '</p>',
    ];

    $build['filters'] = $this->buildFilters($status, $event_key, $order_id);

    $header = [
      $this->t('Time'),
      $this->t('Event'),
      $this->t('Order'),
      $this->t('Recipient'),
      $this->t('Status'),
      $this->t('Reason'),
      $this->t('Attempts'),
      $this->t('HTTP'),
      $this->t('Message ID'),
      $this->t('Message'),
      $this->t('Response'),
    ];
    $table_rows = [];
    foreach ($rows as $row) {
      $table_rows[] = [
        'time' => ['#plain_text' => $this->dateFormatter->format((int) $row['created'], 'short')],
        'event' => ['#plain_text' => (string) $row['event_key']],
        'order' => ['#plain_text' => (string) ($row['order_number'] ?? '')],
        'recipient' => ['#plain_text' => (string) ($row['recipient'] ?? '')],
        'status' => ['#plain_text' => (string) $row['status']],
        'reason' => ['#plain_text' => (string) ($row['reason'] ?? '')],
        'attempts' => ['#plain_text' => (string) ($row['attempts'] ?? '')],
        'http' => ['#plain_text' => (string) ($row['http_code'] ?? '')],
        'message_id' => [
          '#plain_text' => (string) ($row['provider_message_id'] ?? ''),
        ],
        'message' => ['#plain_text' => (string) ($row['message'] ?? '')],
        'response' => ['#plain_text' => (string) ($row['response'] ?? '')],
      ];
    }

    $build['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $table_rows,
      '#empty' => $this->t('No messages yet.'),
    ];
    $build['pager'] = [
      '#type' => 'pager',
      '#element' => 0,
    ];
    $build['#cache'] = ['max-age' => 0];

    return $build;
  }

  /**
   * Builds the filter links.
   */
  protected function buildFilters(string $status, string $event_key, string $order_id): array {
    $statuses = [
      '' => $this->t('All'),
      'queued' => $this->t('Queued'),
      'sent' => $this->t('Sent'),
      'failed' => $this->t('Failed'),
      'skipped' => $this->t('Skipped'),
      'unknown' => $this->t('Unknown'),
    ];
    $links = [];
    foreach ($statuses as $key => $label) {
      $query = array_filter(['status' => $key, 'event' => $event_key, 'order' => $order_id]);
      $links[] = Link::fromTextAndUrl($label, Url::fromRoute('whats360_order_alerts.log', [], ['query' => $query]))->toString();
    }
    return [
      '#markup' => '<p>' . implode(' · ', $links) . '</p>',
    ];
  }

}
