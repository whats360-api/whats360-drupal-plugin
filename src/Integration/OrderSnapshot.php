<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Integration;

/**
 * One order, as the notification core needs it.
 *
 * The core of the module never touches a store entity: an integration fills
 * this object at the moment the event fires, and everything after that
 * (templates, log, queue, retries) works on these plain values. A second store
 * system needs its own integration and nothing else.
 */
final class OrderSnapshot {

  /**
   * Constructs the snapshot.
   */
  public function __construct(
    public readonly string $integration,
    public readonly string $orderId,
    public readonly string $orderNumber,
    public readonly string $total = '',
    public readonly string $currency = '',
    public readonly string $statusId = '',
    public readonly string $statusLabel = '',
    public readonly string $customerName = '',
    public readonly string $customerPhone = '',
    public readonly string $orderUrl = '',
  ) {}

  /**
   * Builds the placeholder values for this order.
   */
  public function toVariables(string $site_name, string $tracking_link = ''): array {
    $total = trim($this->total);
    if ($total !== '' && $this->currency !== '') {
      $total .= ' ' . $this->currency;
    }
    return [
      '{site_name}' => $site_name,
      '{customer_name}' => $this->customerName,
      '{order_number}' => $this->orderNumber,
      '{order_total}' => $total,
      '{order_status}' => $this->statusLabel !== '' ? $this->statusLabel : $this->statusId,
      '{tracking_link}' => $tracking_link,
      '{customer_phone}' => $this->customerPhone,
    ];
  }

}
