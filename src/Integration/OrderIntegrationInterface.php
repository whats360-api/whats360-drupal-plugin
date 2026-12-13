<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Integration;

/**
 * A store system the module can read orders from.
 *
 * An integration subscribes to its own events and hands the core an
 * OrderSnapshot. Nothing in the core knows which store system is installed.
 */
interface OrderIntegrationInterface {

  /**
   * The machine name of the integration, for example commerce.
   */
  public function id(): string;

  /**
   * The human readable name of the integration.
   */
  public function label(): string;

  /**
   * Returns whether the store system is installed.
   */
  public function isAvailable(): bool;

  /**
   * The event keys this integration can fire.
   *
   * @return string[]
   *   Event keys, for example order_placed.
   */
  public function getSupportedEvents(): array;

}
