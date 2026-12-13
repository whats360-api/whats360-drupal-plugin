<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Service;

use Drupal\whats360_order_alerts\Api\MediaUrlGuard;
use Drupal\whats360_order_alerts\Api\SendResult;
use Drupal\whats360_order_alerts\Api\Whats360ClientInterface;

/**
 * Sends one media message after checking the URL.
 *
 * The Whats360 API takes a public URL, not an upload, so the URL is checked
 * before anything leaves the site. Sandbox mode is handled by the caller: this
 * service is only reached when a real send is allowed.
 */
class MediaSender {

  /**
   * The message types the API documents.
   */
  public const TYPES = ['image', 'video', 'audio', 'document'];

  /**
   * Constructs the sender.
   */
  public function __construct(
    protected Whats360ClientInterface $client,
    protected MediaUrlGuard $guard,
  ) {}

  /**
   * Sends one media message.
   */
  public function send(string $type, string $device_id, string $jid, string $url, string $caption = ''): SendResult {
    if (!in_array($type, self::TYPES, TRUE)) {
      return new SendResult(SendResult::FAILED, NULL, '', '', 'unknown_media_type', FALSE);
    }
    $check = $this->guard->check($url, $type);
    if (!$check['ok']) {
      return new SendResult(SendResult::FAILED, NULL, '', '', $check['error'], FALSE);
    }
    return match ($type) {
      'image' => $this->client->sendImage($device_id, $jid, $url, $caption),
      'video' => $this->client->sendVideo($device_id, $jid, $url, $caption),
      'audio' => $this->client->sendAudio($device_id, $jid, $url),
      'document' => $this->client->sendDocument($device_id, $jid, $url, $caption),
    };
  }

}
