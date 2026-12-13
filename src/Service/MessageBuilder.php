<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\whats360_order_alerts\Event\Whats360MessageEvent;
use Drupal\whats360_order_alerts\Integration\OrderSnapshot;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Builds the message text for one order event.
 *
 * The placeholders are the seven the Whats360 plugins use:
 * {site_name} {customer_name} {order_number} {order_total} {order_status}
 * {tracking_link} {customer_phone}. The builder works on an OrderSnapshot, so
 * it knows nothing about the store system that produced it.
 */
class MessageBuilder {

  /**
   * Constructs the builder.
   */
  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected ModuleHandlerInterface $moduleHandler,
    protected TemplateRenderer $renderer,
    protected Settings $settings,
    protected EventDispatcherInterface $eventDispatcher,
  ) {}

  /**
   * Builds the message for an order event.
   */
  public function build(OrderSnapshot $order, string $event_key, array $context = []): string {
    $language = $this->resolveLanguage();
    $templates = $this->settings->getTemplates($event_key);
    $template = trim((string) ($templates[$language] ?? ''));
    if ($template === '') {
      foreach ($templates as $candidate) {
        if (trim((string) $candidate) !== '') {
          $template = (string) $candidate;
          break;
        }
      }
    }
    if ($template === '') {
      $template = (string) ($this->defaultTemplates()[$event_key] ?? '');
    }

    $variables = $order->toVariables(
      (string) $this->configFactory->get('system.site')->get('name'),
      (string) ($context['tracking_link'] ?? '')
    );
    if ($order->customerPhone === '' && !empty($context['customer_phone'])) {
      $variables['{customer_phone}'] = (string) $context['customer_phone'];
    }

    $message = $this->renderer->render($template, $variables, $language);

    $event = new Whats360MessageEvent($order, $event_key, $message, $context);
    $this->eventDispatcher->dispatch($event, Whats360MessageEvent::EVENT_NAME);
    $message = $event->getMessage();

    $this->moduleHandler->alter('whats360_order_alerts_message', $message, $order, $event_key);

    return trim($message);
  }

  /**
   * Resolves the template language: the configured one, or the site default.
   */
  public function resolveLanguage(): string {
    $configured = $this->settings->getLanguage();
    if ($configured !== '' && $configured !== 'auto') {
      return $configured;
    }
    $site_language = (string) $this->configFactory->get('system.site')->get('default_langcode');
    return $site_language === '' ? 'en' : $site_language;
  }

  /**
   * Built-in fallback templates, used only when no template is configured.
   */
  protected function defaultTemplates(): array {
    return [
      'order_placed' => "Hello {customer_name}, your order {order_number} has been received.\nThe total amount is {order_total}.",
      'order_processing' => "Hello {customer_name}, your order {order_number} is confirmed and we have started preparing it.",
      'order_shipped' => "Hello {customer_name}, your order {order_number} has shipped.\nYou can follow it here: {tracking_link}",
      'order_delivered' => "Hello {customer_name}, your order {order_number} has been delivered successfully.",
      'order_cancelled' => "Hello {customer_name}, your order {order_number} has been cancelled.",
      'order_refunded' => "Hello {customer_name}, the refund for your order {order_number} has been processed.\nThe amount is {order_total}.",
      'order_failed' => "Hello {customer_name}, the payment for your order {order_number} did not go through.",
      'order_paid' => "Hello {customer_name}, we have received your payment.\nThe amount received is {order_total}.",
      'order_status_changed' => "Hello {customer_name}, your order {order_number} is now {order_status}.",
    ];
  }

}
