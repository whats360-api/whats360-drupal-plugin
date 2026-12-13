<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Service;

/**
 * Turns configured phone numbers into WhatsApp chat IDs.
 */
class RecipientResolver {

  /**
   * Constructs the resolver.
   */
  public function __construct(
    protected Settings $settings,
  ) {}

  /**
   * Resolves the recipients for one message.
   *
   * @param string $raw_recipients
   *   The configured recipients, comma or newline separated.
   * @param string $customer_phone
   *   The customer phone from the order, used when the module sends to the
   *   customer instead of the fixed numbers.
   *
   * @return array
   *   An array with 'jids' (valid chat IDs), 'invalid' (rejected values) and
   *   'reason' (a skip reason when nothing is usable).
   */
  public function resolve(string $raw_recipients, string $customer_phone = ''): array {
    $raw = [];
    if ($this->settings->sendToCustomer()) {
      if (trim($customer_phone) !== '') {
        $raw[] = trim($customer_phone);
      }
      elseif ($this->settings->skipWithoutCustomerPhone()) {
        return ['jids' => [], 'invalid' => [], 'reason' => 'no_usable_recipient'];
      }
    }
    foreach (preg_split('/[\s,;]+/u', $raw_recipients) ?: [] as $value) {
      $value = trim($value);
      if ($value !== '') {
        $raw[] = $value;
      }
    }

    $jids = [];
    $invalid = [];
    foreach (array_unique($raw) as $value) {
      $number = $this->normalizeNumber($value);
      if ($number === '') {
        $invalid[] = $value;
        continue;
      }
      $jids[] = $number . '@s.whatsapp.net';
    }

    $reason = '';
    if ($jids === []) {
      $reason = $invalid === [] ? 'no_usable_recipient' : 'invalid_recipient';
    }
    return ['jids' => array_values(array_unique($jids)), 'invalid' => $invalid, 'reason' => $reason];
  }

  /**
   * Normalizes one phone number to international digits.
   */
  public function normalizeNumber(string $value): string {
    $number = preg_replace('/[^0-9+]/', '', $value) ?? '';
    if ($number === '') {
      return '';
    }
    if (str_starts_with($number, '+')) {
      $number = substr($number, 1);
    }
    if (str_starts_with($number, '00')) {
      $number = substr($number, 2);
    }
    $country_code = preg_replace('/[^0-9]/', '', $this->settings->getCountryCode()) ?? '';
    if ($country_code !== '' && str_starts_with($number, '0')) {
      $number = $country_code . substr($number, 1);
    }
    elseif ($country_code !== '' && strlen($number) <= 10 && !str_starts_with($number, $country_code)) {
      $number = $country_code . $number;
    }
    if (strlen($number) < 8 || strlen($number) > 15) {
      return '';
    }
    return $number;
  }

}
