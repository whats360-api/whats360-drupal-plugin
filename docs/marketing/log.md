# Marketing log

Every account attempt, every join, every post, with the result and the link. Newest at the top.

## 14 December 2026

| Platform | Account | Result | Detail |
|---|---|---|---|
| Discord | `whats360live` (display name Whats360) | **blocked** | Registration form filled with info@whats360.live and a generated vault password; `whats360` was taken, `whats360live` available; date of birth set; on "Create Account" an hCaptcha "Wait! Are you human?" panel appeared and stayed on a spinner for over a minute across two attempts. Not created. |
| WordPress.org (login for Slack) | `whats360` | **blocked** | Login answered: "ERROR: Your account has been disabled. Please contact forum-password-resets@wordpress.org for more details." |
| WordPress.org (login for Slack) | `whats360live` | **blocked** | Same login page, still showing the disabled-account error for the session; the vault could not fill the field on this page, so the attempt did not go further. |
| Drupal Slack | — | **blocked** | `drupal.slack.com/signup` only accepts a fixed list of domains (association.drupal.org and similar). info@whats360.live is refused; the page says to contact the workspace administrator for an invitation. `new.drupal.org/join-slack` has no working invite form. |
| drupal.org | `whats360` | **live** | Project page and the 1.0.0 release exist and open: https://www.drupal.org/project/whats360_order_alerts and https://www.drupal.org/project/whats360_order_alerts/releases/1.0.0 (tar.gz and zip download links present). The profile still shows "not yet confirmed"; project creation and the release both work anyway. Earlier note: Account exists, email verified, Terms of Service accepted, still "not yet confirmed". Support request sent through https://new.drupal.org/contact/drupal_org_support. Project creation (`/project/add`) and forum topics (`/node/add/forum`) both answer 403 until a Community-role member confirms. |
| Reddit | — | **not attempted** | Excluded by the user. |
| Facebook | — | **not attempted** | Excluded by the user. |
| dev.to | `whats360api` (Whats360) | **created, published** | Sign-up with `whats360` and info@whats360.live answered "already taken", so the account was created through GitHub OAuth on the whats360-api account. Profile name Whats360, handle `whats360api`. First post published the same session: https://dev.to/whats360api/whatsapp-order-alerts-for-drupal-commerce-queue-worker-atomic-claim-no-double-sends-4h4n |
| Hashnode | `Whats360` | **created, published** | GitHub OAuth sign-up. Blog "Whats360 Engineering Notes" at https://whats360.hashnode.dev. Post published: https://whats360.hashnode.dev/whatsapp-order-alerts-the-three-failures-that-matter-once-you-send-order-events-to-customers |
| Drupal Answers (StackExchange) | — | **blocked** | Sign-up form reached (Cloudflare cleared itself), then the site answered "Too many requests": the shared IP 86.226.232.8 is temporarily rate limited. Nothing created. |
| Joomla forums | — | not attempted | Not reached in this run; registration needs a working info@ mailbox and the run was already spent on the two that opened. |
| Joomla Mattermost | — | not attempted | Not reached in this run; the Joomla Mattermost is invite-based through the Joomla community. |
| info@whats360.live mailbox | — | **blocked** | No webmail is reachable for the domain (mail.whats360.live, webmail.whats360.live and :2096 all fail TLS through the proxy) and nothing forwards to the connected Gmail accounts, so any platform that confirms by email cannot be completed without the user. |

## Already published

| Channel | What | Link |
|---|---|---|
| Packagist | Package `whats360/whats360-order-alerts` 1.0.0, installed with `composer require` in a real Drupal project | https://packagist.org/packages/whats360/whats360-order-alerts |
| GitHub | Repository with full README, 9 screenshots, guides, STATUS, TEST-REPORT, SECURITY, 1.0.0 archive and tag | https://github.com/whats360-api/whats360-drupal-plugin |
| GitHub | Public plugin index | https://github.com/whats360-api/whats360-plugins-info |
| dev.to | Article: "WhatsApp order alerts for Drupal Commerce: queue worker, atomic claim, no double sends" (tags drupal, whatsapp, php) | https://dev.to/whats360api/whatsapp-order-alerts-for-drupal-commerce-queue-worker-atomic-claim-no-double-sends-4h4n |
| Hashnode | Article: "WhatsApp order alerts: the three failures that matter once you send order events to customers" on Whats360 Engineering Notes | https://whats360.hashnode.dev/whatsapp-order-alerts-the-three-failures-that-matter-once-you-send-order-events-to-customers |
| GitHub | Full Arabic PDF guide, 14 pages, all nine screenshots | https://github.com/whats360-api/whats360-drupal-plugin/blob/main/docs/ar/whats360-order-alerts-ar.pdf |
| drupal.org | Project page, Whats360 Order Alerts | https://www.drupal.org/project/whats360_order_alerts |
| drupal.org | Release 1.0.0 (tar.gz + zip) | https://www.drupal.org/project/whats360_order_alerts/releases/1.0.0 |
| Hashnode | Planet-style article: "Whats360 Order Alerts: WhatsApp order messages for Drupal Commerce" | https://whats360.hashnode.dev/whats360-order-alerts-whatsapp-order-messages-for-drupal-commerce |
| drupal.org | Content issue asking to add the blog feed to Planet Drupal | https://www.drupal.org/project/content/issues/3646552 |

## Prepared, not published

| Item | File | Status |
|---|---|---|
| Planet Drupal article | `docs/marketing/planet-drupal-post.md` | written, waiting for the drupal.org project page so the link is real |
| Pricing reference screenshot | `docs/marketing/pricing.png` | captured from https://whats360.live |
| Announcement texts per community | `docs/marketing/announcements/` | to be written once an account exists to post from |
| dev.to article text | `/downloads/marketing/devto.md` (published copy) | live |
| Hashnode article text | `/downloads/marketing/hashnode.md` (published copy) | live |
