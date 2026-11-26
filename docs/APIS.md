# REST API Reference (APIS.md) — ChronoForge Booking

**Base Namespace:** `/wp-json/chronoforge/v1`  
**Controller:** `includes/class-cf-rest.php` (`CF_REST`)

---

## 1. Public Front-End Endpoints (Customer Wizard, Catalog, Events & Portals)

| Method | Endpoint | Auth | Description |
| :--- | :--- | :--- | :--- |
| `GET` | `/catalog` | Public | Returns active categories, services, extras, locations, employees, and public settings (currency, gateways, brand tokens). |
| `GET` | `/slots` | Public | Computes real-time open time slots for `service_id`, `date` (`YYYY-MM-DD`), optional `employee_id`, and `extras[]`. |
| `POST` | `/coupons/validate` | Public | Validates a coupon `code` against `subtotal` and returns calculated discount. |
| `POST` | `/bookings` | Public | Creates a new appointment (or recurring series), processes coupon/deposit calculation, initiates Stripe/PayPal session if selected, and returns confirmation + `.ics` calendar data. |
| `GET` | `/events` | Public | Lists upcoming workshops & events with remaining seat capacity. |
| `POST` | `/events/book` | Public | Books seats in an event/workshop and initiates payment or confirms ticket. |
| `POST` | `/waitlist` | Public | Enrolls a customer into the Smart Waitlist for a sold-out date or event. |
| `GET` | `/portal/customer` | Token / WP User | Fetches a customer's upcoming and past bookings via `booking_code` + `email` or `manage_token`. |
| `POST` | `/portal/customer/action` | Token / WP User | Customer self-service reschedule or cancel action (triggers waitlist auto-fill on cancellation). |
| `GET` | `/portal/staff` | Staff Token / WP Role | Fetches assigned daily/weekly appointments for an employee. |
| `POST` | `/portal/staff/status` | Staff Token / WP Role | Allows staff to mark an appointment `completed` or `no_show`. |

---

## 2. Payment Webhook & Capture Endpoints

| Method | Endpoint | Auth | Description |
| :--- | :--- | :--- | :--- |
| `POST` | `/payments/paypal/capture` | Public Token | Captures an approved PayPal Orders v2 order ID and marks the booking `paid` or `deposit_paid`. |
| `POST` | `/payments/simulate-complete` | Public Token | Instant test-mode payment confirmation for sandbox/local evaluation. |
| `POST` | `/webhooks/stripe` | HMAC `Stripe-Signature` | Verifies Stripe webhook signature and reconciles `checkout.session.completed` or `payment_intent.succeeded`. |
| `POST` | `/webhooks/paypal` | PayPal Webhook Header | Reconciles `CHECKOUT.ORDER.APPROVED` and `PAYMENT.CAPTURE.COMPLETED`. |

---

## 3. Back-Office Admin Endpoints (`wp-admin` Command Center SPA)

*All admin routes require a valid WordPress REST Nonce (`X-WP-Nonce`) and `manage_options` (or `edit_posts`) capability.*

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `GET` | `/admin/dashboard` | Executive KPIs (revenue, deposit collected, occupancy, no-show rate, top services, 7-day trend, recent bookings). |
| `GET` | `/admin/appointments` | Filterable list of appointments by date range, status, employee, service, or search query. |
| `POST` | `/admin/appointments` | Creates or updates an appointment from the back-office calendar drawer. |
| `POST` | `/admin/appointments/status` | Mutates appointment status (`confirmed`, `completed`, `cancelled`, `no_show`) and payment status. |
| `GET/POST/DELETE` | `/admin/services` | Full CRUD for categories, services, custom intake fields, and service extras. |
| `GET/POST/DELETE` | `/admin/employees` | Full CRUD for staff members, assigned services, and weekly working hours/break schedules. |
| `GET/POST/DELETE` | `/admin/events` | Full CRUD for multi-seat workshops and events. |
| `GET/POST` | `/admin/customers` | Customer CRM list, booking history, notes, and VIP/no-show tracking. |
| `GET/POST/DELETE` | `/admin/coupons` | Full CRUD for promotional discount codes. |
| `GET` | `/admin/payments` | Financial ledger of Stripe, PayPal, and On-Site transactions + waitlist queue. |
| `GET/POST` | `/admin/settings` | Business profile, currency, slot rules, Stripe keys, PayPal credentials, and notification webhooks. |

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
