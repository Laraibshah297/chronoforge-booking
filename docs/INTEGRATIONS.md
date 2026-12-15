# Payment Gateways & Third-Party Integrations (INTEGRATIONS.md) — ChronoForge Booking

ChronoForge Booking connects to **Stripe**, **PayPal**, **Elementor**, **Google/Outlook/Apple Calendars**, **WhatsApp**, and **Automation Webhooks (n8n / Zapier / Make)** using **100% free, native HTTP & web standards** with zero paid middleman plugins.

---

## 0. Payment methods

Stripe, PayPal, bank transfer and pay at venue are gateway classes in `includes/gateways/`, registered through `CF_Gateways`. Other gateways can be added with the `chronoforge_payment_gateways` filter: see [EXTENDING.md](./EXTENDING.md). Offline methods (bank transfer, pay at venue) confirm the booking straight away and leave the payment pending until staff click **Mark paid**.

## 1. How online payment works (Stripe and PayPal)

Both gateways follow the same flow, the same way Amelia does it: the customer is sent to the gateway's own hosted payment page, so card details never touch your WordPress site.

1. The customer picks a time and **Card (Stripe)** or **PayPal** in the booking wizard (or ticket form).
2. ChronoForge saves the booking as **`pending`** and holds the slot (or event seats) for **`payment_hold_minutes`** (default 30, set in Settings). Nobody else can take that slot while it is held.
3. The customer is redirected to Stripe Checkout or PayPal.
4. When they come back, ChronoForge **asks Stripe/PayPal directly** whether the payment succeeded. It checks the amount, the currency and the booking reference. It never trusts the URL alone, so a forged "success" link confirms nothing.
5. On success the booking becomes **`confirmed`**, the payment is recorded in the ledger, and the confirmation email goes out.
6. If the customer cancels at the gateway, the booking stays on hold. The receipt screen offers **Pay with Card**, **Pay with PayPal** and **Cancel Booking**. If nobody pays before the hold runs out, a 5-minute WP-Cron job (`chronoforge_hold_cron`) frees the slot.
7. **Webhooks** confirm the payment even if the customer closes the browser before returning. They also record refunds made in the Stripe or PayPal dashboard.

Every confirmation path (return, webhook, retry) is **idempotent**: a payment is applied exactly once, however many times Stripe/PayPal notify us. If a payment arrives after the hold expired, the booking is put back if the slot is still free. Otherwise the payment is flagged for review in the ledger and the admin is emailed, so you can refund it.

Prices are always worked out on the server (service price, extras, guests, coupons, deposit). A customer cannot change the amount in the browser.

### Deposits
Services can take a percentage or fixed deposit. With **Pay Deposit Now**, only the deposit is charged online. The booking shows `deposit_paid` and the rest as **Balance due**. Use **Mark Balance Paid** in Appointments when the customer pays at the venue.

### Refunds
**ChronoForge → Coupons & Payments → Refund** refunds all or part of a Stripe or PayPal payment through the gateway's API. The ledger then shows `partially_refunded` or `refunded`. On-site payments are refunded by hand.

---

## 2. Stripe (`includes/class-cf-payments.php`)

- API: Stripe **Checkout Sessions** (`POST /v1/checkout/sessions`) called with `wp_remote_request()`. There is no SDK and no extra plugin. Every create request sends an `Idempotency-Key`.
- Keys: a secret key (`sk_test_…` / `sk_live_…`, or a restricted `rk_…` key). Test or live mode follows the key.
- Webhook endpoint: `https://YOUR-SITE/wp-json/chronoforge/v1/webhooks/stripe`
  - Events to select: `checkout.session.completed`, `checkout.session.async_payment_succeeded`, `checkout.session.async_payment_failed`, `checkout.session.expired`, `charge.refunded`
  - The `Stripe-Signature` header is checked with HMAC-SHA256 against your `whsec_…` signing secret. Events older than 5 minutes are rejected (replay protection).
- Settings → **Test Stripe Connection** calls `GET /v1/balance` to check the key.
- Developer filter `chronoforge_stripe_session_args` lets you change the Checkout Session, e.g. to add `payment_method_types`.

