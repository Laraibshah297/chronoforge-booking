# Payment Gateways & Third-Party Integrations (INTEGRATIONS.md) — ChronoForge Booking

ChronoForge Booking connects to **Stripe**, **PayPal**, **Elementor**, **Google/Outlook/Apple Calendars**, **WhatsApp**, and **Automation Webhooks (n8n / Zapier / Make)** using **100% free, native HTTP & web standards** with zero paid middleman plugins.

---

## 1. Stripe Direct REST API Integration (`includes/class-cf-payments.php`)

### How It Works
- **No Paid Add-on / No Composer SDK Bloat:** ChronoForge calls `https://api.stripe.com/v1/checkout/sessions` directly using WordPress's built-in `wp_remote_post()` with Bearer authentication (`sk_test_...` or `sk_live_...`).
- **Supports Full Payment & Partial Deposits:**
  - If a customer books a \$200 service with a 30% deposit option and selects **Pay Deposit Now**, ChronoForge creates a Stripe Checkout Session for **\$60.00 (`unit_amount: 6000`)** and records `deposit_amount = 60.00` and `total_amount = 200.00`.
- **HMAC-SHA256 Webhook Reconciliation:**
  - Endpoint: `/wp-json/chronoforge/v1/webhooks/stripe`
  - Verifies the `Stripe-Signature` header using the configured Webhook Signing Secret (`whsec_...`).
  - Automatically updates `wp_cf_appointments.payment_status` to `paid` (or `deposit_paid`) and logs the transaction ID in `wp_cf_payments`.
- **Zero-Key Sandbox Fallback:** If Stripe keys are not yet configured during local evaluation, ChronoForge offers an instant **Sandbox Test Checkout** flow so you can test the entire end-to-end payment confirmation loop on `localhost`.

---

## 2. PayPal Orders v2 Direct REST API Integration (`includes/class-cf-payments.php`)

### How It Works
1. **OAuth 2.0 Token Exchange:** Calls `https://api-m.sandbox.paypal.com/v1/oauth2/token` (or `api-m.paypal.com` in Live mode) using HTTP Basic Auth (`client_id:client_secret`) to obtain a short-lived Bearer access token.
2. **Order Creation (`/v2/checkout/orders`):** Creates an order with intent `CAPTURE`, pass-through `custom_id` (`appointment_id`), and return/cancel URLs.
3. **Order Capture (`/v2/checkout/orders/{id}/capture`):** Upon customer approval, captures funds immediately and records the PayPal capture ID in `wp_cf_payments`.

---

## 3. Native Elementor Page Builder Integration (`includes/class-cf-elementor.php`)

- **Compatiblity:** Works with **Elementor Free** (and Elementor Pro).
- **3 Native Widgets Registered:**
  1. `ChronoForge Booking Wizard` (`chronoforge_booking_wizard`)
  2. `ChronoForge Service Catalog` (`chronoforge_service_catalog`)
  3. `ChronoForge Events Calendar` (`chronoforge_events_calendar`)
- **Live Canvas Styling:** Exposes Elementor color pickers, border-radius sliders, layout toggles, and pre-selected category/service/staff dropdowns that update the live Elementor preview immediately.

---

## 4. Calendar Sync (Google Calendar, Outlook, Apple iCal `.ics`)

Every booking confirmation generates:
1. **Google Calendar Deep Link:** `https://calendar.google.com/calendar/render?action=TEMPLATE&text=...&dates=YYYYMMDDTHHMMSSZ/...`
2. **Microsoft Outlook Web Deep Link:** `https://outlook.live.com/calendar/0/deeplink/compose?...`
3. **RFC 5545 `.ics` Calendar File:** Generated dynamically via `CF_Notifications::generate_ics()` and downloadable in 1 click on the receipt screen and Customer Portal.

---

## 5. WhatsApp Click-to-Chat & Outgoing Webhooks (n8n / Zapier / Make)

- **WhatsApp Instant Confirmation & Reminders:** Generates pre-formatted `https://wa.me/{phone}?text=...` links both for customers on the receipt screen and for admins in the Appointments table to message clients in 1 click at \$0 cost.
- **Outgoing Webhook URL:** In **ChronoForge → Settings**, admins can configure a free webhook URL (e.g., an n8n or Make webhook). ChronoForge dispatches JSON payloads on `booking.created`, `booking.rescheduled`, `booking.cancelled`, and `payment.completed`.
