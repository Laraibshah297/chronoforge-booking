# REST API Reference (APIS.md) — ChronoForge Booking

**Base Namespace:** `/wp-json/chronoforge/v1`  
**Controller:** `includes/class-cf-rest.php` (`CF_REST`)

---

## 1. Public Front-End Endpoints (Customer Wizard, Catalog, Events & Portals)

| Method | Endpoint | Auth | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/catalog` | Public | Active categories, services, extras, locations, employees and public settings (currency, enabled `gateways`, hold minutes, notice hours). Never includes keys or secrets. |
| `GET` | `/slots` | Public | Open time slots for `service_id`, `date` (`YYYY-MM-DD`), optional `employee_id`, `persons`, `extras[]`. With `manage_token` the customer's own booking is ignored (for rescheduling). |
| `POST` | `/coupons/validate` | Public | Checks a coupon `code` against `subtotal` and returns the discount. |
| `POST` | `/bookings` | Public | Creates an appointment (or recurring series). The price is worked out on the server. Online gateways return `status: pending` and a `payment_session` (`mode: redirect`, `checkout_url`); pay at venue returns `status: confirmed`. |
| `POST` | `/bookings/status` | `manage_token` | Current status, payment and balance of an appointment or event ticket. |
| `POST` | `/payments/retry` | `manage_token` | New checkout (optionally with another `gateway`) for a booking still on hold. |
| `GET` | `/events` | Public | Upcoming events with remaining seats. |
| `POST` | `/events/book` | Public | Reserves seats (atomically). Same payment flow as `/bookings`. |
| `POST` | `/waitlist` | Public | Adds a customer to the waitlist. |
| `POST` | `/portal/customer` | `email` + `booking_code`, or `manage_token` | The matching booking(s). |
| `POST` | `/portal/customer/action` | `manage_token` | `reschedule` (`new_date`, `new_time`) or `cancel`, within the notice window. Cancelling an unpaid hold releases the slot or seats. |
| `POST` | `/portal/staff` | Staff portal token (`cf_staff` link) or logged-in staff/admin | The staff member's own appointments. |
| `POST` | `/portal/staff/status` | Same as above | Mark an own appointment `completed`, `no_show` or back to `confirmed`. |

---

## 2. Payment Webhooks

The customer's return from Stripe/PayPal goes to the site front end (`?cf_payment_return=1&cf_booking=…&cf_gateway=…`). The plugin checks the payment with the gateway, then redirects to a clean URL with `cf_payment_result=paid|pending|cancelled|failed|expired`.

| Method | Endpoint | Auth | Description |
| :--- | :--- | :--- | :--- |
| `POST` | `/webhooks/stripe` | HMAC-SHA256 `Stripe-Signature` (5-minute tolerance) | `checkout.session.completed`, `checkout.session.async_payment_succeeded`, `checkout.session.async_payment_failed`, `checkout.session.expired`, `charge.refunded`. Each session is checked again with the Stripe API before it is applied. |
| `POST` | `/webhooks/paypal` | Verified with PayPal's `verify-webhook-signature` API using the configured Webhook ID | `CHECKOUT.ORDER.APPROVED` (captures the order), `PAYMENT.CAPTURE.COMPLETED`, `PAYMENT.CAPTURE.DENIED`, `PAYMENT.CAPTURE.REFUNDED`. |

All payment confirmations are idempotent: the same event delivered several times is applied once.

---

## 3. Back-Office Admin Endpoints (`wp-admin` Command Center SPA)

*All admin routes need a logged-in user with the `manage_options` capability (filter: `chronoforge_admin_capability`), via the REST nonce (`X-WP-Nonce`) or an application password.*

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/admin/dashboard` | KPIs (revenue, collected, bookings awaiting payment, no-shows), recent bookings, top services. |
| `GET/POST` | `/admin/appointments` | List appointments / create a walk-in booking (client name and email required). |
| `POST` | `/admin/appointments/status` | Set `status` (`confirmed`, `completed`, `cancelled`, `no_show`) or record the balance paid on site (`payment_status: paid`). |
| `GET/POST/DELETE` | `/admin/services`, `/admin/categories`, `/admin/extras` | Services, categories and extras. |
| `GET/POST/DELETE` | `/admin/employees` | Staff, shifts and their private staff-portal links (`portal_link`). |
| `GET/POST/DELETE` | `/admin/events` | Events, with an attendee list per event. |
| `GET` | `/admin/customers` | Customer list. |
| `GET/POST/DELETE` | `/admin/coupons` | Discount codes. |
| `GET` | `/admin/payments` | Payment ledger (with refunded amounts) and waitlist. |
| `POST` | `/admin/payments/refund` | Refund `payment_id` fully or by `amount` through Stripe/PayPal. |
| `POST` | `/admin/payments/test` | Check Stripe or PayPal credentials (`gateway`). Returns `{ ok, message }`. |
| `GET/POST` | `/admin/settings` | Settings. Secrets are returned masked (`••••••••1234`); sending the masked value back keeps the stored secret. The response includes the webhook URLs to register and which gateways are ready. |

---

## 4. Sample Request & Response Payloads

### `GET /wp-json/chronoforge/v1/slots?service_id=1&date=2026-11-28&employee_id=0`
```json
{
  "date": "2026-11-28",
  "service_id": 1,
  "total_duration": 60,
  "slots": [
    {
      "time": "09:00",
      "label": "09:00 AM",
      "end_time": "10:00",
      "period": "morning",
      "employee_id": 1,
      "employee_name": "Dr. Sarah Jenkins",
      "available_spots": 1
    },
    {
      "time": "14:30",
      "label": "02:30 PM",
      "end_time": "15:30",
      "period": "afternoon",
      "employee_id": 2,
      "employee_name": "Marcus Vance",
      "available_spots": 1
    }
  ]
}
```

### `POST /wp-json/chronoforge/v1/bookings`
```json
{
  "service_id": 1,
  "employee_id": 1,
  "booking_date": "2026-11-28",
  "start_time": "09:00",
  "persons": 1,
  "extras": [{ "id": 1, "quantity": 1 }],
  "coupon_code": "WELCOME20",
  "pay_mode": "deposit",
  "payment_method": "stripe",
  "customer": {
    "first_name": "Ali",
    "last_name": "Raza",
    "email": "ali@example.com",
    "phone": "+923001234567",
    "notes": "First consultation",
    "timezone": "Asia/Karachi"
  },
  "recurring": {
    "enabled": false,
    "frequency": "weekly",
    "count": 1
  }
}
```
