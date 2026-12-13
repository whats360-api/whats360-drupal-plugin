<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Form;

use Drupal\Core\Flood\FloodInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\whats360_order_alerts\Api\Whats360ClientInterface;
use Drupal\whats360_order_alerts\Service\RecipientResolver;
use Drupal\whats360_order_alerts\Service\Settings;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Sends one real message and shows exactly what the service answered.
 */
final class TestSendForm extends FormBase {

  /**
   * How many test messages one user may send per hour.
   */
  public const FLOOD_LIMIT = 3;

  /**
   * Constructs the form.
   */
  public function __construct(
    protected Settings $settings,
    protected RecipientResolver $recipients,
    protected Whats360ClientInterface $client,
    protected FloodInterface $flood,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new self(
      $container->get('whats360_order_alerts.settings'),
      $container->get('whats360_order_alerts.recipient_resolver'),
      $container->get('whats360_order_alerts.client'),
      $container->get('flood'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'whats360_order_alerts_test_send';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['notice'] = [
      '#markup' => '<p>' . $this->t('This sends one real WhatsApp message through your own Whats360 account, and it counts against your plan.') . '</p>',
    ];
    if ($this->settings->isSandbox()) {
      $form['sandbox'] = [
        '#markup' => '<p><strong>' . $this->t('Sandbox mode is on: nothing will be sent.') . '</strong></p>',
      ];
    }
    $form['recipient'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Recipient number'),
      '#required' => TRUE,
      '#description' => $this->t('International form, for example 201030741766.'),
    ];
    $form['message'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Message'),
      '#required' => TRUE,
      '#rows' => 4,
      '#default_value' => $this->t('Test message from @site.', ['@site' => $this->config('system.site')->get('name')]),
    ];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Send the test message'),
    ];

    $result = $form_state->get('whats360_result');
    if (is_array($result)) {
      $form['result'] = [
        '#type' => 'details',
        '#title' => $this->t('What the service answered'),
        '#open' => TRUE,
        'table' => [
          '#type' => 'table',
          '#rows' => $result,
          '#header' => [$this->t('Item'), $this->t('Value')],
        ],
      ];
    }

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $number = $this->recipients->normalizeNumber((string) $form_state->getValue('recipient'));
    if ($number === '') {
      $form_state->setErrorByName('recipient', $this->t('That is not a usable phone number.'));
      return;
    }
    if (trim((string) $form_state->getValue('message')) === '') {
      $form_state->setErrorByName('message', $this->t('The message is empty.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    if (!$this->flood->isAllowed('whats360_order_alerts_test', self::FLOOD_LIMIT, 3600)) {
      $this->messenger()->addError($this->t('Too many test messages. Try again in an hour.'));
      return;
    }
    $this->flood->register('whats360_order_alerts_test', 3600);

    $number = $this->recipients->normalizeNumber((string) $form_state->getValue('recipient'));
    $message = trim((string) $form_state->getValue('message'));
    $device = $this->settings->getInstanceId();

    if ($this->settings->isSandbox()) {
      $this->messenger()->addWarning($this->t('Sandbox mode is on, so nothing was sent.'));
      $form_state->set('whats360_result', [
        [$this->t('Outcome'), $this->t('Not sent (sandbox)')],
        [$this->t('Device'), $device],
        [$this->t('Recipient'), $number],
      ]);
      $form_state->setRebuild();
      return;
    }

    $result = $this->client->sendText($device, $number . '@s.whatsapp.net', $message);
    if ($result->isSent()) {
      $this->messenger()->addStatus($this->t('The service confirmed the message.'));
    }
    else {
      $this->messenger()->addError($this->t('The service did not confirm the message (@outcome): @error', [
        '@outcome' => $result->outcome,
        '@error' => $result->error,
      ]));
    }
    $form_state->set('whats360_result', [
      [$this->t('Outcome'), $result->outcome],
      [$this->t('HTTP code'), $result->httpCode === NULL ? $this->t('no answer') : (string) $result->httpCode],
      [
        $this->t('Message ID from the service'),
        $result->messageId === '' ? $this->t('the service returned none') : $result->messageId,
      ],
      [$this->t('Device'), $device],
      [$this->t('Recipient'), $number],
      [$this->t('Response'), $result->body === '' ? $this->t('empty') : $result->body],
    ]);
    $form_state->setRebuild();
  }

}
