# UML & System Diagrams (UML_DIAGRAMS.md) — ChronoForge Booking

This document provides visual UML diagrams (Entity-Relationship, Sequence, State Machine, and Class Architecture) for **ChronoForge Booking**.

---

## 1. Database Entity-Relationship (ER) Diagram

```mermaid
erDiagram
    CF_CATEGORIES ||--o{ CF_SERVICES : categorizes
    CF_SERVICES ||--o{ CF_SERVICE_EXTRAS : has_addons
    CF_SERVICES ||--o{ CF_EMPLOYEE_SERVICES : assigned_to
    CF_EMPLOYEES ||--o{ CF_EMPLOYEE_SERVICES : performs
    CF_EMPLOYEES ||--o{ CF_EMPLOYEE_SCHEDULES : works_shifts
    CF_LOCATIONS ||--o{ CF_EMPLOYEES : hosts
    CF_CUSTOMERS ||--o{ CF_APPOINTMENTS : books
    CF_SERVICES ||--o{ CF_APPOINTMENTS : scheduled_for
    CF_EMPLOYEES ||--o{ CF_APPOINTMENTS : fulfills
    CF_APPOINTMENTS ||--o{ CF_PAYMENTS : paid_via
    CF_EVENTS ||--o{ CF_PAYMENTS : ticket_paid_via
    CF_SERVICES ||--o{ CF_WAITLIST : queues_for

    CF_SERVICES {
        bigint id PK
        bigint category_id FK
        varchar name
        int duration
        int buffer_before
        int buffer_after
        decimal price
        varchar deposit_type
        decimal deposit_amount
        int max_capacity
    }

    CF_EMPLOYEES {
        bigint id PK
        bigint location_id FK
        varchar first_name
        varchar last_name
        varchar email
        varchar status
    }

    CF_APPOINTMENTS {
        bigint id PK
        varchar booking_code UK
        bigint service_id FK
        bigint employee_id FK
        bigint customer_id FK
        date booking_date
        time start_time
        time end_time
        decimal total_amount
        decimal deposit_amount
        decimal paid_amount
        varchar payment_method
        varchar payment_status
        varchar status
        varchar manage_token
    }

    CF_PAYMENTS {
        bigint id PK
        bigint appointment_id FK
        bigint customer_id FK
        varchar gateway
        varchar transaction_id
        decimal amount
        varchar status
    }
```

---

## 2. End-to-End Booking & Stripe/PayPal Checkout Sequence Diagram

```mermaid
sequenceDiagram
    autonumber
    actor Customer
    participant Wizard as Booking Wizard UI (cf-public.js)
    participant REST as CF_REST Controller
    participant Avail as CF_Availability Engine
    participant Pay as CF_Payments Engine
    participant Gateway as Stripe / PayPal REST API
    participant Notif as CF_Notifications Engine

    Customer->>Wizard: Selects Service, Extras & Date
    Wizard->>REST: GET /chronoforge/v1/slots?service_id=1&date=2026-11-28
    REST->>Avail: get_available_slots(service_id, date, employee_id, extras)
    Avail-->>REST: Filtered Morning / Afternoon / Evening Slots
    REST-->>Wizard: JSON Slots Matrix
    Customer->>Wizard: Picks Slot, Enters Coupon "WELCOME20", Selects Stripe Deposit
    Wizard->>REST: POST /chronoforge/v1/bookings
    REST->>Avail: Verify slot still open (atomic lock check)
    REST->>Pay: calculate_totals(service, extras, coupon, pay_mode)
    REST->>Pay: create_payment_session(appointment, gateway="stripe")
    Pay->>Gateway: POST /v1/checkout/sessions (or PayPal /v2/checkout/orders)
    Gateway-->>Pay: checkout_url & session_id
    REST->>Notif: send_booking_confirmation(appointment_id)
    REST-->>Wizard: { booking_code, manage_token, payment_url, ics_data }
    Wizard-->>Customer: Redirects to Stripe/PayPal or Displays Instant Receipt + .ics
```

---

## 3. Appointment & Waitlist Lifecycle State Diagram

```mermaid
stateDiagram-v2
    [*] --> PendingPayment: Customer initiates online checkout
    [*] --> Confirmed: On-Site booking or Instant Payment captured

    PendingPayment --> Confirmed: Stripe / PayPal Webhook confirms payment
    PendingPayment --> Cancelled: Payment abandoned (>45m timeout)

    Confirmed --> Rescheduled: Customer reschedules via Self-Service Portal
    Rescheduled --> Confirmed: New slot locked & confirmation sent

    Confirmed --> Completed: Staff marks completed in Staff/Admin Portal
    Confirmed --> NoShow: Staff marks no-show (increments customer.no_show_count)
    Confirmed --> Cancelled: Customer or Admin cancels booking

    Cancelled --> TriggerWaitlist: Smart Waitlist Auto-Fill Agent checks queue
    TriggerWaitlist --> [*]: Next waitlisted customer notified immediately
    Completed --> [*]
    NoShow --> [*]
```

---

## 4. Plugin PHP Class Architecture Diagram

```mermaid
classDiagram
    class ChronoForge_Booking {
        +instance()
        +init()
        +enqueue_public_assets()
        +enqueue_admin_assets()
    }

    class CF_DB {
        +install()$
        +seed_demo_data()$
        +table(name)$
    }

    class CF_Availability {
        +get_available_slots(service_id, date, employee_id, extra_ids)$
        +is_slot_available(service_id, employee_id, date, start_time, duration)$
    }

    class CF_Payments {
        +calculate_pricing(service, extras, persons, coupon_code, pay_mode)$
        +create_stripe_session(appointment, settings)$
        +create_paypal_order(appointment, settings)$
        +capture_paypal_order(order_id, settings)$
        +verify_stripe_webhook(payload, sig_header, secret)$
    }

    class CF_REST {
        +register_routes()$
        +get_catalog(request)$
        +get_slots(request)$
        +create_booking(request)$
        +customer_portal_lookup(request)$
        +admin_dashboard(request)$
    }

    class CF_Elementor {
        +init()$
        +register_category(elements_manager)$
        +register_widgets(widgets_manager)$
    }

    class CF_Notifications {
        +send_booking_confirmation(appointment_id)$
        +generate_ics(appointment)$
        +notify_waitlist(service_id, date, freed_time)$
        +run_hourly_cron()$
    }

    ChronoForge_Booking --> CF_DB
    ChronoForge_Booking --> CF_REST
    ChronoForge_Booking --> CF_Elementor
    ChronoForge_Booking --> CF_Notifications
    CF_REST --> CF_Availability
    CF_REST --> CF_Payments
    CF_REST --> CF_Notifications
```
