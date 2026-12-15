# Extending ChronoForge Booking (EXTENDING.md)

Hooks, filters and the payment gateway API. Put custom code in a small plugin or a must-use plugin, not in ChronoForge's own files, so updates don't overwrite it.

---

## 1. Adding a payment gateway

Every payment method is a class that extends `CF_Gateway` (`includes/gateways/class-cf-gateway.php`). Stripe, PayPal, bank transfer and pay at venue are built this way. Add yours with the `chronoforge_payment_gateways` filter:

```php
add_action( 'plugins_loaded', function () {
	if ( ! class_exists( 'CF_Gateway' ) ) {
		return;
	}

	class My_Cash_App_Gateway extends CF_Gateway {
		public function id() { return 'cashapp'; }              // a-z, 0-9, _ ; max 30 chars
		public function get_title() { return __( 'Cash App', 'my-plugin' ); }
		public function is_ready() { return true; }              // only ready gateways are offered
		public function is_online() { return false; }            // offline: booking confirms, payment stays pending
		public function get_icon() { return 'bank'; }            // card, paypal, venue, bank or an image URL
		public function payment_instructions( $reference, $amount ) {
			return sprintf( 'Send %s to $MyBusiness with note %s.', CF_Emails::money( $amount ), $reference );
		}
	}

	add_filter( 'chronoforge_payment_gateways', function ( $gateways ) {
		$gateways['cashapp'] = new My_Cash_App_Gateway();
		return $gateways;
	} );
} );
```

**Offline gateways** (`is_online()` false) work like bank transfer: the booking is confirmed straight away, the payment stays *pending*, and `payment_instructions()` is shown on the receipt and in the confirmation email. Staff mark it paid from the admin.

**Online gateways** (`is_online()` true) also implement:

| Method | What it does |
| :--- | :--- |
| `start_checkout( $payment, $return_url )` | Create the provider's hosted checkout. Return `array( 'mode' => 'redirect', 'gateway' => id, 'checkout_url' => …, 'order_id' => … )` or a `WP_Error`. The slot is held while the customer pays. |
| `confirm_return( $payment, $query )` | Called when the customer comes back. Check the payment **with the provider's API** (never trust the URL), then call `CF_Payments::complete_payment( $payment['id'], $transaction_id, $amount_paid )` and return `true`. Return `WP_Error` code `cf_payment_processing` if it isn't settled yet. |
| `refund( $payment, $amount )` | Optional (`supports_refunds()` true). Return the provider's refund id or a `WP_Error`. |
| `test_connection()` | Used by the **Test Connection** button: `array( 'ok' => bool, 'message' => string )`. |

If the provider sends webhooks, register your own REST route and call `CF_Payments::complete_payment()` from it after verifying the signature. `complete_payment()` is idempotent, so a webhook and a customer return arriving together are safe.

---

## 2. Actions

| Hook | Arguments | When |
| :--- | :--- | :--- |
| `chronoforge_payment_completed` | `$payment`, `$type` (`appointment` or `event`), `$booking_row` | An online payment was verified and the booking confirmed. |
| `chronoforge_payment_refunded` | `$payment`, `$amount` | A refund went through. |

## 3. Filters

| Filter | Arguments | Use it to |
| :--- | :--- | :--- |
| `chronoforge_payment_gateways` | `$gateways` (id ⇒ `CF_Gateway`) | Add, remove or replace payment methods. |
| `chronoforge_stripe_session_args` | `$body`, `$payment` | Change the Stripe Checkout Session request (e.g. `payment_method_types`, metadata). |
| `chronoforge_paypal_order_args` | `$payload`, `$payment` | Change the PayPal order request. |
| `chronoforge_stripe_api_base` / `chronoforge_paypal_api_base` | `$url` | Point the plugin at another API host (used by the test suite). |
| `chronoforge_email_definitions` | `$defs` | Add your own email types or change default subjects and bodies. |
| `chronoforge_email_html` | `$html`, `$content`, `$vars` | Replace the HTML email layout. |
| `chronoforge_rate_limit` | `$limit`, `$bucket` (`booking`, `event`, `coupon`, `waitlist`, `lookup`) | Change how many requests an IP may make per hour. `0` turns the limit off. |
| `chronoforge_client_ip` | `$ip` | Read the visitor IP from a trusted proxy header (Cloudflare, load balancer). |
| `chronoforge_admin_capability` | `$cap` | Change the capability needed to open the ChronoForge admin. |

## 4. Roles and capabilities

| Capability | Who has it | Allows |
| :--- | :--- | :--- |
| `chronoforge_manage` | Administrators, *Booking Manager* | Dashboard, calendar, bookings, services, staff, events, customers, coupons, payments, CSV exports. |
| `chronoforge_settings` | Administrators | Settings, payment keys, email templates, Test Connection. |

Give a staff member the **Booking Manager** role under **Users** to let them run bookings without access to the rest of WordPress. Uninstalling the plugin removes the role and both capabilities.

## 5. Front-end JavaScript

`window.ChronoForge.mount( element )` mounts any ChronoForge widget inside `element` that was added after page load (the Elementor editor and Elementor popups are handled automatically). `window.ChronoForge.openBooking( button )` opens the booking popup; the button's `data-cf-service`, `data-cf-employee`, `data-cf-category` and `data-cf-location` attributes preset the form.

## 6. Translations

The template is `languages/chronoforge-booking.pot`. Translate it with Poedit or Loco Translate into `chronoforge-booking-{locale}.po/.mo`. For the JavaScript strings also run `wp i18n make-json languages/` so WordPress can load them in the browser. Regenerate the template after changing strings:

```bash
wp i18n make-pot . languages/chronoforge-booking.pot --exclude=tests,docs
```
