<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\whats360_order_alerts\Api\Whats360ClientInterface;
use Drupal\whats360_order_alerts\Service\Settings;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Lists the campaigns of the configured device.
 */
final class CampaignsController extends ControllerBase {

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
   * Lists the campaigns with their status.
   */
  public function overview(): array {
    $build = [];
    $device = $this->settings->getInstanceId();
    if ($this->settings->getToken() === '' || $device === '') {
      $build['notice'] = ['#markup' => '<p>' . $this->t('Save an API token and a device first.') . '</p>'];
      return $build;
    }

    $list = $this->client->listCampaigns($device);
    if (!$list->ok) {
      $build['error'] = [
        '#markup' => '<p>' . $this->t('The service did not answer: @error', ['@error' => $list->error]) . '</p>',
      ];
      return $build;
    }

    $campaigns = $list->data['campaigns'] ?? $list->data['data'] ?? [];
    $header = [
      $this->t('Campaign'),
      $this->t('Name'),
      $this->t('Status'),
      $this->t('Sent'),
      $this->t('Total'),
    ];
    $rows = [];
    foreach ((array) $campaigns as $campaign) {
      $id = (string) ($campaign['id'] ?? $campaign['campaign_id'] ?? '');
      $status = $id === '' ? NULL : $this->client->campaignStatus($device, $id);
      $data = $status && $status->ok ? $status->data : [];
      $rows[] = [
        'id' => ['#plain_text' => $id],
        'name' => ['#plain_text' => (string) ($campaign['name'] ?? '')],
        'status' => ['#plain_text' => (string) ($data['status'] ?? $campaign['status'] ?? '')],
        'sent' => ['#plain_text' => (string) ($data['sent'] ?? $data['sent_count'] ?? '')],
        'total' => ['#plain_text' => (string) ($data['total'] ?? $data['recipients_count'] ?? '')],
      ];
    }

    $build['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#empty' => $this->t('No campaigns on this device.'),
    ];
    $build['links'] = [
      '#markup' => '<p>' . $this->t('Create a campaign or change its state from the campaign forms.') . '</p>',
    ];
    $build['#cache'] = ['max-age' => 0];
    return $build;
  }

}
