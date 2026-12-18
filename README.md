# Whats360 Order Alerts for Drupal Commerce

Send a WhatsApp message from **your own Whats360 account** when a Drupal Commerce order is placed, paid, shipped, delivered, cancelled, refunded or fails. Every message comes from a template you write, goes out through the Whats360 API with your device and your token, and lands in a log you can filter.

No third-party relay, no shared sender: the message leaves from the number you already use for support.

![Settings](docs/images/settings.png)

## Features

1. **Connection settings.** API base URL, device ID, token, message language, default recipients, default country code, and a switch to send to the customer's billing phone instead.
2. **Order events.** Nine events with real Commerce hooks, one switch each.
3. **Templates in Arabic and English.** A separate text per language per event, with the site default as fallback.
4. **Dynamic placeholders.** Seven supported names, plus the Whats360 family rules for empty values.
5. **Sending outside the checkout.** A queue worker sends, so a slow API never blocks an order.
6. **Message log.** Every attempt recorded with event, order, recipient, status and error, filterable, with a retention period.
7. **Retries.** 60 s, 300 s, 900 s, up to a configurable limit (3 by default, 1 to 5). Only a 429, or a request that certainly never left the site, is retried; an ordinary 4xx is permanent and a 5xx or a timeout is recorded as `unknown`.
8. **Duplicate protection.** An atomic claim plus a fingerprint, so the same event never messages the same customer twice.
9. **Test send.** One short text to one number, to prove the device and token before going live.
10. **Manual send.** Text, image, video, audio or document to any number, rate limited to ten per hour per user.
11. **Permissions.** Four permissions, so a store manager can read the log without touching the token.
12. **Sandbox mode.** Blocks every outgoing request locally and records what would have been sent.
13. **Devices.** List, create, connect, read the QR, disconnect and delete the numbers on the account.
14. **Campaigns.** Create a campaign, add recipients, start, pause, resume, stop and delete it.
15. **Incoming webhook and triggers.** Receives Whats360 events on a secret-guarded URL and turns them into a Drupal event other modules can listen to.

![Templates](docs/images/templates.png)

## Requirements

- Drupal **11.5 or newer** (`core_version_requirement: ^11.5`).
- PHP **8.3 or newer**.
- Drupal Commerce 3.x (`commerce_order`, `commerce_payment`).
- A Whats360 account with a connected device, and the API token from the developer page.
- Optional: the **Key** module, to keep the token out of exported configuration.

Tested on Drupal 11.5.0 with Commerce 3.4.0 and PHP 8.4. PHP 8.3 and 8.4 are both covered by the CI matrix.

## Install

Install from Packagist, from the repository, or from the drupal.org project page:

```bash
composer require whats360/whats360-order-alerts
drush en whats360_alerts
```

From drupal.org, use the project https://www.drupal.org/project/whats360_alerts and then `drush en whats360_alerts`. Do not use the drupal.org project `whats360_order_alerts`: its 1.0.0 archive nests the module one directory too deep, so Drupal never sees the module. The GitHub tag `1.0.0` and the Packagist package above contain the same code, laid out correctly.

Then:

1. Go to **Configuration → Web services → Whats360 Order Alerts**.
2. Paste the API base URL (default `https://whats360.live/api/v1`), the device ID and the token.
3. Choose where the token is stored: configuration, or a Key entity.
4. Pick the message language, the default recipients, and the country code used to normalise local numbers.
5. Save. The module refuses to send anything until the terms checkbox is ticked.

Grant the permissions you need:

| Permission | What it allows |
|---|---|
| Administer Whats360 Order Alerts | Change settings and templates |
| View Whats360 Order Alerts log | Read the log and the reports page |
| Send Whats360 Order Alerts test | Test send and manual send |
| Administer Whats360 Order Alerts devices and campaigns | Devices, QR codes and campaigns |

## Events

| Event key | Fires when | Repeatable |
|---|---|---|
| `order_placed` | The order is placed, and again when it moves to a processing state | Once per transition |
| `order_processing` | The order moves to a validation or fulfilment state | Yes |
| `order_paid` | A payment completes | No, guarded per order |
| `order_shipped` | A shipment is marked shipped | Once per shipment |
| `order_delivered` | The order is completed | Yes |
| `order_cancelled` | The order is cancelled | Yes |
| `order_refunded` | A payment is refunded | Yes |
| `order_failed` | A payment fails | Yes |
| `order_status_changed` | Any other status change | Yes |

The event names come from the store itself: Commerce order transitions, payment events and shipment events. Nothing is guessed from a status label.

## Placeholders

Templates use `{placeholder}` or `{{placeholder}}`. These are the only supported names:

