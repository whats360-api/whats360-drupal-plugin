<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Form;

use Drupal\Core\Access\CsrfTokenGenerator;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Routing\Url;
use Drupal\whats360_order_alerts\Service\Settings;
use Drupal\whats360_order_alerts\Service\TemplateRenderer;

/**
 * Per-event switches, recipients, devices and templates.
 */
class TemplatesForm extends ConfigFormBase {

  /**
   * Constructs the form.
   */
  public function __construct(
    protected CsrfTokenGenerator $csrfToken,
  ) {}

  /**
   * The event labels, in the wording the Whats360 plugins use.
   */
  public const EVENT_LABELS = [
    'order_placed' => 'Order placed',
    'order_processing' => 'Order processing',
    'order_shipped' => 'Order shipped',
    'order_delivered' => 'Order delivered or completed',
    'order_cancelled' => 'Order cancelled',
    'order_refunded' => 'Order refunded',
    'order_failed' => 'Payment failed',
    'order_paid' => 'Order paid in full',
    'order_status_changed' => 'Any other status change',
  ];

  /**
   * One line per event saying when the message goes out.
   */
  public const EVENT_WHEN = [
    'order_placed' => 'When the order is placed, before it is prepared.',
    'order_processing' => 'When the order moves to validation or fulfillment.',
    'order_shipped' => 'When a shipment moves to shipped. Requires the Commerce Shipping module.',
    'order_delivered' => 'When a placed order moves to completed.',
    'order_cancelled' => 'When the order is cancelled.',
    'order_refunded' => 'When a payment on the order is refunded.',
    'order_failed' => 'When a payment attempt on the order fails.',
    'order_paid' => 'When the order becomes fully paid.',
    'order_status_changed' => 'When the order moves to any other state.',
  ];

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'whats360_order_alerts_templates';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return [Settings::CONFIG_NAME];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config(Settings::CONFIG_NAME);
    $events = (array) $config->get('events');
    $placeholders = $this->placeholders();

    $form['placeholders'] = [
      '#type' => 'details',
      '#title' => $this->t('Placeholders'),
      '#open' => FALSE,
      '#description' => $this->t('Available in every template. A placeholder the order has no value for takes its label with it, and a line that is left with nothing is dropped.'),
      'list' => ['#markup' => '<p>' . implode(' ', array_keys($placeholders)) . '</p>'],
    ];

    $form['events'] = ['#tree' => TRUE, '#type' => 'container'];
    foreach (Settings::EVENT_KEYS as $event_key) {
      $event = (array) ($events[$event_key] ?? []);
      $templates = (array) ($event['templates'] ?? []);
      $form['events'][$event_key] = [
        '#type' => 'details',
        '#title' => $this->t('@label', ['@label' => self::EVENT_LABELS[$event_key]]),
        '#description' => $this->t('@when', ['@when' => self::EVENT_WHEN[$event_key]]),
        '#open' => !empty($event['enabled']),
      ];
      $form['events'][$event_key]['enabled'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Send this message'),
        '#default_value' => !empty($event['enabled']),
      ];
      $form['events'][$event_key]['recipients'] = [
        '#type' => 'textarea',
        '#title' => $this->t('Recipients for this event'),
        '#default_value' => (string) ($event['recipients'] ?? ''),
        '#rows' => 2,
        '#description' => $this->t('Leave empty to use the default recipients.'),
      ];
      $form['events'][$event_key]['device'] = [
        '#type' => 'textfield',
        '#title' => $this->t('Device for this event'),
        '#default_value' => (string) ($event['device'] ?? ''),
        '#description' => $this->t('Leave empty to use the default device.'),
      ];
      foreach (['ar' => $this->t('Arabic'), 'en' => $this->t('English')] as $code => $label) {
        $form['events'][$event_key]['templates'][$code] = [
          '#type' => 'textarea',
          '#title' => $label,
          '#default_value' => (string) ($templates[$code] ?? ''),
          '#rows' => 4,
          '#attributes' => ['class' => ['whats360-template'], 'data-whats360-event' => $event_key],
        ];
      }
    }

    $form['#attached']['library'][] = 'whats360_order_alerts/admin';
    $form['#attached']['drupalSettings']['whats360OrderAlerts'] = [
      'aiUrl' => Url::fromRoute('whats360_order_alerts.ai_draft')->toString(),
      'aiToken' => $this->csrfToken->get('whats360_order_alerts/ai_draft'),
      'aiEnabled' => $this->config(Settings::CONFIG_NAME)->get('ai.enabled') ? TRUE : FALSE,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $config = $this->config(Settings::CONFIG_NAME);
    $values = (array) $form_state->getValue('events');
    $events = [];
    foreach (Settings::EVENT_KEYS as $event_key) {
      $event = (array) ($values[$event_key] ?? []);
      $templates = [];
      foreach (['ar', 'en'] as $code) {
        $text = (string) ($event['templates'][$code] ?? '');
        if (trim($text) !== '') {
          $templates[$code] = $text;
        }
      }
      $events[$event_key] = [
        'enabled' => (bool) ($event['enabled'] ?? FALSE),
        'recipients' => trim((string) ($event['recipients'] ?? '')),
        'device' => trim((string) ($event['device'] ?? '')),
        'templates' => $templates,
      ];
    }
    $config->set('events', $events)->save();
    parent::submitForm($form, $form_state);
  }

  /**
   * Gets the placeholder list.
   */
  protected function placeholders(): array {
    return (new TemplateRenderer())->placeholderList();
  }

}