## 3. PayPal (`includes/class-cf-payments.php`)

- API: **Orders v2**. ChronoForge gets an OAuth token (cached), creates the order (`intent: CAPTURE`, `PayPal-Request-Id` for idempotency), then captures it when the customer returns.
- Credentials: REST app **Client ID** and **Secret**, in Sandbox or Live mode.
- Webhook endpoint: `https://YOUR-SITE/wp-json/chronoforge/v1/webhooks/paypal`
  - Events to select: `CHECKOUT.ORDER.APPROVED`, `PAYMENT.CAPTURE.COMPLETED`, `PAYMENT.CAPTURE.DENIED`, `PAYMENT.CAPTURE.REFUNDED`
  - Copy the webhook's **Webhook ID** into Settings. Every event is verified with PayPal's `verify-webhook-signature` API before ChronoForge acts on it.
- Settings → **Test PayPal Connection** requests an OAuth token to check the credentials.
- Developer filter `chronoforge_paypal_order_args` lets you change the order payload.

### What was tested, and how
The automated suite in `tests/e2e` (see [TESTING_AND_DEBUGGING.md](./TESTING_AND_DEBUGGING.md)) runs every flow above end to end: redirect, return, webhooks, tampering, expiry, retry and refunds. It runs against a **local stand-in for the Stripe and PayPal APIs** that follows their documented request/response formats. It has **not** been run against the real Stripe test mode or PayPal sandbox. Before going live, place one test booking with your own Stripe test keys and PayPal sandbox account (the steps are in [SETUP.md](../SETUP.md#4-connecting-stripe-and-paypal)).

---

## 4. Native Elementor Page Builder Integration (`includes/class-cf-elementor.php`)

- **Compatibility:** free Elementor and Elementor Pro. Widgets declare their script and style, mount live in the editor, and work inside Elementor popups.
- **Seven widgets** (category *ChronoForge Booking*), all extending `CF_Elementor_Widget_Base` in `includes/widgets/`:
  Booking Form (`chronoforge_booking_wizard`), Service Catalog (`chronoforge_service_catalog`), Events & Classes (`chronoforge_events_calendar`), Book Now Button (`chronoforge_book_button`), Team Members (`chronoforge_team`), Customer Panel (`chronoforge_customer_portal`), Employee Panel (`chronoforge_staff_portal`). Widget names of the first three are unchanged, so pages built with earlier versions keep working.
- **Content controls:** services, categories, staff, locations are dropdowns read from the database.
- **Style controls:** colours, body and heading typography, corner radius, padding, card border and shadow, button typography/colours/hover/padding/radius, responsive columns. They write CSS custom properties (`--cf-accent-brand`, `--cf-radius`, …) on the widget, so one control restyles every part of it.
- Each widget is a thin wrapper around a shortcode, so the same output is available without Elementor (see [SETUP.md §5](../SETUP.md)).

---

## 5. Calendar Sync (Google Calendar, Outlook, Apple iCal `.ics`)

Every booking confirmation generates:
1. **Google Calendar Deep Link:** `https://calendar.google.com/calendar/render?action=TEMPLATE&text=...&dates=YYYYMMDDTHHMMSSZ/...`
2. **Microsoft Outlook Web Deep Link:** `https://outlook.live.com/calendar/0/deeplink/compose?...`
3. **RFC 5545 `.ics` Calendar File:** Generated dynamically via `CF_Notifications::generate_ics()` and downloadable in 1 click on the receipt screen and Customer Portal.

---

## 6. WhatsApp Click-to-Chat & Outgoing Webhooks (n8n / Zapier / Make)

- **WhatsApp Instant Confirmation & Reminders:** Generates pre-formatted `https://wa.me/{phone}?text=...` links both for customers on the receipt screen and for admins in the Appointments table to message clients in 1 click at \$0 cost.
- **Outgoing Webhook URL:** In **ChronoForge → Settings**, admins can configure a free webhook URL (e.g., an n8n or Make webhook). ChronoForge dispatches JSON payloads on `booking.created`, `booking.rescheduled`, `booking.cancelled`, and `payment.completed`.
