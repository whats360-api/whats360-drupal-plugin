<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\whats360_order_alerts\Service\Settings;

/**
 * The AI writer settings.
 */
class AiSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'whats360_order_alerts_ai_settings';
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
    $has_key = trim((string) $config->get('ai.api_key')) !== '';

    $form['intro'] = [
      '#markup' => '<p>' . $this->t('The draft button writes a message with your own Google Gemini key and puts it in the template box. It never saves and never sends. Only placeholder names are sent to Google, never customer data or a real order.') . '</p>',
    ];
    $form['ai_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable the draft button'),
      '#default_value' => (bool) $config->get('ai.enabled'),
    ];
    $form['ai_provider'] = [
      '#type' => 'select',
      '#title' => $this->t('Provider'),
      '#options' => ['gemini' => $this->t('Google Gemini')],
      '#default_value' => (string) $config->get('ai.provider') ?: 'gemini',
      '#disabled' => TRUE,
      '#description' => $this->t('One provider in this version.'),
    ];
    $form['ai_key_source'] = [
      '#type' => 'select',
      '#title' => $this->t('Where the Gemini key is stored'),
      '#options' => [
        'config' => $this->t('In configuration (simple)'),
        'key' => $this->t('In the Key module (recommended)'),
      ],
      '#default_value' => (string) $config->get('ai.key_source') ?: 'config',
    ];
    $form['ai_api_key'] = [
      '#type' => 'password',
      '#title' => $this->t('Gemini API key'),
      '#description' => $has_key
        ? $this->t('A key is saved. Leave empty to keep it.')
        : $this->t('A key from Google AI Studio.'),
      '#attributes' => ['autocomplete' => 'new-password'],
    ];
    $form['ai_key_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Key ID'),
      '#default_value' => (string) $config->get('ai.key_id'),
      '#states' => ['visible' => [':input[name="ai_key_source"]' => ['value' => 'key']]],
    ];
    $form['ai_model'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Model'),
      '#default_value' => (string) $config->get('ai.model') ?: 'gemini-2.5-flash',
    ];
    $form['ai_language'] = [
      '#type' => 'select',
      '#title' => $this->t('Draft language'),
      '#options' => ['ar' => $this->t('Arabic'), 'en' => $this->t('English')],
      '#default_value' => (string) $config->get('ai.language') ?: 'ar',
    ];
    $form['ai_tone'] = [
      '#type' => 'select',
      '#title' => $this->t('Tone'),
      '#options' => [
        'friendly' => $this->t('Friendly'),
        'formal' => $this->t('Formal'),
        'casual' => $this->t('Casual'),
        'apologetic' => $this->t('Apologetic'),
        'promotional' => $this->t('Promotional'),
      ],
      '#default_value' => (string) $config->get('ai.tone') ?: 'friendly',
    ];
    $form['ai_max_length'] = [
      '#type' => 'number',
      '#title' => $this->t('Maximum length'),
      '#default_value' => (int) $config->get('ai.max_length') ?: 320,
      '#min' => 40,
      '#max' => 2000,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $config = $this->config(Settings::CONFIG_NAME);
    $key = trim((string) $form_state->getValue('ai_api_key'));
    $config
      ->set('ai.enabled', (bool) $form_state->getValue('ai_enabled'))
      ->set('ai.provider', 'gemini')
      ->set('ai.key_source', (string) $form_state->getValue('ai_key_source'))
      ->set('ai.key_id', trim((string) $form_state->getValue('ai_key_id')))
      ->set('ai.model', trim((string) $form_state->getValue('ai_model')))
      ->set('ai.language', (string) $form_state->getValue('ai_language'))
      ->set('ai.tone', (string) $form_state->getValue('ai_tone'))
      ->set('ai.max_length', max(40, min(2000, (int) $form_state->getValue('ai_max_length'))));
    if ($key !== '') {
      $config->set('ai.api_key', $key);
    }
    $config->save();
    parent::submitForm($form, $form_state);
  }

}
