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
 * Only the documented GET /send-text endpoint is used. The API reference puts
 * the token in the query string, so the URL is redacted before anything is
 * logged. Sandbox mode never reaches this class: the queue worker stops before
 * it, because the API reference does not document a sandbox parameter.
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
    $token = $this->settings->getToken();
    if ($token === '') {
      return new SendResult(SendResult::FAILED, NULL, '', '', 'No API token configured.', FALSE);
    }
    if ($device_id === '') {
      return new SendResult(SendResult::FAILED, NULL, '', '', 'No device configured.', FALSE);
    }

    $url = $this->settings->getApiBaseUrl() . '/send-text';
    $options = [
      'query' => [
        'token' => $token,
        'instance_id' => $device_id,
        'jid' => $jid,
        'msg' => $message,
      ],
      'timeout' => self::TIMEOUT,
      'connect_timeout' => 5,
      'http_errors' => FALSE,
      'headers' => ['Accept' => 'application/json'],
    ];
    $idempotency_key = strtolower(trim($idempotency_key));
    if ($idempotency_key !== '') {
      $options['headers']['Idempotency-Key'] = $idempotency_key;
    }

    try {
      $response = $this->httpClient->request('GET', $url, $options);
    }
    catch (ConnectException $e) {
      $error = $this->redactor->redact($e->getMessage());
      $this->logger->warning('Whats360 request could not connect: @error', ['@error' => $error]);
      return SendResult::fromTransportError($error, TRUE);
    }
    catch (GuzzleException $e) {
      $error = $this->redactor->redact($e->getMessage());
      $this->logger->warning('Whats360 request failed without an answer: @error', ['@error' => $error]);
      return SendResult::fromTransportError($error, FALSE);
    }

    $status = $response->getStatusCode();
    $result = SendResult::fromResponse($status, (string) $response->getBody());
    if (!$result->isSent()) {
      $this->logger->warning('Whats360 API did not confirm a message: HTTP @code, @error', [
        '@code' => $status,
        '@error' => $this->redactor->redact($result->error),
      ]);
    }
    return $result;
  }

}