| Placeholder | Value |
|---|---|
| `{customer_name}` | The billing name, or "there" / "عميلنا العزيز" when missing |
| `{order_number}` | The order number |
| `{order_total}` | The formatted total |
| `{order_status}` | The order status label |
| `{site_name}` | The site name |
| `{order_url}` | A link to the order |
| `{tracking_link}` | The shipment tracking link, when there is one |

Family rules, taken from the Whats360 WordPress and Joomla plugins:

- A line that ends up empty is dropped.
- A `Label: {placeholder}` line is dropped whole when the placeholder has no value.
- Unsupported names are left as they are, so a typo is visible instead of silently vanishing.

## Sending, retries and duplicates

- Messages are queued, never sent inside the order save request.
- One queue item per recipient: a failure for one recipient does not block another.
- Retries after 60 s, 300 s and 900 s, up to the configured limit.
- A 429 is retried. An ordinary 4xx is permanent and is not retried. A 5xx, a timeout, or a 200 without a success flag leaves the row `unknown` and keeps the claim, so nothing is sent twice.
- The fingerprint is a hash of order, event, status, recipient, extra text and device. The same combination inside the window is recorded as `skipped`.

## Log and reports

**Reports → Whats360 Order Alerts** lists every message with status `queued`, `sent`, `failed`, `skipped` or `unknown`, filterable by status and event, with a retention period that prunes old rows. The **Reports** tab shows totals per status and a seven-day table.

![Log](docs/images/log.png)

![Reports](docs/images/reports.png)

## Manual send

Text, image, video, audio or document to any number or group ID. Media must be an https URL on a public host, with an allowed extension per type and at most 16 MB. Ten messages per hour per user, and sandbox mode still applies.

![Manual send](docs/images/send.png)

## Devices

The **Devices** tab lists the numbers on the account and lets an administrator create one, read its QR code, reconnect, disconnect or delete it. Nothing is created or deleted without an explicit action.

![Devices](docs/images/devices.png)

## Campaigns

Create a campaign, add recipients, then start, pause, resume, stop or delete it. The limits are the ones the API documents: daily limit up to 1000, batch size 1 to 50, sending hours 0 to 23, type `promotional` or `transactional`.

![Campaigns](docs/images/campaigns.png)

## Incoming webhook

1. Switch on **Accept incoming webhook events** and set a secret.
2. Point Whats360 at `https://your-site.example/whats360/webhook` with the same secret in the `X-Webhook-Secret` header.
3. Accepted types: `new_incoming_message`, `outgoing_message_sent`, `message_send_failed`, `subscription_ending`, `numbered_option_reply`.

A wrong secret gets a 403 and the refusal is logged. A known type becomes a `Whats360WebhookEvent` that any module can subscribe to; the module stores nothing itself.

## AI drafts

The **AI writer** tab drafts a template with Gemini using your own API key, kept in configuration or in the Key module. Only placeholder names and field names are sent to Google, never customer data or a real order. The draft lands in the template box for you to edit; nothing is saved or sent automatically.

![AI writer](docs/images/ai.png)

## Sandbox

Sandbox mode blocks every outgoing HTTP request to Whats360 and records what would have been sent. Use it on a staging copy of the store.

## FAQ

**Do I need a Whats360 subscription?** Yes. The module talks to your own Whats360 account; it does not send anything by itself.

**Does it send during checkout?** No. Sending happens in a queue worker after the order is saved.

**What happens if the API is down?** A 429 is retried with backoff. A 5xx or a timeout is marked `unknown` and is not resent automatically, because the request may have arrived.

**Can I use it without the Key module?** Yes. The token then lives in configuration, so keep it out of exported YAML or use a settings override.

**Which stores are supported?** Drupal Commerce 3.x in 1.0.0. Ubercart, Basket, Basic Cart and WT Commerce have no order entity and no order events, so they are not supported.

**Where do I get the token and the device ID?** On the Developers page of your Whats360 dashboard.

## Try it

Sign up at https://whats360.live and your account is activated instantly: try it yourself. Plans start at 350 EGP/month (about $6), with a 48-hour free trial with all features and no card required.

## Links

- Website: https://whats360.live
- API documentation: https://github.com/whats360-api/whats360-api-docs
- All Whats360 plugins: https://github.com/whats360-api/whats360-plugins-info
- User guide, English: [docs/en/guide.md](docs/en/guide.md)
- دليل المستخدم بالعربي: [docs/ar/guide.md](docs/ar/guide.md)
- Implementation status: [docs/STATUS.md](docs/STATUS.md)

## Licence

GPL-2.0-or-later.
