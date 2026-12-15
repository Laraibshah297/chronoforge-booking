# Testing, Verification & Debugging Guide (TESTING_AND_DEBUGGING.md) — ChronoForge Booking

ChronoForge ships with an automated end-to-end test suite (`tests/e2e`, Playwright) covering the booking engine, Stripe and PayPal payments, the portals and the admin dashboard. This page explains how to run it, what it covers, and how to debug problems.

---

## 1. Quick checks

```bash
# PHP syntax
find . -name '*.php' -not -path './tests/e2e/node_modules/*' -print0 | xargs -0 -n1 php -l

# JavaScript syntax
for f in assets/js/*.js; do node --check "$f"; done
```

---

## 2. The end-to-end suite

### 2.1 What it covers

| Suite | Files | What it proves |
| :--- | :--- | :--- |
| Payments (API) | `api/payments.spec.js` | Stripe full payment and PayPal deposit end to end; forged return links, swapped sessions and changed amounts are rejected; cancel then retry with the other gateway; gateway outage releases the slot; no open redirects; Stripe webhook signature, stale-event and replay checks; PayPal webhook verification; hold expiry, late payment and late webhook; partial and full refunds through both gateways; refunds need admin. |
| Booking engine (API) | `api/bookings.spec.js` | Admin/staff endpoints need auth; secrets never reach the browser; validation; prices worked out on the server (extras, guests, coupons, 100% coupons); two people booking the same last slot at once → exactly one succeeds; recurring series; customer portal lookup, reschedule, cancel, notice window; staff see only their own appointments; event seats are atomic and sell out correctly; event tickets paid with Stripe; waitlist. |
| Browser | `ui/*.spec.js` | A real Chromium browser drives the booking wizard (Stripe, PayPal cancel → card, pay at venue, cancel hold, validation), the events page, the customer portal (lookup, reschedule, cancel, email link), the staff portal (private link, no link, forged link) and every admin tab, including settings, Test Connection, refunds and walk-in validation. Every browser test also fails on any JavaScript error. |
| Launch features (API) | `api/launch.spec.js` | Demo data is opt-in; Booking Manager role can run bookings but not settings; bank transfer (offered only when set up, confirms with instructions, HTML email with `.ics`, mark paid); booking window and minimum notice; company holidays and staff time off; per-day schedules and service assignment; rate limits (admins exempt); editing and switching off email templates. |
| Admin setup and widgets (browser) | `ui/admin.spec.js`, `ui/widgets.spec.js` | Staff schedule editor, time off and company holidays; bank transfer and email template panels; Book Now popup locked to its service and carrying its colour; Team cards booking with that person; catalog columns and search toggle. `widgets.spec.js` creates and deletes its own page. |
| Static demo | `demo/demo.spec.js` | The Vercel demo page (`index.html` + `cf-demo-mock.js`) still works: booking, portal lookup and all admin tabs. Needs no WordPress. |

### 2.2 About the payment gateways in tests
The tests never contact the real Stripe or PayPal. `tests/e2e/fake-gateways.mjs` is a small local server that copies the parts of the Stripe and PayPal REST APIs the plugin uses: Checkout Sessions, refunds, OAuth, Orders v2, capture, refunds and webhook verification. It also serves stand-in hosted checkout pages with **Pay** / **Cancel** buttons. The test-only must-use plugin `tests/e2e/mu-plugin/cf-fake-gateways.php` points the plugin at that server through the `chronoforge_stripe_api_base` and `chronoforge_paypal_api_base` filters, and logs outgoing emails instead of sending them.

