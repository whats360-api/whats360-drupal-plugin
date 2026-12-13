<?php

declare(strict_types=1);

namespace Drupal\Tests\whats360_order_alerts\Functional;

use Drupal\Tests\BrowserTestBase;

/**
 * Tests the admin pages and the webhook over HTTP.
 *
 * @group whats360_order_alerts
 */
class AdminUiTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'commerce_order',
    'commerce_payment',
    'whats360_order_alerts',
  ];

  /**
   * A user who may configure the module.
   */
  protected function adminUser(): \Drupal\user\UserInterface {
    $user = $this->drupalCreateUser([
      'administer whats360 order alerts',
      'view whats360 order alerts log',
      'send whats360 order alerts test',
    ]);
    return $user;
  }

  /**
   * The settings page loads and saves the connection settings.
   */
  public function testSettingsPage(): void {
    $this->drupalLogin($this->adminUser());
    $this->drupalGet('admin/config/services/whats360-order-alerts');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->fieldExists('instance_id');
    $this->assertSession()->fieldExists('token');
    $this->assertSession()->buttonExists('Save configuration');

    $this->submitForm([
      'instance_id' => 'testdevice',
      'token' => 'dummy-token',
      'sandbox' => TRUE,
    ], 'Save configuration');
    $this->assertSession()->statusMessageContains('settings have been saved', 'status');

    $config = $this->config('whats360_order_alerts.settings');
    $this->assertSame('testdevice', $config->get('instance_id'));
    $this->assertSame('dummy-token', $config->get('token'));
    $this->assertTrue((bool) $config->get('sandbox'));
  }

  /**
   * A user without the permission cannot open the settings page.
   */
  public function testSettingsPageNeedsPermission(): void {
    $this->drupalLogin($this->drupalCreateUser([]));
    $this->drupalGet('admin/config/services/whats360-order-alerts');
    $this->assertSession()->statusCodeEquals(403);
  }

  /**
   * Sandbox mode blocks the manual send and says so.
   */
  public function testManualSendBlockedInSandbox(): void {
    $this->config('whats360_order_alerts.settings')
      ->set('sandbox', TRUE)
      ->set('instance_id', 'testdevice')
      ->save();
    $this->drupalLogin($this->adminUser());
    $this->drupalGet('admin/config/services/whats360-order-alerts/send');
    $this->assertSession()->statusCodeEquals(200);
    $this->submitForm([
      'type' => 'text',
      'recipient' => '201000000000',
      'body' => 'Hello from the test',
    ], 'Send');
    $this->assertSession()->pageTextContains('nothing was sent');
  }

  /**
   * The webhook refuses a request without the right secret.
   */
  public function testWebhookSecret(): void {
    $this->config('whats360_order_alerts.settings')
      ->set('webhook_enabled', TRUE)
      ->set('webhook_secret', 'the-secret')
      ->save();

    $this->getSession()->getDriver()->getClient()->request('POST', $this->buildUrl('whats360/webhook'), [], [], ['CONTENT_TYPE' => 'application/json'], '{"type":"new_incoming_message"}');
    $this->assertSession()->statusCodeEquals(403);

    $this->getSession()->getDriver()->getClient()->request('POST', $this->buildUrl('whats360/webhook'), [], [], [
      'CONTENT_TYPE' => 'application/json',
      'HTTP_X_WEBHOOK_SECRET' => 'the-secret',
    ], '{"type":"new_incoming_message"}');
    $this->assertSession()->statusCodeEquals(200);
  }

  /**
   * The reports page opens for a user who may read the log.
   */
  public function testReportsPage(): void {
    $this->drupalLogin($this->adminUser());
    $this->drupalGet('admin/reports/whats360-order-alerts/reports');
    $this->assertSession()->statusCodeEquals(200);
    $this->assertSession()->pageTextContains('Sent');
  }

}
