# Authentication, Authorization & Security Model (AUTH.md) — ChronoForge Booking

ChronoForge Booking enforces a layered security architecture that protects customer PII, payment webhooks, and administrative operations while keeping the customer booking experience frictionless (zero forced account creation).

---

## 1. Role-Based Access Control (RBAC) Matrix

| Actor | Authentication Mechanism | Permitted Operations |
| :--- | :--- | :--- |
| **Anonymous Visitor** | Public REST + Rate/Input Sanitization | View catalog, calculate available slots, validate coupons, create bookings, join waitlist. |
| **Returning Customer** | Cryptographic `manage_token` (128-bit CSPRNG) or `booking_code` + `email` match (or logged-in `wp_user_id`) | View own bookings in Customer Portal, reschedule own appointment, cancel own appointment, download `.ics`. |
| **Employee / Staff** | Cryptographic `portal_token` or Logged-in WP User linked to `wp_cf_employees.wp_user_id` | View own assigned schedule in Staff Portal, view customer intake notes for assigned bookings, mark appointment `completed` or `no_show`. |
| **Store Manager / Admin** | WordPress Cookie Auth + `X-WP-Nonce` (`wp_rest`) + `manage_options` capability | Full access to WP-Admin Command Center SPA, all CRUD endpoints, financial ledger, and gateway API settings. |
| **Stripe / PayPal Webhook** | Cryptographic HMAC-SHA256 Signature Header (`Stripe-Signature` / PayPal Transmission Signature) | Update payment transaction status (`paid` / `deposit_paid` / `refunded`). |

---

## 2. Passwordless Magic-Token Architecture for Portals

One of the biggest conversion killers in legacy WordPress booking plugins is forcing a customer to register a WordPress user account (`wp-login.php`) before booking or rescheduling.

ChronoForge uses **Cryptographic Magic Tokens**:
1. When an appointment is created, ChronoForge generates a 32-character hexadecimal token using PHP's cryptographically secure pseudo-random generator:
   ```php
   $manage_token = bin2hex( random_bytes( 16 ) );
   ```
2. This token is stored on `wp_cf_appointments.manage_token` and included in confirmation emails and the receipt screen.
3. In the **Customer Portal (`[chronoforge_customer_portal]`)**, customers can authenticate either by:
   - Clicking their direct magic link (`?cf_token=<manage_token>`), OR
   - Entering their **Booking Code** (e.g., `CF-849201`) + **Email Address** (compared using constant-time `hash_equals`).

---

## 3. SQL Injection, XSS & CSRF Hardening

- **Prepared SQL Statements:** Every database query in `CF_DB`, `CF_Availability`, `CF_Payments`, and `CF_REST` uses `$wpdb->prepare()` or typed `$wpdb->insert()` / `$wpdb->update()` format arrays (`%d`, `%s`, `%f`).
- **Input Sanitization:** All incoming REST parameters are sanitized using `sanitize_text_field()`, `sanitize_email()`, `sanitize_textarea_field()`, `absint()`, and `floatval()`.
- **CSRF Protection:** All `/admin/*` endpoints verify `X-WP-Nonce` via WordPress's native REST cookie authentication handler alongside `current_user_can( 'manage_options' )`.
- **Stripe Webhook Replay Protection:** `CF_Payments::verify_stripe_webhook()` validates both the `t=` timestamp tolerance (preventing replay attacks older than 5 minutes) and the `v1=` HMAC-SHA256 signature computed over `"{$timestamp}.{$raw_payload}"`.
