<?php

declare(strict_types=1);

namespace Drupal\whats360_order_alerts\Api;

/**
 * Calls the Whats360 API.
 */
interface Whats360ClientInterface {

  /**
   * Sends one text message.
   */
  public function sendText(string $device_id, string $jid, string $message, string $idempotency_key = ''): SendResult;

  /**
   * Sends one image.
   */
  public function sendImage(string $device_id, string $jid, string $url, string $caption = ''): SendResult;

  /**
   * Sends one video.
   */
  public function sendVideo(string $device_id, string $jid, string $url, string $caption = ''): SendResult;

  /**
   * Sends one audio file.
   */
  public function sendAudio(string $device_id, string $jid, string $url): SendResult;

  /**
   * Sends one document.
   */
  public function sendDocument(string $device_id, string $jid, string $url, string $caption = ''): SendResult;

  /**
   * Lists the devices on the account.
   */
  public function listInstances(): ApiResult;

  /**
   * Reads the status of one device.
   */
  public function instanceStatus(string $device_id): ApiResult;

  /**
   * Reads the QR code of one device as JSON.
   */
  public function instanceQr(string $device_id): ApiResult;

  /**
   * Gets the interactive QR page URL of one device.
   */
  public function instanceQrPage(string $device_id): ApiResult;

  /**
   * Creates a device.
   */
  public function createInstance(string $id, string $name = ''): ApiResult;

  /**
   * Connects a device.
   */
  public function connectInstance(string $device_id): ApiResult;

  /**
   * Disconnects a device.
   */
  public function disconnectInstance(string $device_id): ApiResult;

  /**
   * Deletes a device.
   */
  public function deleteInstance(string $device_id): ApiResult;

}