Because the fake follows the documented API formats but is not Stripe or PayPal, do one manual test booking with real Stripe test keys and a PayPal sandbox account before going live (see [SETUP.md](../SETUP.md#4-connecting-stripe-and-paypal)).

> **Never install `cf-fake-gateways.php` on a real site.** It reroutes all payments to `127.0.0.1`.

### 2.3 Running it

Requirements: Node 18+, PHP 8, MySQL/MariaDB, WP-CLI, and a **throwaway** WordPress site. The tests create bookings, change settings and empty some test events.

1. Install WordPress at `http://localhost:8080` (or set `CF_BASE_URL`), activate ChronoForge, and create pages with these shortcodes, in this order, so they get IDs 5–9, or edit `PAGES` in `ui/ui-helpers.js`:
   `[chronoforge_booking]`, `[chronoforge_events]`, `[chronoforge_customer_portal]`, `[chronoforge_staff_portal]`, `[chronoforge_catalog]`.
2. Copy `tests/e2e/mu-plugin/cf-fake-gateways.php` into `wp-content/mu-plugins/`.
3. Add `define( 'WP_ENVIRONMENT_TYPE', 'local' );` to `wp-config.php` (lets application passwords work over plain HTTP), then create an application password for an administrator:
   ```bash
   wp user application-password create admin e2e --porcelain
   ```
4. Install and run:
   ```bash
   cd tests/e2e
   npm ci
   export CF_ADMIN_APP_PASSWORD='xxxx xxxx xxxx xxxx xxxx xxxx'   # from step 3
   export CF_ADMIN_PASSWORD='your-admin-login-password'          # used by the admin browser tests (default: admin)
   npx playwright test            # everything
   npm run test:api               # API only
   npm run test:ui                # browser only
   npm run test:demo              # static demo only (no WordPress needed)
   ```
   Playwright starts the fake gateway server (port 4242) and the demo file server (port 4243) itself. `global-setup.js` sets the gateway keys, portal URLs and holds before the run.

Optional environment variables: `CF_BASE_URL`, `CF_ADMIN_USER` (default `admin`), `CF_WP_CLI` (path to `wp`), `CF_FAKE_GATEWAY_ORIGIN`.

### 2.4 Last result
83 tests (59 API, 21 browser, 3 demo) passed on WordPress 6.6, PHP 8 and MariaDB, using the plain `?page_id=` / `?rest_route=` permalink setting.

The Elementor widgets were checked against a stand-in for Elementor's PHP classes (all seven register their controls and render), not against Elementor itself. Before release, drag each widget onto a page in a real Elementor install and try the Style tab.

`global-setup.js` loads the demo data through `POST /admin/demo` (a 409 answer means it is already there) and sets `rate_limit_per_hour` to 0 so the suite is not throttled.

---

## 3. Manual checklist before going live

1. **Stripe test mode:** book with card `4242 4242 4242 4242` → booking shows *Confirmed*, ledger shows the payment, customer gets the email. In Stripe → Webhooks, the endpoint shows `200` responses.
2. **Stripe decline:** card `4000 0000 0000 0002` → Stripe shows the decline. Go back → booking stays on hold with *Pay with Card / PayPal* buttons.
3. **PayPal sandbox:** pay with a sandbox personal account → *Confirmed*. Cancel on PayPal → booking stays on hold.
4. **Refund** from **Coupons & Payments** → the refund appears in Stripe/PayPal.
5. **Hold expiry:** start a card payment and close the tab. After the hold time (default 30 min) the slot is bookable again.
6. **Customer portal:** open the *Manage booking* link from the confirmation email → reschedule and cancel work within the notice window.
7. **Staff portal:** open a staff member's private link (**Employees → Copy private link**) → only their appointments show.

---

## 4. Troubleshooting

- **Enable the debug log** in `wp-config.php`:
  ```php
  define( 'WP_DEBUG', true );
  define( 'WP_DEBUG_LOG', true );
  define( 'WP_DEBUG_DISPLAY', false );
  ```
- **"Test Connection" fails:** check that the key matches the mode (`sk_test_` keys with Stripe test mode; PayPal *Sandbox* credentials with the Sandbox environment). The server must be able to reach `api.stripe.com` / `api-m.paypal.com` over HTTPS.
- **Payments confirm but webhooks show errors:** the Stripe signing secret or PayPal Webhook ID in Settings does not match the endpoint. Each Stripe endpoint has its own `whsec_…`.
- **Booking stays "pending" after paying:** the customer closed the browser before returning *and* webhooks are not set up. Set up webhooks (SETUP.md §4); the payment is then picked up automatically.
- **"Payment needs review" email:** a payment arrived after the hold expired and someone else had already taken the slot. Refund it from the ledger or contact the customer.
- **REST API 404 errors:** go to **Settings → Permalinks** and click **Save Changes**.
- **Elementor widget not showing:** make sure Elementor (Free) is active.
