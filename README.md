# Whats360 Order Alerts (Drupal)

Sends a WhatsApp message from your own Whats360 account when a Drupal Commerce
order is placed, paid, fulfilled or cancelled.

This repository holds the Drupal module `whats360_order_alerts`. It is a port of
the Whats360 WordPress and Joomla plugins: same settings, same templates, same
variables, same log, same retry and duplicate rules, with the store-specific
parts written for Drupal.

## Status

Work in progress. See docs/STATUS.md for what is done, what is not, and the exact
test results. Nothing here is a released version.

## Requirements

- Drupal 11.5
- Drupal Commerce 3.4
- PHP 8.3 or later

## What works today

- Order events from Drupal Commerce: placed, processing, delivered, cancelled,
  refunded, payment failed, paid in full, and any other status change.
- One message template per event, per language (Arabic and English), with the
  seven placeholders the Whats360 plugins use.
- A log of every attempt and every skipped event, with the HTTP code, the
  service reply and the provider message ID when the service returns one.
- A queue worker that sends outside the order request, with an atomic claim that
  stops the same event from being sent twice.
- Sandbox mode that never reaches the network.
- Optional Key module support for the token.

## Not in this repository yet

Media sending, device management, campaigns, the incoming webhook, manual send,
reports, the AI writer, the Arabic and English guides, functional tests and CI.

## Licence

GPL-2.0-or-later.
