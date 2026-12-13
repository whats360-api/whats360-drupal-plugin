<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Form;

use Drupal\Component\Datetime\TimeInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\whats360_order_alerts\Service\Settings;

/**
 * The connection settings of Whats360 Order Alerts.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * Constructs the form.
   */
  public function __construct(
    protected TimeInterface $time,
    protected ModuleHandlerInterface $moduleHandler,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'whats360_order_alerts_settings';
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
    $has_token = trim((string) $config->get('token')) !== '';
    $key_module = $this->moduleHandler->moduleExists('key');

    $form['connection'] = [
      '#type' => 'details',
      '#title' => $this->t('Connection'),
      '#open' => TRUE,
    ];
    $form['connection']['token_source'] = [
      '#type' => 'select',
      '#title' => $this->t('Where the token is stored'),
      '#options' => [
        'config' => $this->t('In configuration (simple)'),
        'key' => $this->t('In the Key module (recommended for exported configuration)'),
      ],
      '#default_value' => (string) $config->get('token_source') ?: 'config',
      '#description' => $key_module
        ? $this->t('Configuration is exported with your site configuration. If you export configuration to git, keep the token in the Key module instead.')
        : $this->t('The Key module is not installed. With "configuration", the token is exported with your site configuration YAML.'),
    ];
    $form['connection']['token'] = [
      '#type' => 'password',
      '#title' => $this->t('API token'),
      '#description' => $has_token
        ? $this->t('A token is saved. Leave this empty to keep it, or type a new token to replace it.')
        : $this->t('Find the token on the Developers page of your Whats360 dashboard.'),
      '#attributes' => ['autocomplete' => 'new-password'],
    ];
    $form['connection']['token_key_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Key ID'),
      '#default_value' => (string) $config->get('token_key_id'),
      '#description' => $this->t('The Key module key that holds the token. Used only when the token is stored in the Key module.'),
      '#states' => [
        'visible' => [':input[name="token_source"]' => ['value' => 'key']],
      ],
    ];
    $form['connection']['instance_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Device (instance) ID'),
      '#default_value' => (string) $config->get('instance_id'),
      '#description' => $this->t('The WhatsApp number that sends the messages. This is the instance_id on the Developers page, not the device name.'),
      '#required' => TRUE,
    ];
    $form['connection']['language'] = [
      '#type' => 'select',
      '#title' => $this->t('Message language'),
      '#options' => [
        'auto' => $this->t('Site default'),
        'ar' => $this->t('Arabic'),
        'en' => $this->t('English'),
      ],
      '#default_value' => (string) $config->get('language') ?: 'auto',
    ];
    $form['connection']['recipients'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Default recipients'),
      '#default_value' => (string) $config->get('recipients'),
      '#rows' => 3,
      '#description' => $this->t('Numbers separated by commas or new lines, in international form. One message goes to each number.'),
    ];
    $form['connection']['default_country_code'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Default country code'),
      '#default_value' => (string) $config->get('default_country_code'),
      '#size' => 10,
      '#description' => $this->t('Added to a local number that does not start with a country code, for example 20 for Egypt.'),
    ];
    $form['connection']['send_to_default'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Send to the customer phone on the order instead of the default recipients'),
      '#default_value' => (bool) $config->get('send_to_default'),
    ];
    $form['connection']['skip_without_customer_phone'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Skip the message when the order has no usable phone'),
      '#default_value' => (bool) $config->get('skip_without_customer_phone'),
    ];
    $form['connection']['customer_phone_field'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Billing profile phone field'),
      '#default_value' => (string) $config->get('customer_phone_field') ?: 'telephone',
      '#description' => $this->t('The field on the billing profile that holds the phone number. The default Drupal Commerce field is telephone.'),
    ];

    $form['sending'] = [
      '#type' => 'details',
      '#title' => $this->t('Sending and log'),
      '#open' => FALSE,
    ];
    $form['sending']['retries'] = [
      '#type' => 'number',
      '#title' => $this->t('Maximum attempts'),
      '#default_value' => (int) $config->get('retries'),
      '#min' => 1,
      '#max' => 5,
      '#description' => $this->t('Used only when the service answers 429 or the connection is refused. A rejected request is never retried, and an unconfirmed one is never sent again automatically.'),
    ];
    $form['sending']['retention_days'] = [
      '#type' => 'number',
      '#title' => $this->t('Keep log rows for (days)'),
      '#default_value' => (int) $config->get('retention_days'),
      '#min' => 1,
      '#max' => 365,
    ];
    $form['sending']['sandbox'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Sandbox mode: never send a real message'),
      '#default_value' => (bool) $config->get('sandbox'),
      '#description' => $this->t('In sandbox mode nothing leaves the site. Each event is recorded in the log as skipped with the reason sandbox, with the message that would have been sent.'),
    ];
    $form['sending']['delete_data_on_uninstall'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Delete the log and the settings when the module is uninstalled'),
      '#default_value' => (bool) $config->get('delete_data_on_uninstall'),
    ];

    $form['terms'] = [
      '#type' => 'details',
      '#title' => $this->t('Terms'),
      '#open' => !$config->get('terms_accepted'),
    ];
    $form['terms']['terms_accepted'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('I accept the Whats360 service terms and I will message only people who agreed to receive messages'),
      '#default_value' => (bool) $config->get('terms_accepted'),
      '#required' => FALSE,
    ];
    $form['terms']['support'] = [
      '#markup' => '<p>' . $this->t('Support number: @number', ['@number' => (string) $config->get('support_number') ?: '201030741766']) . '</p>',
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    parent::validateForm($form, $form_state);
    $source = (string) $form_state->getValue('token_source');
    $has_saved_token = trim((string) $this->config(Settings::CONFIG_NAME)->get('token')) !== '';
    if ($source === 'key' && !$this->moduleHandler->moduleExists('key')) {
      $form_state->setErrorByName('token_source', $this->t('The Key module is not installed. Choose configuration, or install the Key module.'));
    }
    if ($source === 'key' && trim((string) $form_state->getValue('token_key_id')) === '') {
      $form_state->setErrorByName('token_key_id', $this->t('A Key ID is required when the token is stored in the Key module.'));
    }
    if ($source === 'config' && !$has_saved_token && trim((string) $form_state->getValue('token')) === '') {
      $form_state->setErrorByName('token', $this->t('An API token is required.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $config = $this->config(Settings::CONFIG_NAME);
    $was_accepted = (bool) $config->get('terms_accepted');
    $token = trim((string) $form_state->getValue('token'));

    $config
      ->set('token_source', (string) $form_state->getValue('token_source'))
      ->set('token_key_id', trim((string) $form_state->getValue('token_key_id')))
      ->set('instance_id', trim((string) $form_state->getValue('instance_id')))
      ->set('language', (string) $form_state->getValue('language'))
      ->set('recipients', trim((string) $form_state->getValue('recipients')))
      ->set('default_country_code', trim((string) $form_state->getValue('default_country_code')))
      ->set('send_to_default', (bool) $form_state->getValue('send_to_default'))
      ->set('skip_without_customer_phone', (bool) $form_state->getValue('skip_without_customer_phone'))
      ->set('customer_phone_field', trim((string) $form_state->getValue('customer_phone_field')))
      ->set('retries', (int) $form_state->getValue('retries'))
      ->set('retention_days', (int) $form_state->getValue('retention_days'))
      ->set('sandbox', (bool) $form_state->getValue('sandbox'))
      ->set('delete_data_on_uninstall', (bool) $form_state->getValue('delete_data_on_uninstall'));

    if ($token !== '') {
      $config->set('token', $token);
    }

    $accepted = (bool) $form_state->getValue('terms_accepted');
    $config->set('terms_accepted', $accepted ? (string) $this->time->getRequestTime() : '');
    if ($accepted && !$was_accepted) {
      $config->set('terms_accepted_at', $this->time->getRequestTime());
    }
    $config->save();
    $this->messenger()->addStatus($this->t('The Whats360 settings have been saved.'));

    parent::submitForm($form, $form_state);
  }

}
