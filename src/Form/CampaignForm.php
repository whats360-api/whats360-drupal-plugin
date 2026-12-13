<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\whats360_order_alerts\Api\Whats360ClientInterface;
use Drupal\whats360_order_alerts\Service\Settings;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Creates a campaign, or changes the state of one.
 *
 * Creating a campaign sends nothing: a campaign sends only when it is started,
 * and starting it is a separate choice on this form.
 */
final class CampaignForm extends FormBase {

  /**
   * The lifecycle actions.
   */
  public const ACTIONS = ['create', 'start', 'pause', 'resume', 'stop', 'delete'];

  /**
   * Constructs the form.
   */
  public function __construct(
    protected Whats360ClientInterface $client,
    protected Settings $settings,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new self(
      $container->get('whats360_order_alerts.client'),
      $container->get('whats360_order_alerts.settings'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'whats360_order_alerts_campaign';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['action'] = [
      '#type' => 'select',
      '#title' => $this->t('Action'),
      '#options' => [
        'create' => $this->t('Create a campaign (sends nothing)'),
        'start' => $this->t('Start'),
        'pause' => $this->t('Pause'),
        'resume' => $this->t('Resume'),
        'stop' => $this->t('Stop'),
        'delete' => $this->t('Delete'),
      ],
      '#required' => TRUE,
    ];
    $form['campaign_id'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Campaign ID'),
      '#description' => $this->t('Needed for every action except create.'),
    ];
    $form['name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Campaign name'),
      '#description' => $this->t('Create only.'),
    ];
    $form['message_content'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Message'),
      '#description' => $this->t('Create only. Variables such as {{name}} are allowed.'),
    ];
    $form['daily_limit'] = [
      '#type' => 'number',
      '#title' => $this->t('Daily limit'),
      '#min' => 1,
      '#max' => 1000,
      '#default_value' => 500,
    ];
    $form['warning'] = [
      '#markup' => '<p><strong>' . $this->t('Starting a campaign sends real messages to every recipient. Test with numbers you own, and message only people who agreed to receive them.') . '</strong></p>',
    ];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Run'),
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $action = (string) $form_state->getValue('action');
    if ($action !== 'create' && trim((string) $form_state->getValue('campaign_id')) === '') {
      $form_state->setErrorByName('campaign_id', $this->t('A campaign ID is required for this action.'));
    }
    if ($action === 'create') {
      if (trim((string) $form_state->getValue('name')) === '') {
        $form_state->setErrorByName('name', $this->t('A name is required.'));
      }
      if (trim((string) $form_state->getValue('message_content')) === '') {
        $form_state->setErrorByName('message_content', $this->t('A message is required.'));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $device = $this->settings->getInstanceId();
    if ($device === '') {
      $this->messenger()->addError($this->t('No device is configured.'));
      return;
    }
    $action = (string) $form_state->getValue('action');
    $campaign_id = trim((string) $form_state->getValue('campaign_id'));

    $result = match ($action) {
      'create' => $this->client->createCampaign($device, [
        'name' => trim((string) $form_state->getValue('name')),
        'message_content' => trim((string) $form_state->getValue('message_content')),
        'daily_limit' => (int) $form_state->getValue('daily_limit'),
      ]),
      'start' => $this->client->startCampaign($device, $campaign_id),
      'pause' => $this->client->pauseCampaign($device, $campaign_id),
      'resume' => $this->client->resumeCampaign($device, $campaign_id),
      'stop' => $this->client->stopCampaign($device, $campaign_id),
      'delete' => $this->client->deleteCampaign($device, $campaign_id),
      default => NULL,
    };
    if ($result === NULL) {
      $this->messenger()->addError($this->t('Unknown action.'));
      return;
    }
    if ($result->ok) {
      $this->messenger()->addStatus($this->t('The service accepted @action.', ['@action' => $action]));
    }
    else {
      $this->messenger()->addError($this->t('The service refused: @error', ['@error' => $result->error]));
    }
  }

}
