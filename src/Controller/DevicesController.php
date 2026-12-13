<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\whats360_order_alerts\Api\Whats360ClientInterface;
use Drupal\whats360_order_alerts\Service\Settings;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Shows the devices on the account and their status.
 */
final class DevicesController extends ControllerBase {

  /**
   * Constructs the controller.
   */
  public function __construct(
    protected Whats360ClientInterface $client,
    protected Settings $settings,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new self(
      $container->get('whats360_order_alerts.client'),
      $container->get('whats360_order_alerts.settings'),
    );
  }

  /**
   * Lists the devices with their live status.
   */
  public function overview(): array {
    $build = [];
    if ($this->settings->getToken() === '') {
      $build['notice'] = ['#markup' => '<p>' . $this->t('Save an API token first.') . '</p>'];
      return $build;
    }

    $list = $this->client->listInstances();
    if (!$list->ok) {
      $build['error'] = [
        '#markup' => '<p>' . $this->t('The service did not answer: @error', ['@error' => $list->error]) . '</p>',
      ];
      return $build;
    }

    $header = [
      $this->t('Device'),
      $this->t('Name'),
      $this->t('Status'),
      $this->t('Phone'),
      $this->t('QR page'),
    ];
    $rows = [];
    foreach (($list->data['instances'] ?? []) as $instance) {
      $id = (string) ($instance['id'] ?? '');
      $status = $this->client->instanceStatus($id);
      $rows[] = [
        'id' => ['#plain_text' => $id],
        'name' => ['#plain_text' => (string) ($instance['name'] ?? '')],
        'status' => ['#plain_text' => $status->ok ? (string) ($status->data['status'] ?? ($instance['status'] ?? '')) : (string) $status->error],
        'phone' => ['#plain_text' => (string) ($instance['phone'] ?? '')],
        'qr' => ['#plain_text' => (string) ($status->data['qr_page'] ?? '')],
      ];
    }

    $build['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#empty' => $this->t('No devices on this account.'),
    ];
    $build['actions'] = [
      '#markup' => '<p>' . $this->t('Connect, disconnect and delete are on the device action form.') . '</p>',
    ];
    $build['#cache'] = ['max-age' => 0];

    return $build;
  }

}
