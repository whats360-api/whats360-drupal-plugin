<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Integration\Commerce;

use Drupal\commerce_order\Entity\OrderInterface;
use Drupal\profile\Entity\ProfileInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\whats360_order_alerts\Integration\OrderIntegrationInterface;
use Drupal\whats360_order_alerts\Integration\OrderSnapshot;
use Drupal\whats360_order_alerts\Service\Settings;

/**
 * Reads Drupal Commerce orders.
 */
class CommerceOrderIntegration implements OrderIntegrationInterface {

  /**
   * Constructs the integration.
   */
  public function __construct(
    protected ModuleHandlerInterface $moduleHandler,
    protected Settings $settings,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function id(): string {
    return 'commerce';
  }

  /**
   * {@inheritdoc}
   */
  public function label(): string {
    return 'Drupal Commerce';
  }

  /**
   * {@inheritdoc}
   */
  public function isAvailable(): bool {
    return $this->moduleHandler->moduleExists('commerce_order');
  }

  /**
   * {@inheritdoc}
   */
  public function getSupportedEvents(): array {
    $events = [
      'order_placed',
      'order_processing',
      'order_delivered',
      'order_cancelled',
      'order_refunded',
      'order_failed',
      'order_paid',
      'order_status_changed',
    ];
    if ($this->moduleHandler->moduleExists('commerce_shipping')) {
      $events[] = 'order_shipped';
    }
    return $events;
  }

  /**
   * Builds a snapshot from a Commerce order.
   */
  public function snapshot(OrderInterface $order): OrderSnapshot {
    $total = $order->getTotalPrice();
    $number = (string) $total?->getNumber();
    $decimals = str_contains($number, '.') ? strlen(substr($number, strpos($number, '.') + 1)) : 0;
    if ($number !== '') {
      $number = number_format((float) $number, $decimals, '.', ',');
    }

    return new OrderSnapshot(
      integration: $this->id(),
      orderId: (string) $order->id(),
      orderNumber: $this->orderNumber($order),
      total: $number,
      currency: (string) ($total?->getCurrencyCode() ?? ''),
      statusId: (string) $order->getState()->getId(),
      statusLabel: $this->statusLabel($order),
      customerName: $this->customerName($order),
      customerPhone: $this->customerPhone($order),
      orderUrl: $this->orderUrl($order),
    );
  }

  /**
   * Gets the order number, falling back to the ID when none is set.
   *
   * Commerce 3.x exposes getOrderNumber(); the number field is empty on a
   * store that has no number pattern, so the ID is the honest fallback.
   */
  protected function orderNumber(OrderInterface $order): string {
    $number = (string) $order->getOrderNumber();
    return $number !== '' ? $number : (string) $order->id();
  }

  /**
   * Gets the human readable order status label.
   */
  protected function statusLabel(OrderInterface $order): string {
    $item = $order->get('state')->first();
    if ($item && method_exists($item, 'getLabel')) {
      return trim((string) $item->getLabel());
    }
    return (string) $order->getState()->getId();
  }

  /**
   * Gets the customer name from the billing profile.
   */
  protected function customerName(OrderInterface $order): string {
    if (!$order->hasField('billing_profile') || $order->get('billing_profile')->isEmpty()) {
      return '';
    }
    $profile = $order->get('billing_profile')->entity;
    if (!$profile instanceof ProfileInterface || !$profile->hasField('address')) {
      return '';
    }
    $address = $profile->get('address')->first();
    if (!$address) {
      return '';
    }
    return trim(((string) ($address->get('given_name')->value ?? '')) . ' ' . ((string) ($address->get('family_name')->value ?? '')));
  }

  /**
   * Gets the customer phone from the configured billing profile field.
   */
  protected function customerPhone(OrderInterface $order): string {
    $field = $this->settings->getCustomerPhoneField();
    if (!$order->hasField('billing_profile') || $order->get('billing_profile')->isEmpty()) {
      return '';
    }
    $profile = $order->get('billing_profile')->entity;
    if (!$profile instanceof ProfileInterface || !$profile->hasField($field) || $profile->get($field)->isEmpty()) {
      return '';
    }
    $value = $profile->get($field)->value;
    return is_string($value) ? trim($value) : '';
  }

  /**
   * Gets the absolute order URL, when the current user may view it.
   */
  protected function orderUrl(OrderInterface $order): string {
    try {
      return $order->toUrl('canonical', ['absolute' => TRUE])->toString();
    }
    catch (\Exception $e) {
      return '';
    }
  }

}
