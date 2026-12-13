# Whats360 Order Alerts — test report

Date: 14 December 2026 · Module: whats360_order_alerts 1.0.0-dev · Drupal 11.5.0 · Commerce 3.4.0 · PHP 8.4.23 · SQLite

Two layers: the automated suite (CI green), and a manual pass over the real pages of a running site.

## Automated

| Check | Result | Evidence |
|---|---|---|
| PHPUnit Unit + Kernel | 81 tests · 376 assertions · all pass | CI run https://github.com/whats360-api/whats360-drupal-plugin/actions/runs/49172254403 |
| PHPUnit Functional | 5 tests · 36 assertions · all pass | same CI run |
| PHP_CodeSniffer (Drupal + DrupalPractice) | 0 errors | same CI run |
| PHPStan level 5 | 0 errors | same CI run |
| CI matrix | PHP 8.3 and PHP 8.4, Drupal ^11.5 | same CI run |

## Manual pass on a running site

Site: local Drupal 11.5 + Commerce 3.4 + this module, driven over HTTP with a logged-in administrator.

| Step | Result | Evidence |
|---|---|---|
| Settings tab loads | pass | HTTP 200 |
| Settings save, reload, value persisted | pass | POST 303, then `instance_id=whats360user` and `retention_days=30` read back from the form |
| Events and templates tab loads | pass | HTTP 200 |
| Test send tab loads | pass | HTTP 200 |
| AI writer tab loads, model shows `gemini-2.5-flash` | pass | HTTP 200 + screenshot `docs/images/ai.png` |
| Devices tab loads | pass | HTTP 200 |
| Campaigns tab loads | pass | HTTP 200 |
| Manual send tab loads | pass | HTTP 200 |
| Message log page loads | pass | HTTP 200 |
| Reports page loads | pass | HTTP 200 + screenshot `docs/images/reports.png` |
| Manual send with sandbox on | pass, blocked as designed | "Sandbox mode is on, so nothing was sent." |
| Test send with sandbox on | pass, blocked as designed | same warning |
| Webhook without the secret | pass, refused | HTTP 403 |
| Webhook with a wrong secret | pass, refused | HTTP 403 |
| Webhook with the right secret | pass, accepted | HTTP 200 `{"ok":true}` |
| Webhook with an unknown type | pass, ignored | HTTP 200 `{"ok":true,"ignored":true}` |
| Real text send through the service | pass (earlier run) | HTTP 200, provider message id `3EB0543026D96A345BE788`, visible in the dashboard conversation |
| Live Gemini draft | pass (earlier run) | model `gemini-2.5-flash`, 205-character draft |

## Not yet covered by a manual pass

These need the real API token in the same run, so they are still open:

- Media send through the live service: image, video, audio, document.
- Devices tab against the live account: read status, QR code.
- Campaign lifecycle against the live account: create, add recipients, start, pause, resume, status, delete.

## Bugs found and fixed during the pass

| Bug | Fix |
|---|---|
| `LogRepository::countByDay()` used SQLite-only `strftime` | the day is computed in PHP, so it works on MySQL and PostgreSQL |
| Settings form saved without telling the user | a status message is now shown on save |
| `CommerceEventTest` read an undeclared `$user` property | replaced with a created user |
| Default AI model pointed at `gemini-2.0-flash` | now `gemini-2.5-flash`, the model the live test used |
| CI failed on PHPStan: `commerce_shipping` missing | added to the workflow; constraint corrected to `^3.0` |
