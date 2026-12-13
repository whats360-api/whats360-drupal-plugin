<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Form;

use Drupal\Core\Flood\FloodInterface;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\whats360_order_alerts\Api\SendResult;
use Drupal\whats360_order_alerts\Api\Whats360ClientInterface;
use Drupal\whats360_order_alerts\Service\MediaSender;
use Drupal\whats360_order_alerts\Service\RecipientResolver;
use Drupal\whats360_order_alerts\Service\Settings;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Sends one message by hand: text, image, video, audio or document.
 */
final class ManualSendForm extends FormBase {

  /**
   * Messages one user may send per hour.
   */
  public const FLOOD_LIMIT = 10;

  /**
   * Constructs the form.
   */
  public function __construct(
    protected Settings $settings,
    protected RecipientResolver $recipients,
    protected Whats360ClientInterface $client,
    protected MediaSender $mediaSender,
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
      $container->get('whats360_order_alerts.media_sender'),
      $container->get('flood'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'whats360_order_alerts_manual_send';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    if ($this->settings->isSandbox()) {
      $form['sandbox'] = [
        '#markup' => '<p><strong>' . $this->t('Sandbox mode is on: nothing will be sent.') . '</strong></p>',
      ];
    }
    $form['type'] = [
      '#type' => 'select',
      '#title' => $this->t('Message type'),
      '#options' => [
        'text' => $this->t('Text'),
        'image' => $this->t('Image'),
        'video' => $this->t('Video'),
        'audio' => $this->t('Audio'),
        'document' => $this->t('Document'),
      ],
      '#required' => TRUE,
    ];
    $form['recipient'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Recipient number'),
      '#required' => TRUE,
      '#description' => $this->t('International form, or a group ID ending in @g.us.'),
    ];
    $form['body'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Message'),
      '#rows' => 4,
      '#description' => $this->t('Used for text, and as the caption for image, video and document.'),
    ];
    $form['url'] = [
      '#type' => 'url',
      '#title' => $this->t('Public file URL'),
      '#description' => $this->t('https only. Image: jpg, jpeg, png, webp. Video: mp4. Audio: mp3, ogg, m4a. Document: pdf, doc, docx, xls, xlsx, ppt, pptx, txt, csv. Up to 16 MB.'),
    ];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Send'),
    ];

    $result = $form_state->get('whats360_manual_result');
    if (is_array($result)) {
      $form['result'] = [
        '#type' => 'table',
        '#header' => [$this->t('Item'), $this->t('Value')],
        '#rows' => $result,
      ];
    }
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $type = (string) $form_state->getValue('type');
    $recipient = trim((string) $form_state->getValue('recipient'));
    if ($recipient === '') {
      $form_state->setErrorByName('recipient', $this->t('A recipient is required.'));
    }
    if ($type === 'text' && trim((string) $form_state->getValue('body')) === '') {
      $form_state->setErrorByName('body', $this->t('A text message is required.'));
    }
    if ($type !== 'text' && trim((string) $form_state->getValue('url')) === '') {
      $form_state->setErrorByName('url', $this->t('A public file URL is required for this type.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    if (!$this->flood->isAllowed('whats360_order_alerts_manual', self::FLOOD_LIMIT, 3600)) {
      $this->messenger()->addError($this->t('Too many messages. Try again in an hour.'));
      return;
    }
    $this->flood->register('whats360_order_alerts_manual', 3600);

    $type = (string) $form_state->getValue('type');
    $raw = trim((string) $form_state->getValue('recipient'));
    $device = $this->settings->getInstanceId();
    $jid = str_contains($raw, '@') ? $raw : $this->recipients->normalizeNumber($raw) . '@s.whatsapp.net';

    if ($this->settings->isSandbox()) {
      $this->messenger()->addWarning($this->t('Sandbox mode is on, so nothing was sent.'));
      $form_state->set('whats360_manual_result', [[$this->t('Outcome'), $this->t('Not sent (sandbox)')]]);
      $form_state->setRebuild();
      return;
    }

    $body = trim((string) $form_state->getValue('body'));
    $url = trim((string) $form_state->getValue('url'));
    $result = $type === 'text'
      ? $this->client->sendText($device, $jid, $body)
      : $this->mediaSender->send($type, $device, $jid, $url, $body);

    if ($result->isSent()) {
      $this->messenger()->addStatus($this->t('The service confirmed the message.'));
    }
    else {
      $this->messenger()->addError($this->t('Not sent (@outcome): @error', [
        '@outcome' => $result->outcome,
        '@error' => $result->error,
      ]));
    }
    $form_state->set('whats360_manual_result', [
      [$this->t('Outcome'), $result->outcome === SendResult::SENT ? $this->t('Sent') : $result->outcome],
      [$this->t('HTTP code'), $result->httpCode === NULL ? $this->t('no answer') : (string) $result->httpCode],
      [$this->t('Message ID'), $result->messageId === '' ? $this->t('the service returned none') : $result->messageId],
      [$this->t('Recipient'), $jid],
    ]);
    $form_state->setRebuild();
  }

}
