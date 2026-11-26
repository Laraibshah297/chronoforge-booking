# Testing, Verification & Debugging Guide (TESTING_AND_DEBUGGING.md) — ChronoForge Booking

This guide provides step-by-step verification procedures and debugging commands to test every layer of **ChronoForge Booking** at $0 cost.

---

## 1. Automated PHP Syntax & Lint Verification

Run PHP's built-in syntax linter across every plugin file to ensure zero parse or syntax errors:

```powershell
Get-ChildItem -Path "C:\Users\Haroon Traders\.gemini\antigravity\scratch\chronoforge-booking" -Recurse -Filter *.php | ForEach-Object {
    php -l $_.FullName
}
```

---

## 2. End-to-End Functional Verification Checklist

### 2.1 Database & Seed Verification
- **Action:** Activate the plugin in WordPress Admin (`Plugins → ChronoForge Booking → Activate`).
- **Expected Result:**
  - All 13 `wp_cf_*` tables are created with zero SQL errors.
  - Opening **ChronoForge → Dashboard** displays seeded services (*Executive Strategy Session*, *Deep Systems Architecture Audit*, *Full-Body Sports Recovery*, *IV Hydration Therapy*), 3 staff members, 2 upcoming events, and sample coupon `WELCOME20`.

### 2.2 Slot Engine & Conflict Detection Test
1. Open a page containing `[chronoforge_booking]` or the **ChronoForge Booking Wizard** Elementor widget.
2. Select **Executive Strategy Session** (60 mins + 15 min buffer after) and **Dr. Sarah Jenkins**.
3. Pick an available future weekday (Monday–Saturday) and select **10:00 AM**.
4. Add a service extra (e.g., *Priority Action Roadmap PDF (+15 mins, +\$35)*).
5. Apply coupon code **`WELCOME20`** and verify the summary sidebar deducts 20% in real time.
6. Toggle **Pay 30% Deposit Now** and complete booking using **Sandbox Stripe / On-Site**.
7. Refresh the booking wizard and check the same date for **Dr. Sarah Jenkins**: verify **10:00 AM** and **10:30 AM** (covered by duration + extra + buffer) are now blocked from double-booking!

### 2.3 Smart Waitlist & Self-Service Portal Test
1. Copy the **Booking Reference Code** (e.g., `CF-xxxxxx`) from the confirmation screen.
2. Open a page with `[chronoforge_customer_portal]`.
3. Enter your Booking Code and Email Address (or click the magic link button on the confirmation screen).
4. Click **Reschedule** to move the appointment to another time slot, or click **Cancel Booking** and verify that any waitlisted customer for that date/service is automatically marked `notified`.

### 2.4 Stripe & PayPal Webhook Simulation via `curl`

Test the Stripe webhook endpoint locally:
```bash
curl -X POST http://localhost/wp-json/chronoforge/v1/payments/simulate-complete \
  -H "Content-Type: application/json" \
  -d '{"booking_code":"CF-100001","gateway":"stripe"}'
```

---

## 3. Common Troubleshooting & Debug Logs

- **Enable WordPress Debug Log:** Add the following to `wp-config.php`:
  ```php
  define( 'WP_DEBUG', true );
  define( 'WP_DEBUG_LOG', true );
  define( 'WP_DEBUG_DISPLAY', false );
  ```
- **REST API 404 Errors:** Go to **WP Admin → Settings → Permalinks** and click **Save Changes** (select **Post name**) to flush WordPress rewrite rules.
- **Elementor Widget Not Showing:** Ensure Elementor (Free) is active; ChronoForge hooks into `elementor/widgets/register` automatically whenever Elementor is loaded.
