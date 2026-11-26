# Exhaustive Feature Specification (FEATURES.md) — ChronoForge Booking

This document details every feature built into **ChronoForge Booking** to outclass **Amelia Elite**, **Calendly Teams**, **Bookly Pro**, and **LatePoint**.

---

## 1. Front-End Booking Experiences

### 1.1 Split-Pane Step-by-Step Booking Wizard (`[chronoforge_booking]`)
- **Live Persistent Summary Sidebar:** Displays selected service, employee, duration, extras, date, time slot, coupon discount, total price, and deposit due now in real time.
- **Category & Service Picker:** Visual category pills with service duration, deposit eligibility badge, and group capacity tags.
- **Employee Selector with "Any Available Staff" Mode:** Customers can pick their preferred specialist or let ChronoForge automatically assign the staff member with open availability.
- **Interactive Extras & Group Capacity Stepper:** Customers can add multiple service extras (which dynamically expand both the appointment duration and price) and select group headcount (`1` to `max_capacity`).
- **Timezone-Aware Calendar & Grouped Slot Matrix:** Auto-detects visitor timezone via `Intl.DateTimeFormat`, highlights available dates with emerald dots, and organizes slots into **Morning**, **Afternoon**, and **Evening** pills.
- **Smart Waitlist Fallback:** If a date has zero remaining slots, an inline **Join Priority Waitlist** card appears automatically instead of a dead end.
- **Dynamic Custom Intake Fields:** Supports per-service custom fields (`text`, `textarea`, `select`, `checkbox`) configured in the service builder.
- **Coupon Code Engine:** Live promo code validation (`percentage` or `fixed` deduction).
- **Flexible Deposit Toggle:** When a service enables deposits (`30%` or `$50 fixed`), customers can choose to pay the deposit now or settle the full amount upfront.
- **Instant Calendar Sync Receipt:** Confirmation screen provides 1-click **Google Calendar**, **Outlook Calendar**, **Download `.ics` File**, and **Manage Booking Portal** buttons.

### 1.2 Filterable Service Catalog Grid (`[chronoforge_catalog]`)
- Responsive 2/3-column card grid with instant search, category filter tabs, duration/price badges, staff avatars, and 1-click slide-over booking wizard modal.

### 1.3 Events & Workshops Calendar (`[chronoforge_events]`)
- Multi-seat event and workshop cards displaying date badges, remaining seat progress bars, ticket price, organizer, location, and 1-click ticket reservation or waitlist signup.

### 1.4 Customer & Staff Self-Service Portals
- **Customer Portal (`[chronoforge_customer_portal]`):** Lookup bookings using Email + Booking Reference Code (or direct `manage_token` link). Customers can reschedule to a new date/time, cancel within policy, or download `.ics` files.
- **Staff Portal (`[chronoforge_staff_portal]`):** Front-end agenda for employees to view assigned appointments, customer intake notes, and mark sessions `Completed` or `No-Show`.

---

## 2. Native Elementor Integration

- **Dedicated `ChronoForge Booking` Elementor Widget Category** with 3 native widgets:
  1. `ChronoForge Booking Wizard`
  2. `ChronoForge Service Catalog`
  3. `ChronoForge Events Calendar`
- **Visual Style Controls in Elementor Editor:**
  - Brand Accent Color (`--cf-accent-brand`)
  - Primary Button Color (`--cf-accent`)
  - Card Surface Background (`--cf-bg-surface`)
  - Container Border Radius (`--cf-radius`)
  - Pre-selected Category, Service, Employee, and Location filters.

---

## 3. Back-Office Command Center (`wp-admin` SPA)

- **Executive Dashboard:** Real-time revenue, deposits collected, total bookings, occupancy rate, no-show metrics, and upcoming schedule table.
- **Master Schedule Calendar:** Day / Week / Timeline views filterable by Employee and Status, plus quick back-office walk-in booking modal.
- **Services & Extras Builder:** Create categories, services, buffer times before/after, deposit rules, custom intake fields, and service add-ons.
- **Staff & Shift Matrix:** Configure employee profiles, assigned services, custom prices, and Monday–Sunday working hours + break windows.
- **Events, Customers CRM, Coupons, Waitlist & Payments Ledger:** Complete operational management with 1-click CSV export.
