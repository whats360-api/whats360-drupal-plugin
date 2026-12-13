<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Api;

/**
 * Sends text messages through the Whats360 API.
 */
interface Whats360ClientInterface {

  /**
   * Sends one text message.
   *
   * @param string $device_id
   *   The Whats360 device (instance) ID that sends the message.
   * @param string $jid
   *   The WhatsApp chat ID, for example 201030741766@s.whatsapp.net.
   * @param string $message
   *   The message text.
   * @param string $idempotency_key
   *   Optional key the service can use to recognise a repeated send.
   *
   * @return \Drupal\whats360_order_alerts\Api\SendResult
   *   The result of the call.
   */
  public function sendText(string $device_id, string $jid, string $message, string $idempotency_key = ''): SendResult;

}
