<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;

/**
 * Reads the Whats360 Order Alerts configuration.
 *
 * The key names follow the Whats360 WordPress and Joomla plugins, so a
 * merchant moving from one of them finds the same fields under the same names.
 */
class Settings {

  /**
   * The configuration name.
   */
  public const CONFIG_NAME = 'whats360_order_alerts.settings';

  /**
   * The order events, in display order.
   *
   * The first seven keys are the ones every Whats360 plugin ships. The last
   * two cover the Commerce order events those plugins have no equivalent for.
   */
  public const EVENT_KEYS = [
    'order_placed',
    'order_processing',
    'order_shipped',
    'order_delivered',
    'order_cancelled',
    'order_refunded',
    'order_failed',
    'order_paid',
    'order_status_changed',
  ];

  /**
   * Constructs the settings service.
   */
  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected ModuleHandlerInterface $moduleHandler,
    protected ?object $keyRepository = NULL,
  ) {}

  /**
   * Gets the raw configuration object.
   */
  public function getConfig() {
    return $this->configFactory->get(self::CONFIG_NAME);
  }

  /**
   * Gets a configuration value.
   */
  public function get(string $key, mixed $default = NULL): mixed {
    $value = $this->getConfig()->get($key);
    return $value ?? $default;
  }

  /**
   * Gets the API base URL without a trailing slash.
   */
  public function getApiBaseUrl(): string {
    $url = trim((string) $this->get('api_base_url', 'https://whats360.live/api/v1'));
    return rtrim($url === '' ? 'https://whats360.live/api/v1' : $url, '/');
  }

  /**
   * Gets the API token from configuration or the Key module.
   */
  public function getToken(): string {
    if ((string) $this->get('token_source', 'config') === 'key') {
      $key_id = trim((string) $this->get('token_key_id', ''));
      if ($key_id === '' || !$this->keyRepository) {
        return '';
      }
      $key = $this->keyRepository->getKey($key_id);
      return $key ? trim((string) $key->getKeyValue()) : '';
    }
    return trim((string) $this->get('token', ''));
  }

  /**
   * Gets the device (instance) ID for an event, falling back to the default.
   */
  public function getInstanceId(string $event_key = ''): string {
    $event_device = trim((string) ($this->getEventSettings($event_key)['device'] ?? ''));
    if ($event_device !== '') {
      return $event_device;
    }
    return trim((string) $this->get('instance_id', ''));
  }

  /**
   * Gets the raw per-event settings.
   */
  public function getEventSettings(string $event_key): array {
    $events = $this->get('events', []);
    $settings = is_array($events) ? ($events[$event_key] ?? []) : [];
    return is_array($settings) ? $settings : [];
  }

  /**
   * Returns whether an event is enabled.
   */
  public function isEventEnabled(string $event_key): bool {
    return (bool) ($this->getEventSettings($event_key)['enabled'] ?? FALSE);
  }

  /**
   * Gets the configured templates for an event, keyed by language code.
   */
  public function getTemplates(string $event_key): array {
    $templates = $this->getEventSettings($event_key)['templates'] ?? [];
    return is_array($templates) ? $templates : [];
  }

  /**
   * Gets the recipients for an event as a raw string.
   */
  public function getRecipients(string $event_key): string {
    $event_recipients = trim((string) ($this->getEventSettings($event_key)['recipients'] ?? ''));
    if ($event_recipients !== '') {
      return $event_recipients;
    }
    return trim((string) $this->get('recipients', ''));
  }

  /**
   * Returns whether the store customer should receive the message.
   */
  public function sendToCustomer(): bool {
    return (bool) $this->get('send_to_default', 0);
  }

  /**
   * Gets the billing profile phone field name.
   */
  public function getCustomerPhoneField(): string {
    $field = trim((string) $this->get('customer_phone_field', 'telephone'));
    return $field === '' ? 'telephone' : $field;
  }

  /**
   * Gets the default country calling code.
   */
  public function getCountryCode(): string {
    return trim((string) $this->get('default_country_code', ''));
  }

  /**
   * Returns whether orders without a usable phone are skipped.
   */
  public function skipWithoutCustomerPhone(): bool {
    return (bool) $this->get('skip_without_customer_phone', 0);
  }

  /**
   * Gets the message language, or 'auto' for the site default.
   */
  public function getLanguage(): string {
    $language = trim((string) $this->get('language', 'auto'));
    return $language === '' ? 'auto' : $language;
  }

  /**
   * Gets the maximum number of attempts.
   */
  public function getRetries(): int {
    $retries = (int) $this->get('retries', 3);
    return max(1, min(5, $retries));
  }

  /**
   * Gets the log retention in days.
   */
  public function getRetentionDays(): int {
    $days = (int) $this->get('retention_days', 30);
    return max(1, min(365, $days));
  }

  /**
   * Returns whether sandbox mode is on.
   */
  public function isSandbox(): bool {
    return (bool) $this->get('sandbox', 0);
  }

  /**
   * Returns whether the merchant accepted the service terms.
   */
  public function areTermsAccepted(): bool {
    return (bool) $this->get('terms_accepted', '');
  }

  /**
   * Returns whether data should be deleted on uninstall.
   */
  public function deleteDataOnUninstall(): bool {
    return (bool) $this->get('delete_data_on_uninstall', 0);
  }

  /**
   * Gets the support number shown in the UI.
   */
  public function getSupportNumber(): string {
    return trim((string) $this->get('support_number', '201030741766'));
  }

  /**
   * Returns a skip reason when the module cannot send, or an empty string.
   */
  public function getNotReadyReason(string $event_key = ''): string {
    if ($this->getToken() === '') {
      return 'not_configured';
    }
    if ($this->getInstanceId($event_key) === '') {
      return 'not_configured';
    }
    if (!$this->areTermsAccepted()) {
      return 'not_configured';
    }
    return '';
  }

}
