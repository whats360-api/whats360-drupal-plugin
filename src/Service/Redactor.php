<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Service;

/**
 * Removes secrets from any text before it is stored, logged or displayed.
 */
class Redactor {

  /**
   * The replacement text.
   */
  public const REPLACEMENT = '[redacted]';

  /**
   * Constructs the redactor.
   */
  public function __construct(
    protected Settings $settings,
  ) {}

  /**
   * Redacts every known secret from a string.
   */
  public function redact(string $text): string {
    if ($text === '') {
      return '';
    }
    $secrets = array_filter([
      $this->settings->getToken(),
      (string) $this->settings->get('token', ''),
    ], static fn(string $secret): bool => strlen($secret) >= 6);
    foreach (array_unique($secrets) as $secret) {
      $text = str_replace($secret, self::REPLACEMENT, $text);
    }
    // Redact token-like query parameters even when the value is unknown.
    $text = preg_replace('/([?&](?:token|api_key|apikey|key|access_token)=)[^&\s"\']+/i', '$1' . self::REPLACEMENT, $text) ?? $text;
    return $text;
  }

  /**
   * Reduces a URL to scheme, host and path, dropping the query string.
   */
  public function redactUrl(string $url): string {
    $parts = parse_url($url);
    if ($parts === FALSE || !isset($parts['host'])) {
      return $this->redact($url);
    }
    $scheme = $parts['scheme'] ?? 'https';
    $path = $parts['path'] ?? '';
    return $scheme . '://' . $parts['host'] . $path;
  }

}
