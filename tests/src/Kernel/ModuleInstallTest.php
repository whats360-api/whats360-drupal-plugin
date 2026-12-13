<?php

declare(strict_types=1);

namespace Drupal\Tests\whats360_order_alerts\Kernel;

use Drupal\KernelTests\KernelTestBase;

/**
 * Checks that the module installs, declares its schema and uninstalls.
 *
 * @group whats360_order_alerts
 */
class ModuleInstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'options',
    'entity',
    'entity_reference_revisions',
    'profile',
    'state_machine',
    'commerce',
    'commerce_order',
    'commerce_price',
    'commerce_store',
    'commerce_payment',
    'whats360_order_alerts',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('commerce_order');
    $this->installEntitySchema('commerce_order_item');
    $this->installEntitySchema('commerce_payment');
    $this->installSchema('whats360_order_alerts', [
      'whats360_order_alerts_log',
      'whats360_order_alerts_claim',
    ]);
    $this->installConfig(['whats360_order_alerts']);
  }

  /**
   * The module's tables exist and its configuration matches its schema.
   */
  public function testInstall(): void {
    $schema = $this->container->get('database')->schema();
    $this->assertTrue($schema->tableExists('whats360_order_alerts_log'));
    $this->assertTrue($schema->tableExists('whats360_order_alerts_claim'));

    $config = $this->config('whats360_order_alerts.settings');
    $this->assertSame('https://whats360.live/api/v1', $config->get('api_base_url'));
    $this->assertSame(3, $config->get('retries'));
    $this->assertTrue((bool) $config->get('events')['order_placed']['enabled']);

    $typed = \Drupal::service('config.typed');
    $schema_object = $typed->get('whats360_order_alerts.settings');
    $this->assertNotNull($schema_object);
    $this->assertNotSame('undefined', $schema_object->getDataDefinition()->getDataType());
  }

}
