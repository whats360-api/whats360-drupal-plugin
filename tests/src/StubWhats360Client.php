<?php

declare(strict_types=1);

namespace Drupal\Tests\whats360_order_alerts;

use Drupal\whats360_order_alerts\Api\ApiResult;
use Drupal\whats360_order_alerts\Api\SendResult;
use Drupal\whats360_order_alerts\Api\Whats360ClientInterface;

/**
 * A client double that records the calls it received.
 */
class StubWhats360Client implements Whats360ClientInterface {

  /**
   * The result every send returns.
   */
  public ?SendResult $result = NULL;

  /**
   * Whether a send was attempted.
   */
  public bool $called = FALSE;

  /**
   * The messages that were sent.
   */
  public array $messages = [];

  /**
   * Constructs the stub.
   */
  public function __construct(?SendResult $result = NULL) {
    $this->result = $result;
  }

  /**
   * {@inheritdoc}
   */
  public function sendText(string $device_id, string $jid, string $message, string $idempotency_key = ''): SendResult {
    $this->called = TRUE;
    $this->messages[] = $message;
    return $this->result ?? new SendResult(SendResult::SENT, 200, '{}', 'stub-id');
  }

  /**
   * {@inheritdoc}
   */
  public function sendImage(string $device_id, string $jid, string $url, string $caption = ''): SendResult {
    return $this->sendText($device_id, $jid, $caption);
  }

  /**
   * {@inheritdoc}
   */
  public function sendVideo(string $device_id, string $jid, string $url, string $caption = ''): SendResult {
    return $this->sendText($device_id, $jid, $caption);
  }

  /**
   * {@inheritdoc}
   */
  public function sendAudio(string $device_id, string $jid, string $url): SendResult {
    return $this->sendText($device_id, $jid, '');
  }

  /**
   * {@inheritdoc}
   */
  public function sendDocument(string $device_id, string $jid, string $url, string $caption = ''): SendResult {
    return $this->sendText($device_id, $jid, $caption);
  }

  /**
   * {@inheritdoc}
   */
  public function listCampaigns(string $device_id): ApiResult {
    return new ApiResult(TRUE, 200, ['campaigns' => []]);
  }

  /**
   * {@inheritdoc}
   */
  public function campaignStatus(string $device_id, string $campaign_id): ApiResult {
    return new ApiResult(TRUE, 200, ['status' => 'running']);
  }

  /**
   * {@inheritdoc}
   */
  public function createCampaign(string $device_id, array $fields): ApiResult {
    return new ApiResult(TRUE, 200, []);
  }

  /**
   * {@inheritdoc}
   */
  public function addCampaignRecipients(string $device_id, string $campaign_id, array $recipients): ApiResult {
    return new ApiResult(TRUE, 200, []);
  }

  /**
   * {@inheritdoc}
   */
  public function startCampaign(string $device_id, string $campaign_id): ApiResult {
    return new ApiResult(TRUE, 200, []);
  }

  /**
   * {@inheritdoc}
   */
  public function pauseCampaign(string $device_id, string $campaign_id): ApiResult {
    return new ApiResult(TRUE, 200, []);
  }

  /**
   * {@inheritdoc}
   */
  public function resumeCampaign(string $device_id, string $campaign_id): ApiResult {
    return new ApiResult(TRUE, 200, []);
  }

  /**
   * {@inheritdoc}
   */
  public function stopCampaign(string $device_id, string $campaign_id): ApiResult {
    return new ApiResult(TRUE, 200, []);
  }

  /**
   * {@inheritdoc}
   */
  public function deleteCampaign(string $device_id, string $campaign_id): ApiResult {
    return new ApiResult(TRUE, 200, []);
  }

  /**
   * {@inheritdoc}
   */
  public function listInstances(): ApiResult {
    return new ApiResult(TRUE, 200, ['instances' => []]);
  }

  /**
   * {@inheritdoc}
   */
  public function instanceStatus(string $device_id): ApiResult {
    return new ApiResult(TRUE, 200, ['status' => 'connected']);
  }

  /**
   * {@inheritdoc}
   */
  public function instanceQr(string $device_id): ApiResult {
    return new ApiResult(TRUE, 200, []);
  }

  /**
   * {@inheritdoc}
   */
  public function instanceQrPage(string $device_id): ApiResult {
    return new ApiResult(TRUE, 200, []);
  }

  /**
   * {@inheritdoc}
   */
  public function createInstance(string $id, string $name = ''): ApiResult {
    return new ApiResult(TRUE, 200, []);
  }

  /**
   * {@inheritdoc}
   */
  public function connectInstance(string $device_id): ApiResult {
    return new ApiResult(TRUE, 200, []);
  }

  /**
   * {@inheritdoc}
   */
  public function disconnectInstance(string $device_id): ApiResult {
    return new ApiResult(TRUE, 200, []);
  }

  /**
   * {@inheritdoc}
   */
  public function deleteInstance(string $device_id): ApiResult {
    return new ApiResult(TRUE, 200, []);
  }

}
