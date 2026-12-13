<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Api;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Checks a media URL before it is handed to Whats360.
 *
 * The API takes a public URL, not an upload, so the module checks what it can
 * before the request: https only, a public host, an extension the API accepts
 * for that message type, and a size within the limit.
 */
class MediaUrlGuard {

  /**
   * Allowed extensions per message type.
   */
  public const EXTENSIONS = [
    'image' => ['jpg', 'jpeg', 'png', 'webp'],
    'video' => ['mp4'],
    'audio' => ['mp3', 'ogg', 'm4a'],
    'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv'],
  ];

  /**
   * The largest file the module will hand over, in bytes.
   */
  public const MAX_BYTES = 16777216;

  /**
   * Constructs the guard.
   */
  public function __construct(
    protected ClientInterface $httpClient,
    protected int $maxBytes = self::MAX_BYTES,
  ) {}

  /**
   * Checks a URL for one message type.
   *
   * @return array
   *   ['ok' => bool, 'error' => string].
   */
  public function check(string $url, string $type): array {
    $url = trim($url);
    if ($url === '') {
      return ['ok' => FALSE, 'error' => 'empty_url'];
    }
    $parts = parse_url($url);
    if ($parts === FALSE || empty($parts['host'])) {
      return ['ok' => FALSE, 'error' => 'invalid_url'];
    }
    if (($parts['scheme'] ?? '') !== 'https') {
      return ['ok' => FALSE, 'error' => 'not_https'];
    }
    $host = strtolower((string) $parts['host']);
    if ($this->isPrivateHost($host)) {
      return ['ok' => FALSE, 'error' => 'private_host'];
    }
    $extension = strtolower(pathinfo((string) ($parts['path'] ?? ''), PATHINFO_EXTENSION));
    $allowed = self::EXTENSIONS[$type] ?? [];
    if (!in_array($extension, $allowed, TRUE)) {
      return ['ok' => FALSE, 'error' => 'bad_extension'];
    }
    return $this->checkSize($url);
  }

  /**
   * Returns whether a host is loopback, private or link-local.
   */
  public function isPrivateHost(string $host): bool {
    if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost')) {
      return TRUE;
    }
    $ip = filter_var($host, FILTER_VALIDATE_IP);
    if ($ip === FALSE) {
      return FALSE;
    }
    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === FALSE;
  }

  /**
   * Reads the content length of the file without downloading it.
   */
  protected function checkSize(string $url): array {
    try {
      $response = $this->httpClient->request('HEAD', $url, [
        'timeout' => 10,
        'http_errors' => FALSE,
        'allow_redirects' => ['max' => 3, 'strict' => TRUE],
      ]);
    }
    catch (GuzzleException $e) {
      return ['ok' => FALSE, 'error' => 'unreachable'];
    }
    $code = $response->getStatusCode();
    if ($code >= 400) {
      return ['ok' => FALSE, 'error' => 'unreachable'];
    }
    $length = $response->getHeaderLine('Content-Length');
    if ($length === '') {
      // A server that does not say: the API will answer for itself.
      return ['ok' => TRUE, 'error' => ''];
    }
    if ((int) $length > $this->maxBytes) {
      return ['ok' => FALSE, 'error' => 'too_large'];
    }
    return ['ok' => TRUE, 'error' => ''];
  }

}
