<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Api;

/**
 * The outcome of one Whats360 API call.
 *
 * The three outcomes are the ones the Whats360 plugins use:
 * - sent: the service confirmed the message;
 * - failed: the service refused it, or the request never left the site;
 * - unknown: the service did not confirm it, so it may already have arrived.
 *   An unknown message is never sent again automatically.
 */
final class SendResult {

  /**
   * The service confirmed the message.
   */
  public const SENT = 'sent';

  /**
   * The message was not sent, and nothing reached the recipient.
   */
  public const FAILED = 'failed';

  /**
   * The message may or may not have reached the recipient.
   */
  public const UNKNOWN = 'unknown';

  /**
   * Constructs the result.
   */
  public function __construct(
    public readonly string $outcome,
    public readonly ?int $httpCode = NULL,
    public readonly string $body = '',
    public readonly string $messageId = '',
    public readonly string $error = '',
    public readonly bool $retryable = FALSE,
  ) {}

  /**
   * Builds a result from a decoded API response.
   */
  public static function fromResponse(int $http_code, string $body): self {
    $decoded = json_decode($body, TRUE);
    $payload = is_array($decoded) ? $decoded : [];
    $confirmed = ($payload['success'] ?? FALSE) === TRUE;
    $error = '';
    if (!$confirmed) {
      $error = (string) ($payload['error'] ?? $payload['message'] ?? '');
      if ($error === '') {
        $error = 'HTTP ' . $http_code;
      }
    }

    if ($http_code >= 200 && $http_code < 300 && $confirmed) {
      return new self(self::SENT, $http_code, $body, self::extractMessageId($payload), '', FALSE);
    }
    if ($http_code === 429) {
      // The request never reached the service's door, so it is safe to retry.
      return new self(self::FAILED, $http_code, $body, '', $error, TRUE);
    }
    if ($http_code >= 500) {
      return new self(self::UNKNOWN, $http_code, $body, '', $error, FALSE);
    }
    if ($http_code >= 400) {
      return new self(self::FAILED, $http_code, $body, '', $error, FALSE);
    }
    // A 2xx answer without success:true: the service may have processed it.
    return new self(self::UNKNOWN, $http_code, $body, '', $error, FALSE);
  }

  /**
   * Builds a result for a transport level failure.
   *
   * @param string $error
   *   The redacted error message.
   * @param bool $never_left
   *   TRUE when the request certainly never reached the service, for example a
   *   refused connection. A timeout is not proof: the request may have arrived.
   */
  public static function fromTransportError(string $error, bool $never_left): self {
    return new self($never_left ? self::FAILED : self::UNKNOWN, NULL, '', '', $error, $never_left);
  }

  /**
   * Returns whether the message is confirmed as sent.
   */
  public function isSent(): bool {
    return $this->outcome === self::SENT;
  }

  /**
   * Extracts a provider message ID from a documented-unknown response shape.
   *
   * The Whats360 API reference does not document the fields of the response
   * object, so every plausible location is checked and an empty string is
   * returned when the service did not return one.
   */
  public static function extractMessageId(array $payload): string {
    $candidates = [];
    foreach (['message_id', 'msg_id', 'id', 'messageId'] as $key) {
      if (isset($payload[$key]) && is_scalar($payload[$key])) {
        $candidates[] = $payload[$key];
      }
    }
    $response = $payload['response'] ?? NULL;
    if (is_array($response)) {
      foreach (['message_id', 'msg_id', 'id', 'messageId', 'key'] as $key) {
        if (isset($response[$key]) && is_scalar($response[$key])) {
          $candidates[] = $response[$key];
        }
      }
    }
    foreach ($candidates as $candidate) {
      $value = trim((string) $candidate);
      if ($value !== '') {
        return $value;
      }
    }
    return '';
  }

}
