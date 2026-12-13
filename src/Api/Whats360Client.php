<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Api;

use Drupal\whats360_order_alerts\Service\Redactor;
use Drupal\whats360_order_alerts\Service\Settings;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Log\LoggerInterface;

/**
 * The Whats360 API client.
 *
 * Only the documented GET endpoints are used. The API reference puts the token
 * in the query string, so the URL is redacted before anything is logged, and
 * sandbox mode never reaches this class: the caller stops before it.
 */
class Whats360Client implements Whats360ClientInterface {

  /**
   * Request timeout in seconds.
   */
  protected const TIMEOUT = 10;

  /**
   * Constructs the client.
   */
  public function __construct(
    protected ClientInterface $httpClient,
    protected LoggerInterface $logger,
    protected Settings $settings,
    protected Redactor $redactor,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function sendText(string $device_id, string $jid, string $message, string $idempotency_key = ''): SendResult {
    $options = ['headers' => []];
    $idempotency_key = strtolower(trim($idempotency_key));
    if ($idempotency_key !== '') {
      $options['headers']['Idempotency-Key'] = $idempotency_key;
    }
    $result = $this->call('send-text', [
      'instance_id' => $device_id,
      'jid' => $jid,
      'msg' => $message,
    ], $options);
    return $result instanceof SendResult
      ? $result
      : new SendResult(SendResult::UNKNOWN, NULL, '', '', $result->error);
  }

  /**
   * {@inheritdoc}
   */
  public function sendImage(string $device_id, string $jid, string $url, string $caption = ''): SendResult {
    return $this->sendMedia('send-image', 'imageurl', $device_id, $jid, $url, $caption);
  }

  /**
   * {@inheritdoc}
   */
  public function sendVideo(string $device_id, string $jid, string $url, string $caption = ''): SendResult {
    return $this->sendMedia('send-video', 'videourl', $device_id, $jid, $url, $caption);
  }

  /**
   * {@inheritdoc}
   */
  public function sendAudio(string $device_id, string $jid, string $url): SendResult {
    return $this->sendMedia('send-audio', 'audiourl', $device_id, $jid, $url, '');
  }

  /**
   * {@inheritdoc}
   */
  public function sendDocument(string $device_id, string $jid, string $url, string $caption = ''): SendResult {
    return $this->sendMedia('send-doc', 'docurl', $device_id, $jid, $url, $caption);
  }

  /**
   * {@inheritdoc}
   */
  public function listInstances(): ApiResult {
    return $this->deviceCall('instances', []);
  }

  /**
   * {@inheritdoc}
   */
  public function instanceStatus(string $device_id): ApiResult {
    return $this->deviceCall('instances/status', ['instance_id' => $device_id]);
  }

  /**
   * {@inheritdoc}
   */
  public function instanceQr(string $device_id): ApiResult {
    return $this->deviceCall('instances/qr', ['instance_id' => $device_id]);
  }

  /**
   * {@inheritdoc}
   */
  public function instanceQrPage(string $device_id): ApiResult {
    return $this->deviceCall('instances/qr-page', ['instance_id' => $device_id]);
  }

  /**
   * {@inheritdoc}
   */
  public function createInstance(string $id, string $name = ''): ApiResult {
    $params = ['id' => $id];
    if (trim($name) !== '') {
      $params['name'] = $name;
    }
    return $this->deviceCall('instances/create', $params);
  }

  /**
   * {@inheritdoc}
   */
  public function connectInstance(string $device_id): ApiResult {
    return $this->deviceCall('instances/connect', ['instance_id' => $device_id]);
  }

  /**
   * {@inheritdoc}
   */
  public function disconnectInstance(string $device_id): ApiResult {
    return $this->deviceCall('instances/disconnect', ['instance_id' => $device_id]);
  }

  /**
   * {@inheritdoc}
   */
  public function deleteInstance(string $device_id): ApiResult {
    return $this->deviceCall('instances/delete', ['instance_id' => $device_id]);
  }

  /**
   * Lists the campaigns of a device.
   *
   * @param string $device_id
   *   The device (instance) ID.
   */
  public function listCampaigns(string $device_id): ApiResult {
    return $this->deviceCall('campaigns', ['instance_id' => $device_id]);
  }

  /**
   * Reads the status and stats of one campaign.
   *
   * @param string $device_id
   *   The device (instance) ID.
   * @param string $campaign_id
   *   The campaign ID returned when the campaign was created.
   */
  public function campaignStatus(string $device_id, string $campaign_id): ApiResult {
    return $this->deviceCall('campaigns/status', [
      'instance_id' => $device_id,
      'campaign_id' => $campaign_id,
    ]);
  }

  /**
   * Creates a campaign.
   *
   * @param string $device_id
   *   The device (instance) ID.
   * @param array $fields
   *   Name and message_content are required; daily_limit, min_delay_ms,
   *   max_delay_ms, batch_size, batch_pause_min, send_hour_start,
   *   send_hour_end, variables and campaign_type are optional.
   */
  public function createCampaign(string $device_id, array $fields): ApiResult {
    $check = $this->checkCampaignFields($fields);
    if ($check !== '') {
      return new ApiResult(FALSE, NULL, [], $check);
    }
    return $this->campaignCall('campaigns/create', ['instance_id' => $device_id], $fields);
  }

  /**
   * Adds recipients to a campaign.
   *
   * @param string $device_id
   *   The device (instance) ID.
   * @param string $campaign_id
   *   The campaign ID returned when the campaign was created.
   * @param array $recipients
   *   Each item is ['phone' => string, 'name' => string, 'variables' => array].
   */
  public function addCampaignRecipients(string $device_id, string $campaign_id, array $recipients): ApiResult {
    if ($recipients === []) {
      return new ApiResult(FALSE, NULL, [], 'no_recipients');
    }
    foreach ($recipients as $recipient) {
      if (empty($recipient['phone'])) {
        return new ApiResult(FALSE, NULL, [], 'recipient_without_phone');
      }
    }
    return $this->campaignCall('campaigns/recipients', [
      'instance_id' => $device_id,
      'campaign_id' => $campaign_id,
    ], ['recipients' => array_values($recipients)]);
  }

  /**
   * Starts a campaign.
   */
  public function startCampaign(string $device_id, string $campaign_id): ApiResult {
    return $this->campaignCall('campaigns/start', $this->campaignParams($device_id, $campaign_id));
  }

  /**
   * Pauses a campaign.
   */
  public function pauseCampaign(string $device_id, string $campaign_id): ApiResult {
    return $this->campaignCall('campaigns/pause', $this->campaignParams($device_id, $campaign_id));
  }

  /**
   * Resumes a campaign.
   */
  public function resumeCampaign(string $device_id, string $campaign_id): ApiResult {
    return $this->campaignCall('campaigns/resume', $this->campaignParams($device_id, $campaign_id));
  }

  /**
   * Stops a campaign.
   */
  public function stopCampaign(string $device_id, string $campaign_id): ApiResult {
    return $this->campaignCall('campaigns/stop', $this->campaignParams($device_id, $campaign_id));
  }

  /**
   * Deletes a campaign.
   */
  public function deleteCampaign(string $device_id, string $campaign_id): ApiResult {
    return $this->campaignCall('campaigns/delete', $this->campaignParams($device_id, $campaign_id));
  }

  /**
   * Builds the device and campaign parameters.
   */
  protected function campaignParams(string $device_id, string $campaign_id): array {
    return ['instance_id' => $device_id, 'campaign_id' => $campaign_id];
  }

  /**
   * Calls a campaign endpoint that takes a JSON body.
   */
  protected function campaignCall(string $path, array $params, ?array $body = NULL): ApiResult {
    $result = $this->call($path, $params, [], 'POST', $body);
    if ($result instanceof ApiResult) {
      return $result;
    }
    return new ApiResult($result->isSent(), $result->httpCode, [], $result->error, $result->body);
  }

  /**
   * Checks the campaign fields against the documented limits.
   */
  protected function checkCampaignFields(array $fields): string {
    if (trim((string) ($fields['name'] ?? '')) === '') {
      return 'name_required';
    }
    if (trim((string) ($fields['message_content'] ?? '')) === '') {
      return 'message_required';
    }
    if (isset($fields['daily_limit']) && ((int) $fields['daily_limit'] < 1 || (int) $fields['daily_limit'] > 1000)) {
      return 'daily_limit_out_of_range';
    }
    if (isset($fields['batch_size']) && ((int) $fields['batch_size'] < 1 || (int) $fields['batch_size'] > 50)) {
      return 'batch_size_out_of_range';
    }
    foreach (['send_hour_start', 'send_hour_end'] as $key) {
      if (isset($fields[$key]) && ((int) $fields[$key] < 0 || (int) $fields[$key] > 23)) {
        return 'hour_out_of_range';
      }
    }
    if (isset($fields['campaign_type']) && !in_array($fields['campaign_type'], ['promotional', 'transactional'], TRUE)) {
      return 'bad_campaign_type';
    }
    return '';
  }

  /**
   * Sends one media message.
   */
  protected function sendMedia(string $path, string $url_key, string $device_id, string $jid, string $url, string $caption): SendResult {
    $params = [
      'instance_id' => $device_id,
      'jid' => $jid,
      $url_key => $url,
    ];
    if (trim($caption) !== '') {
      $params['caption'] = $caption;
    }
    $result = $this->call($path, $params);
    return $result instanceof SendResult
      ? $result
      : new SendResult(SendResult::UNKNOWN, NULL, '', '', $result->error);
  }

  /**
   * Calls a device endpoint.
   */
  protected function deviceCall(string $path, array $params): ApiResult {
    $result = $this->call($path, $params);
    if ($result instanceof ApiResult) {
      return $result;
    }
    // A message call returns a SendResult; the caller asked for a device one.
    return new ApiResult($result->isSent(), $result->httpCode, [], $result->error, $result->body);
  }

  /**
   * Performs one GET request.
   *
   * @return \Drupal\whats360_order_alerts\Api\SendResult|\Drupal\whats360_order_alerts\Api\ApiResult
   *   A SendResult for a send endpoint, an ApiResult for a device endpoint.
   */
  protected function call(string $path, array $params, array $options = [], string $method = 'GET', ?array $body = NULL) {
    $token = $this->settings->getToken();
    if ($token === '') {
      return new ApiResult(FALSE, NULL, [], 'No API token configured.');
    }

    $url = $this->settings->getApiBaseUrl() . '/' . $path;
    $options += [
      'timeout' => self::TIMEOUT,
      'connect_timeout' => 5,
      'http_errors' => FALSE,
      'headers' => ['Accept' => 'application/json'],
    ];
    $options['query'] = ['token' => $token] + $params;
    if ($body !== NULL) {
      $options['json'] = $body;
    }

    try {
      $response = $this->httpClient->request($method, $url, $options);
    }
    catch (ConnectException $e) {
      $error = $this->redactor->redact($e->getMessage());
      $this->logger->warning('Whats360 request could not connect: @error', ['@error' => $error]);
      return new ApiResult(FALSE, NULL, [], $error);
    }
    catch (GuzzleException $e) {
      $error = $this->redactor->redact($e->getMessage());
      $this->logger->warning('Whats360 request failed without an answer: @error', ['@error' => $error]);
      return new ApiResult(FALSE, NULL, [], $error);
    }

    $status = $response->getStatusCode();
    $body = (string) $response->getBody();
    if (in_array($path, ['send-text', 'send-image', 'send-video', 'send-audio', 'send-doc'], TRUE)) {
      $result = SendResult::fromResponse($status, $body);
      if (!$result->isSent()) {
        $this->logger->warning('Whats360 API did not confirm a message: HTTP @code, @error', [
          '@code' => $status,
          '@error' => $this->redactor->redact($result->error),
        ]);
      }
      return $result;
    }

    $result = ApiResult::fromResponse($status, $body);
    if (!$result->ok) {
      $this->logger->warning('Whats360 API call @path failed: HTTP @code, @error', [
        '@path' => $path,
        '@code' => $status,
        '@error' => $this->redactor->redact($result->error),
      ]);
    }
    return $result;
  }

}
