<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\whats360_order_alerts\Service\LogRepository;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Reports on the message log.
 */
final class ReportsController extends ControllerBase {

  /**
   * Constructs the controller.
   */
  public function __construct(
    protected LogRepository $log,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new self($container->get('whats360_order_alerts.log_repository'));
  }

  /**
   * Shows the counts per status and per day.
   */
  public function overview(): array {
    $build = [];
    $counts = $this->log->countByStatus();
    $build['totals'] = [
      '#type' => 'table',
      '#header' => [$this->t('Status'), $this->t('Messages')],
      '#rows' => [
        [['#plain_text' => $this->t('Queued')->render()], ['#plain_text' => (string) ($counts['queued'] ?? 0)]],
        [['#plain_text' => $this->t('Sent')->render()], ['#plain_text' => (string) ($counts['sent'] ?? 0)]],
        [['#plain_text' => $this->t('Failed')->render()], ['#plain_text' => (string) ($counts['failed'] ?? 0)]],
        [['#plain_text' => $this->t('Skipped')->render()], ['#plain_text' => (string) ($counts['skipped'] ?? 0)]],
        [['#plain_text' => $this->t('Unknown')->render()], ['#plain_text' => (string) ($counts['unknown'] ?? 0)]],
      ],
    ];

    $rows = [];
    foreach ($this->log->countByDay(7) as $day => $day_counts) {
      $rows[] = [
        ['#plain_text' => (string) $day],
        ['#plain_text' => (string) ($day_counts['sent'] ?? 0)],
        ['#plain_text' => (string) ($day_counts['failed'] ?? 0)],
        ['#plain_text' => (string) ($day_counts['skipped'] ?? 0)],
        ['#plain_text' => (string) ($day_counts['unknown'] ?? 0)],
      ];
    }
    $build['days'] = [
      '#type' => 'table',
      '#header' => [
        $this->t('Day'),
        $this->t('Sent'),
        $this->t('Failed'),
        $this->t('Skipped'),
        $this->t('Unknown'),
      ],
      '#rows' => $rows,
      '#empty' => $this->t('No messages in the last seven days.'),
    ];
    $build['#cache'] = ['max-age' => 0];
    return $build;
  }

}
