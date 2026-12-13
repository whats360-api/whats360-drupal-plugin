<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Flood\FloodInterface;
use Drupal\whats360_order_alerts\Service\AiWriter;
use Drupal\whats360_order_alerts\Service\Settings;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Returns one AI draft. It never saves and never sends.
 */
final class AiDraftController extends ControllerBase {

  /**
   * Drafts one user may ask for per hour.
   */
  public const FLOOD_LIMIT = 10;

  /**
   * Constructs the controller.
   */
  public function __construct(
    protected AiWriter $writer,
    protected Settings $settings,
    protected FloodInterface $flood,
  ) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new self(
      $container->get('whats360_order_alerts.ai_writer'),
      $container->get('whats360_order_alerts.settings'),
      $container->get('flood'),
    );
  }

  /**
   * Returns a draft for one event.
   */
  public function draft(Request $request): JsonResponse {
    if (!$this->writer->isAvailable()) {
      return new JsonResponse(['ok' => FALSE, 'error' => 'not_configured'], 200);
    }
    if (!$this->flood->isAllowed('whats360_order_alerts_ai', self::FLOOD_LIMIT, 3600)) {
      return new JsonResponse(['ok' => FALSE, 'error' => 'too_many'], 200);
    }
    $this->flood->register('whats360_order_alerts_ai', 3600);

    $event_key = (string) $request->request->get('event', '');
    if (!in_array($event_key, Settings::EVENT_KEYS, TRUE)) {
      return new JsonResponse(['ok' => FALSE, 'error' => 'unknown_event'], 200);
    }
    $language = (string) $this->settings->get('ai.language', 'ar');
    $tone = (string) $this->settings->get('ai.tone', 'friendly');
    $max_length = (int) $this->settings->get('ai.max_length', 320);

    return new JsonResponse($this->writer->draft($event_key, $language, $tone, $max_length));
  }

}
