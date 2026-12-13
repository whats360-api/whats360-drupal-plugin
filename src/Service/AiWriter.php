<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

/**
 * Drafts a message with the merchant's own Gemini key.
 *
 * The writer never saves and never sends: it returns text, and the browser
 * puts it in the template box. Only placeholder names and field names are sent
 * to Google, never customer data or a real order.
 */
class AiWriter {

  /**
   * The Gemini endpoint.
   */
  public const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

  /**
   * Constructs the writer.
   */
  public function __construct(
    protected ClientInterface $httpClient,
    protected ConfigFactoryInterface $configFactory,
    protected ModuleHandlerInterface $moduleHandler,
    protected Settings $settings,
    protected ?object $keyRepository = NULL,
  ) {}

  /**
   * Returns whether the AI writer is switched on and has a key.
   */
  public function isAvailable(): bool {
    return (bool) $this->settings->get('ai.enabled', FALSE) && $this->getApiKey() !== '';
  }

  /**
   * Gets the Gemini API key from configuration or the Key module.
   */
  public function getApiKey(): string {
    if ((string) $this->settings->get('ai.key_source', 'config') === 'key') {
      $key_id = trim((string) $this->settings->get('ai.key_id', ''));
      if ($key_id === '' || !$this->keyRepository) {
        return '';
      }
      $key = $this->keyRepository->getKey($key_id);
      return $key ? trim((string) $key->getKeyValue()) : '';
    }
    return trim((string) $this->settings->get('ai.api_key', ''));
  }

  /**
   * Gets the model name.
   */
  public function getModel(): string {
    $model = trim((string) $this->settings->get('ai.model', 'gemini-2.0-flash'));
    return $model === '' ? 'gemini-2.0-flash' : $model;
  }

  /**
   * Builds the prompt for a draft.
   */
  public function buildPrompt(string $event_key, string $language, string $tone, int $max_length): string {
    $placeholders = implode(', ', array_keys((new TemplateRenderer())->placeholderList()));
    return sprintf(
      "Write one short WhatsApp order message template for the event \"%s\" in %s, tone: %s.\n"
      . "Use only these placeholders: %s.\n"
      . "Do not invent placeholders. Do not include links other than "
      . "{tracking_link} and {order_url}. Return the message text only, "
      . "no quotes, no explanation, at most %d characters.",
      $event_key,
      $language === 'ar' ? 'Arabic' : 'English',
      $tone,
      $placeholders,
      $max_length
    );
  }

  /**
   * Asks Gemini for one draft.
   *
   * @return array
   *   Either ['ok' => TRUE, 'text' => string], or ['ok' => FALSE, 'error'
   *   => string].
   */
  public function draft(string $event_key, string $language, string $tone, int $max_length): array {
    $api_key = $this->getApiKey();
    if ($api_key === '') {
      return ['ok' => FALSE, 'error' => 'no_key'];
    }
    $url = sprintf(self::ENDPOINT, $this->getModel());
    $payload = [
      'contents' => [
        ['parts' => [['text' => $this->buildPrompt($event_key, $language, $tone, $max_length)]]],
      ],
      'generationConfig' => ['temperature' => 0.6, 'maxOutputTokens' => 1024],
    ];

    try {
      $response = $this->httpClient->request('POST', $url, [
        'query' => ['key' => $api_key],
        'json' => $payload,
        'timeout' => 20,
        'http_errors' => FALSE,
        'headers' => ['Accept' => 'application/json'],
      ]);
    }
    catch (GuzzleException $e) {
      return ['ok' => FALSE, 'error' => 'unreachable'];
    }

    $code = $response->getStatusCode();
    $body = (string) $response->getBody();
    $decoded = json_decode($body, TRUE);
    if ($code !== 200) {
      return ['ok' => FALSE, 'error' => 'http_' . $code];
    }
    $text = $decoded['candidates'][0]['content']['parts'][0]['text'] ?? '';
    $text = trim((string) $text);
    if ($text === '') {
      return ['ok' => FALSE, 'error' => 'empty'];
    }
    if (mb_strlen($text) > $max_length) {
      $text = mb_substr($text, 0, $max_length);
      $text = mb_substr($text, 0, (int) mb_strrpos($text, ' '));
    }
    return ['ok' => TRUE, 'text' => $text];
  }

}
