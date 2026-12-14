# Draft: Planet Drupal post

Status: **draft, not published.** Two things must be settled before it goes out: the price line (see the note at the bottom) and the project page link, which only exists once the module is published on drupal.org.

---

## Title options

1. Whats360 Order Alerts: WhatsApp order messages for Drupal Commerce
2. Stop losing orders in the inbox: WhatsApp alerts from Drupal Commerce

## Body

Every Drupal Commerce store already sends email. Almost nobody reads it. In markets where WhatsApp is how people actually talk to a shop, an order confirmation that lands in an inbox is a confirmation the customer never sees.

**Whats360 Order Alerts** closes that gap. When an order is placed, paid, shipped, delivered, cancelled, refunded or fails, the module sends a WhatsApp message from your own Whats360 account to the customer, or to your team, or both.

### What it does

- **Nine order events, wired to real Commerce hooks.** `order_placed`, `order_processing`, `order_paid`, `order_shipped`, `order_delivered`, `order_cancelled`, `order_refunded`, `order_failed` and a catch-all `order_status_changed`. Each one has its own switch, its own template and its own language.
- **Templates in Arabic and English**, with seven placeholders: customer name, order number, total, status, site name, order link and tracking link. A line that ends up empty is dropped, and a `Label: {placeholder}` line disappears whole when there is nothing to put in it.
- **Nothing is sent during checkout.** Messages are queued and sent by a queue worker, so a slow or failing API never holds up an order.
- **Retries that make sense.** 60 seconds, then 300, then 900. A rate-limit answer is retried, an ordinary 4xx is not, and an unclear answer is marked `unknown` instead of being sent twice.
- **No duplicate messages.** An atomic claim plus a fingerprint of order, event, status and recipient stops the same message going out twice.
- **A log you can actually read.** Every attempt with its status: `queued`, `sent`, `failed`, `skipped`, `unknown`. Filterable, with a retention setting, plus a reports tab with totals per status and per day.
- **Manual send and a test button.** Send a text, image, video, audio file or document by hand, and prove the device works before going live.
- **Devices and campaigns.** List the numbers on the account, read a QR code, and run a bulk campaign from the same screen.
- **An AI writer.** Draft a template with your own Gemini key. Only placeholder names leave the site, never customer data.
- **A sandbox switch** that blocks every outgoing request, so a staging copy never messages a real customer.
- **An incoming webhook** at `/whats360/webhook`, guarded by a shared secret, that turns Whats360 events into a Drupal event other modules can subscribe to.

### Install

```bash
composer require whats360/whats360-order-alerts
drush en whats360_order_alerts
```

Then open **Configuration → Web services → Whats360 Order Alerts**, paste your API token and device ID from the Whats360 developer page, choose where the token lives (configuration or the Key module), and switch on the events you want.

Requirements: Drupal 11.5 or newer, PHP 8.3 or newer, Drupal Commerce 3.x. Tested on Drupal 11.5 with Commerce 3.4 and PHP 8.4; PHP 8.3 and 8.4 both run in CI.

### Screenshots

![Settings](https://raw.githubusercontent.com/whats360-api/whats360-drupal-plugin/main/docs/images/settings.png)

![Templates](https://raw.githubusercontent.com/whats360-api/whats360-drupal-plugin/main/docs/images/templates.png)

![Log](https://raw.githubusercontent.com/whats360-api/whats360-drupal-plugin/main/docs/images/log.png)

### Getting started with Whats360

Whats360 is a WhatsApp Business platform: shared inbox, AI bot, campaigns and an API. Plans start at 350 EGP per month (the API plan is 7 USD). There is a free trial with all features and no card required, and a new account is activated as soon as you sign up.

### Links

- Drupal.org project: _to be added after publication_
- Source: https://github.com/whats360-api/whats360-drupal-plugin
- Documentation: https://github.com/whats360-api/whats360-drupal-plugin/tree/main/docs
- Whats360: https://whats360.live

---

## Note before publishing

The live pricing page at https://whats360.live (screenshot: `docs/marketing/pricing.png`) shows the paid plans as **7 USD / 350 EGP per month**, and does not mention a 48-hour trial. The product owner states the subscription starts at **6 USD** and the trial is **48 hours with all features**. This draft follows the live page: 350 EGP per month, the API plan at 7 USD, a free trial with all features and no card, and instant activation. **No 6 USD figure and no 48-hour window are used anywhere, by decision, until the live page says so.** If the owner wants 6 USD and 48 hours in public content, the pricing page has to change first, then this draft can follow it.

Tags for drupal.org: Drupal Commerce, WhatsApp, Integrations.
