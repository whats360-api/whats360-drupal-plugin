<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Api;

/**
 * The outcome of one non-message API call.
 */
final class ApiResult {

  /**
   * Constructs the result.
   */
  public function __construct(
    public readonly bool $ok,
    public readonly ?int $httpCode = NULL,
    public readonly array $data = [],
    public readonly string $error = '',
    public readonly string $raw = '',
  ) {}

  /**
   * Builds a result from a decoded response.
   */
  public static function fromResponse(int $http_code, string $body): self {
    $decoded = json_decode($body, TRUE);
    $data = is_array($decoded) ? $decoded : [];
    $ok = $http_code >= 200 && $http_code < 300 && (($data['success'] ?? FALSE) === TRUE || isset($data['instances']) || isset($data['count']));
    if (!$ok) {
      $error = (string) ($data['error'] ?? $data['message'] ?? 'HTTP ' . $http_code);
      return new self(FALSE, $http_code, $data, $error, $body);
    }
    return new self(TRUE, $http_code, $data, '', $body);
  }

  /**
   * Builds a result for a transport failure.
   */
  public static function fromTransportError(string $error): self {
    return new self(FALSE, NULL, [], $error, '');
  }

}
