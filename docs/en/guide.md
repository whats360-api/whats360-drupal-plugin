# Whats360 Order Alerts: user guide

Whats360 Order Alerts sends a WhatsApp message from your own Whats360 account when a Drupal Commerce order is placed, paid, shipped, delivered, cancelled, refunded or fails. Every message is built from a template you write, sent through the Whats360 API with your own device and token, and recorded in a log you can filter.

## Requirements

- Drupal 11.5 or newer (`core_version_requirement: ^11.5`).
- PHP 8.3 or newer.
- Drupal Commerce 3.x (`commerce_order`, `commerce_payment`).
- A Whats360 account with a connected device, and the API token from the developer page.
- Optional: the Key module, if you want the token kept outside exported configuration.

Tested on Drupal 11.5.0 with Commerce 3.4.0 and PHP 8.4; PHP 8.3 is covered by the CI matrix.

## Install

1. `composer require whats360/whats360-order-alerts` (or place the module in `modules/custom`). The drupal.org package `drupal/whats360_order_alerts` is being repackaged and should not be used until 1.0.1 is published.
2. Enable it: `drush en whats360_order_alerts`.
3. Go to **Configuration → Web services → Whats360 Order Alerts**.
4. Fill in the API base URL (default `https://whats360.live/api/v1`), the device ID, and the token, then save.
5. Open the **Templates** tab and switch on the events you want.

## Permissions

| Permission | What it allows |
|---|---|
| Administer Whats360 Order Alerts | Change settings and templates |
| View Whats360 Order Alerts log | Read the message log and the reports page |
| Send Whats360 Order Alerts test | Use the test send and the manual send form |
| Administer Whats360 Order Alerts devices and campaigns | Create devices, read QR codes, run campaigns |

## Events

| Event key | Fires when | Repeatable |
|---|---|---|
| `order_placed` | An order is placed (and again when it moves to a processing state) | Yes, once per transition |
| `order_processing` | An order moves to a validation or fulfilment state | Yes |
| `order_paid` | A payment is completed | No, guarded per order |
| `order_shipped` | A shipment is marked shipped | Yes, once per shipment |
| `order_delivered` | The order is completed | Yes |
| `order_cancelled` | The order is cancelled | Yes |
| `order_refunded` | A payment is refunded | Yes |
| `order_failed` | A payment fails | Yes |
| `order_status_changed` | Any other status change | Yes |

Each event has its own template, its own language and its own on/off switch. Duplicate sends are stopped by a fingerprint: the same event, order status and recipient within the configured window is skipped and recorded as `skipped`.

## Placeholders

Templates use `{placeholder}` or `{{placeholder}}`. These are the only supported names:

`{customer_name}` `{order_number}` `{order_total}` `{order_status}` `{site_name}` `{order_url}` `{tracking_link}`

Rules taken from the Whats360 WordPress and Joomla plugins:

- A line that is empty after replacement is dropped.
- A `Label: {placeholder}` line is dropped entirely when the placeholder is empty.
- When the customer name is missing the message says "there" in English and "عميلنا العزيز" in Arabic.

## Sending

Messages are never sent inside the order save request. A queue worker does the sending, so a slow or failing API never blocks checkout.

- One queue item per recipient, so a failure for one recipient does not block another.
- Retries: 60 s, 300 s, then 900 s, up to the configured limit.
- A 429 answer is retried. An ordinary 4xx is a permanent failure and is not retried. A 5xx, a timeout or a 200 without a success flag leaves the row `unknown`, and the claim is kept so nothing is sent twice.
- Sandbox mode blocks every outgoing request locally and records the attempt as skipped.

## The log

**Reports → Whats360 Order Alerts** lists every message with its event, order, recipient, status and error. Statuses are `queued`, `sent`, `failed`, `skipped` and `unknown`. The same page has a **Reports** tab with totals per status and a seven day table. Old rows are pruned after the retention period set in the settings.

## Test send and manual send

- **Test send** sends a short text to one number so you can confirm the device and token before going live.
- **Manual send** sends a text, image, video, audio file or document. Media must be an https URL on a public host with an allowed extension and at most 16 MB. Both forms are rate limited to ten messages per hour per user and respect sandbox mode.

## Devices

The **Devices** tab lists the devices on the account and lets you create one, read its QR code, reconnect, disconnect or delete it. Nothing is created or deleted without an explicit action from an administrator.

## Campaigns

The **Campaigns** tab lists campaigns, creates one, adds recipients, and starts, pauses, resumes, stops or deletes it. Limits are the ones the API documents: daily limit up to 1000, batch size 1 to 50, sending hours 0 to 23, type `promotional` or `transactional`.

## Incoming webhook

The module accepts Whats360 events at `POST /whats360/webhook`:

1. Switch on **Accept incoming webhook events** in the settings and set a secret.
2. Point the Whats360 webhook at `https://your-site.example/whats360/webhook` and send the same secret in the `X-Webhook-Secret` header.
3. Accepted types: `new_incoming_message`, `outgoing_message_sent`, `message_send_failed`, `subscription_ending`, `numbered_option_reply`.

A wrong secret gets a 403 and the refusal is logged. A known type is turned into a `Whats360WebhookEvent` that other modules can listen to; the module itself stores nothing.

## AI drafts

The **AI** tab can draft a template with Gemini using your own API key. Only placeholder names and field names are sent to Google, never customer data. The key can live in configuration or in the Key module. The draft lands in the template box for you to edit; nothing is saved or sent automatically.

## Sandbox

Sandbox mode blocks every outgoing HTTP request to Whats360 and records what would have been sent. Use it on a staging copy of the store.

## Uninstall

Uninstalling removes the configuration and, when **Delete data on uninstall** is on, the log and claim tables. Leave it off to keep the history.

## API endpoints used

`/send-text` `/send-image` `/send-video` `/send-audio` `/send-doc` `/instances` `/instances/create` `/instances/connect` `/instances/disconnect` `/instances/status` `/instances/qr` `/instances/delete` `/campaigns` `/campaigns/create` `/campaigns/recipients` `/campaigns/start` `/campaigns/pause` `/campaigns/resume` `/campaigns/stop` `/campaigns/status` `/campaigns/delete`

Numbered options and group messages are not separate endpoints: the module composes the text and sends it through `/send-text`, and group IDs end in `@g.us`.

## Troubleshooting

- **Nothing is sent.** Check that the event is switched on, that the template is not empty, and that the log shows `queued` rows. Run cron; the queue worker needs it.
- **`failed` with 401 or 403.** The token is wrong or revoked. Read a fresh one from the developer page.
- **`skipped` rows.** Sandbox is on, the customer has no phone number, or the duplicate fingerprint matched.
- **`unknown` rows.** The API did not answer clearly. Check the message in Whats360 before resending; the module will not resend on its own.
- **A media message fails.** The URL must be https, public, with an allowed extension and under 16 MB.
