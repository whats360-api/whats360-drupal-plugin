<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\whats360_order_alerts\Api\Whats360ClientInterface;
use Drupal\whats360_order_alerts\Service\Settings;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Runs one device action against the Whats360 API.
 */
final class DeviceActionForm extends FormBase {

  /**
   * The actions this form can run.
   */
  public const ACTIONS = ['connect', 'disconnect', 'delete'];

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
    return 'whats360_order_alerts_device_action';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['device'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Device ID'),
      '#required' => TRUE,
      '#description' => $this->t('The instance_id from the device list.'),
    ];
    $form['action'] = [
      '#type' => 'select',
      '#title' => $this->t('Action'),
      '#options' => [
        'connect' => $this->t('Connect'),
        'disconnect' => $this->t('Disconnect'),
        'delete' => $this->t('Delete'),
      ],
      '#required' => TRUE,
    ];
    $form['notice'] = [
      '#markup' => '<p>' . $this->t('Disconnecting or deleting really changes the device. Use a test device.') . '</p>',
    ];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Run the action'),
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $device = trim((string) $form_state->getValue('device'));
    $action = (string) $form_state->getValue('action');
    $result = match ($action) {
      'connect' => $this->client->connectInstance($device),
      'disconnect' => $this->client->disconnectInstance($device),
      'delete' => $this->client->deleteInstance($device),
      default => NULL,
    };
    if ($result === NULL) {
      $this->messenger()->addError($this->t('Unknown action.'));
      return;
    }
    if ($result->ok) {
      $this->messenger()->addStatus($this->t('The service answered @action for @device.', [
        '@action' => $action,
        '@device' => $device,
      ]));
    }
    else {
      $this->messenger()->addError($this->t('The service refused: @error', ['@error' => $result->error]));
    }
  }

}
