# ChronoForge Booking — Enterprise WordPress Appointment & Event Scheduling Plugin

> **Outclassing Amelia Elite & Calendly Teams — 100% Free, Self-Hosted, Elementor-Native, with Direct Stripe & PayPal Checkout.**

**ChronoForge Booking** (`chronoforge-booking`) is a full-featured, production-ready WordPress booking and scheduling plugin created by **Laraib Shahzad** ([laraibshahzad.com](https://laraibshahzad.com)) and engineered with a **Cal.com / Linear / Stripe Checkout** design aesthetic. It provides multi-step service booking, service catalog grids, multi-day event ticketing, employee shift scheduling, service extras, deposits, coupon codes, smart waitlists, customer/staff self-service portals, native Elementor widgets, and direct Stripe & PayPal REST API payments—at **$0 cost** with zero middleman fees.

**Author:** Laraib Shahzad  
**Website:** [https://laraibshahzad.com](https://laraibshahzad.com)

---

## Key Highlights

- **4 Front-End Experiences:**
  1. **Step-by-Step Booking Wizard** (`[chronoforge_booking]` & Elementor Widget)
  2. **Service Catalog & Category Filter Grid** (`[chronoforge_catalog]` & Elementor Widget)
  3. **Events & Workshops Ticket Calendar** (`[chronoforge_events]` & Elementor Widget)
  4. **Customer & Staff Self-Service Portals** (`[chronoforge_customer_portal]`, `[chronoforge_staff_portal]`)
- **Native Elementor Integration:** Drag-and-drop Elementor widgets with live visual controls for brand accent colors, surface backgrounds, border radius, layout mode, and pre-selected service/category/employee filters.
- **Built-In Payment Gateways (\$0 Commission):**
  - **Stripe Checkout** (cards, plus Apple Pay / Google Pay where Stripe enables them), confirmed with the Stripe API and signed webhooks
  - **PayPal Orders v2** (create → approve → capture), with verified webhooks
  - **Pay at Venue** and **deposits** (percentage or fixed, the rest due on site)
  - The slot is held while the customer pays and released automatically if they don't. Customers can retry with another gateway or cancel from the receipt screen.
  - **Refunds** (full or partial) from the admin ledger, and **Test Connection** buttons for both gateways
- **Advanced Scheduling Engine:** Employee working hours, break windows, buffer times before/after services, service extras with duration modifiers, group capacity bookings, recurring appointments, and automatic timezone display.
- **Smart Waitlist & No-Show Protection:** When a slot or event fills up, customers can join the waitlist in 1 click; if a cancellation occurs, ChronoForge automatically notifies waitlisted guests.
- **AI & MCP Ready:** Full REST API namespace (`/wp-json/chronoforge/v1/`) designed for both web front ends and Model Context Protocol (MCP) AI booking agents.

---

## Repository Structure

```text
chronoforge-booking/
├── chronoforge-booking.php                     # Main WordPress plugin bootstrap
├── uninstall.php                               # Clean uninstall & option cleanup
├── PRD.md                                      # Product Requirements & Competitor Benchmark
├── DESIGN.md                                   # Design System, Tokens & UI/UX Spec
├── PLAN.md                                     # Engineering Roadmap & Implementation Plan
├── SETUP.md                                    # Zero-Cost Local & Production Setup Guide
├── README.md                                   # Project Overview & Quickstart
├── docs/
│   ├── ARCHITECTURE.md                         # System Architecture & Component Data Flow
│   ├── DATABASE.md                             # 13-Table MySQL Schema & Indexing Strategy
│   ├── APIS.md                                 # Complete WP REST API (`chronoforge/v1`) Spec
│   ├── AGENTS.md                               # Autonomous Background Jobs & AI Agents Spec
│   ├── FEATURES.md                             # Exhaustive Amelia/Calendly Feature Matrix
│   ├── AUTH.md                                 # RBAC, Magic Tokens & Nonce Security Model
│   ├── MCP.md                                  # Model Context Protocol Server & Tool Spec
│   ├── INTEGRATIONS.md                         # Stripe, PayPal, Elementor, GCal, WhatsApp
│   ├── TESTING_AND_DEBUGGING.md                # Verification Suite, Webhook & Slot Testing
│   └── UML_DIAGRAMS.md                         # Mermaid Sequence, ER, State & Class Diagrams
├── includes/
│   ├── class-cf-db.php                         # Database installer (`dbDelta`), upgrades & Demo Seeder
│   ├── class-cf-bookings.php                   # Booking creation, pricing, holds, reschedule/cancel
│   ├── class-cf-events.php                     # Event tickets with atomic seat reservation
│   ├── class-cf-availability.php               # Real-time slot & capacity calculation engine
│   ├── class-cf-payments.php                   # Stripe Checkout & PayPal Orders v2, webhooks, refunds
│   ├── class-cf-rest.php                       # WordPress REST API Controller (`chronoforge/v1`)
│   ├── class-cf-admin.php                      # WP-Admin SPA Mount & CSV Exporters
│   ├── class-cf-shortcodes.php                 # Shortcodes & Gutenberg Block renderers
│   ├── class-cf-elementor.php                  # Elementor category & widget loader
│   ├── class-cf-notifications.php              # Emails, ICS generator, WP-Cron & Webhooks
│   └── widgets/
│       ├── class-cf-elementor-booking-widget.php
│       ├── class-cf-elementor-catalog-widget.php
│       └── class-cf-elementor-events-widget.php
└── assets/
    ├── css/
    │   ├── cf-public.css                       # Front-end Wizard, Catalog, Events & Portal UI
    │   └── cf-admin.css                        # Back-office Command Center SPA styling
    └── js/
        ├── cf-public.js                        # Interactive Booking Engine, Stripe/PayPal & Portals
        ├── cf-admin.js                         # Admin SPA (Dashboard, Calendar, CRUD, Settings)
        └── cf-demo-mock.js                     # In-browser API mock for the static Vercel demo
└── tests/e2e/                                  # Playwright suite: API, browser and demo tests,
                                                # plus a local Stripe/PayPal stand-in server
```

---

## Quick Start (Under 2 Minutes)

1. Copy or symlink the `chronoforge-booking` folder into `wp-content/plugins/chronoforge-booking`.
2. Activate **ChronoForge Booking** in **WordPress Admin → Plugins**.
   - *On activation, ChronoForge automatically creates 14 relational tables and seeds realistic demo categories, services, extras, employees, weekly schedules, events, and a sample coupon (`WELCOME20`) so you can test immediately.*
3. Open **ChronoForge** in the WordPress Admin sidebar to view the **Command Center Dashboard**, manage services/staff, or enter your free **Stripe Test Keys** and **PayPal Sandbox Credentials**.
4. Create any page in **Elementor** (drag in the **ChronoForge Booking Wizard**, **Service Catalog**, or **Events Calendar** widgets) or paste any shortcode:
   - `[chronoforge_booking]` — Step-by-Step Booking Wizard
   - `[chronoforge_catalog]` — Filterable Service Catalog Grid
   - `[chronoforge_events]` — Workshops & Events Booking Calendar
   - `[chronoforge_customer_portal]` — Customer Self-Service Reschedule/Cancel Portal
   - `[chronoforge_staff_portal]` — Staff Daily Schedule & Check-In Portal

---

## Taking Payments

See **[SETUP.md → Connecting Stripe and PayPal](./SETUP.md#4-connecting-stripe-and-paypal)** for the step-by-step setup: API keys, webhook URLs, which webhook events to select, and the PayPal Webhook ID. **[docs/INTEGRATIONS.md](./docs/INTEGRATIONS.md)** explains the payment flow in detail.

## Automated Tests

`tests/e2e` holds 65 Playwright tests (API, real-browser and static-demo) that run every booking and payment flow end to end against a local stand-in for the Stripe and PayPal APIs. See [docs/TESTING_AND_DEBUGGING.md](./docs/TESTING_AND_DEBUGGING.md) for how to run them. They do not call the real Stripe/PayPal, so do one test booking with your own sandbox accounts before going live.

---

## Documentation Index

- [Product Requirements Document (PRD.md)](./PRD.md)
- [UI/UX & Design System (DESIGN.md)](./DESIGN.md)
- [Implementation Plan (PLAN.md)](./PLAN.md)
- [Zero-Cost Setup Guide (SETUP.md)](./SETUP.md)
- [System Architecture (docs/ARCHITECTURE.md)](./docs/ARCHITECTURE.md)
- [Database Schema (docs/DATABASE.md)](./docs/DATABASE.md)
- [REST API Reference (docs/APIS.md)](./docs/APIS.md)
- [AI & Automation Agents (docs/AGENTS.md)](./docs/AGENTS.md)
- [Feature Deep-Dive (docs/FEATURES.md)](./docs/FEATURES.md)
- [Authentication & Security (docs/AUTH.md)](./docs/AUTH.md)
- [Model Context Protocol / MCP (docs/MCP.md)](./docs/MCP.md)
- [Payment & Third-Party Integrations (docs/INTEGRATIONS.md)](./docs/INTEGRATIONS.md)
- [Testing & Debugging Guide (docs/TESTING_AND_DEBUGGING.md)](./docs/TESTING_AND_DEBUGGING.md)
- [UML & Architecture Diagrams (docs/UML_DIAGRAMS.md)](./docs/UML_DIAGRAMS.md)

---

## License

GPL-2.0-or-later — 100% Free for personal, client, agency, and commercial use.
