# Whats360 Order Alerts — security notes

Scope: the module as shipped in 1.0.0. Each statement below was checked in the code and, where possible, exercised on a running site.

## Data leaving the site

| Exit point | What is sent, exactly | Who sees it |
|---|---|---|
| Whats360 API `/send-*` | The rendered message text, the recipient JID, the device ID, and the media URL for media messages. The token travels as the documented `token` query parameter. | Whats360 (your own account) and the recipient on WhatsApp |
| Whats360 API `/instances*`, `/campaigns*` | The device ID and the campaign fields you fill in (name, message text, recipients you add). | Whats360 |
| Gemini (`generativelanguage.googleapis.com`) | The event key, the language, the tone, the maximum length and the list of placeholder names. No order, no customer, no address, no phone number. | Google, with your own API key |
| Incoming webhook | Nothing is sent out. The request body is read, the type is checked, and the payload is handed to a Drupal event. Nothing is stored. | — |
| Message log (your database) | Event key, order ID, recipient, rendered text, status, error text, timestamps. | Anyone who may *View Whats360 Order Alerts log* |
| Reports page | Counts per status and per day. No message text. | Same permission |

## Secrets

- The token is read from configuration or from a Key entity, at call time, and is never written to the log, to watchdog, or to an exception message.
- `Redactor` strips the configured token, any `?token=`, `?api_key=`, `?key=` and `?access_token=` parameter from any string before it is logged, and `redactUrl()` drops query strings entirely.
- **Verified with a failing request:** a test send with a wrong token answered `HTTP 400 invalid token`. The watchdog row reads `Whats360 API did not confirm a message: HTTP @code, @error` with `{code: 400, error: "invalid token"}`. No token value appears.
- The Gemini key is never sent anywhere except Google, and never logged.
- Configuration is exported with the site, so a token stored in configuration ends up in exported YAML. The settings page says so, and the Key module is offered as the alternative.
- The webhook secret is compared with `hash_equals()`, so a wrong secret cannot be guessed by timing.

## Permissions and CSRF

Thirteen routes; every one carries a permission except the webhook:

| Route | Access |
|---|---|
| Settings, templates, AI settings, devices, campaigns | `administer whats360 order alerts` |
| Test send, manual send | `send whats360 order alerts test` |
| Log, reports | `view whats360 order alerts log` |
| AI draft (AJAX) | `use whats360 order alerts ai writer` **plus** `_csrf_token: TRUE` |
| Devices action, campaigns action | `administer whats360 order alerts` |
| `POST /whats360/webhook` | public on purpose; refuses without the shared secret |

Every form is a Drupal form, so it carries a form token; the only non-form endpoint is the webhook, which is authenticated by the secret header.

## Incoming webhook

- `POST` only. Other methods are not routed.
- The secret is read from `X-Webhook-Secret`, or `?secret=` for clients that cannot set a header, and compared with `hash_equals()`.
- A missing or wrong secret gets `403` and a warning in the log that names no secret.
- Unknown event types are acknowledged with `200 {"ok":true,"ignored":true}` and dispatched nowhere.
- The body is parsed with `json_decode()`; invalid JSON gets `400`.
- The payload is passed to `Whats360WebhookEvent` and not persisted, so a hostile body cannot grow the database.

## Media checks

`MediaUrlGuard` runs before any media request:

- `https` only; `http` is refused.
- The host must be public: `localhost`, `*.localhost`, and private or link-local addresses are refused.
- The extension must match the message type (image: jpg, jpeg, png, webp; video: mp4; audio: mp3, ogg, m4a; document: pdf, doc, docx, xls, xlsx, ppt, pptx, txt, csv).
- The size is checked with a `HEAD` request and capped at 16 MB.

## Output handling

- The log table is built with Drupal render arrays and `#plain_text` for stored values, so a message containing markup is shown as text.
- Every admin page is a render array or a form; nothing echoes raw request data.
- The webhook never renders anything back except a JSON status object.

## Automated checks run

- `grep -rnE "logger|watchdog" src/ | grep -iE "token|key|secret"` returns one hit: the webhook refusal warning, which contains no secret.
- PHP_CodeSniffer with Drupal and DrupalPractice: 0 errors. PHPStan level 5: 0 errors. Both run in CI on PHP 8.3 and 8.4.

## Open items

- A penetration test by a third party has not been done.
- The module trusts the Whats360 API over TLS; certificate pinning is not implemented.
