# ChronoForge Booking — Enterprise WordPress Appointment & Event Scheduling Plugin

> **Self-hosted appointment and event booking for WordPress, with Elementor widgets and direct Stripe, PayPal and bank transfer payments. No per-booking fees.**

**ChronoForge Booking** (`chronoforge-booking`) is a full-featured, production-ready WordPress booking and scheduling plugin created by **Laraib Shahzad** ([laraibshahzad.com](https://laraibshahzad.com)) and engineered with a **Cal.com / Linear / Stripe Checkout** design aesthetic. It provides multi-step service booking, service catalog grids, multi-day event ticketing, employee shift scheduling, service extras, deposits, coupon codes, smart waitlists, customer/staff self-service portals, native Elementor widgets, and direct Stripe & PayPal REST API payments—at **$0 cost** with zero middleman fees.

**Author:** Laraib Shahzad  
**Website:** [https://laraibshahzad.com](https://laraibshahzad.com)

---

## Key Highlights

- **Front end (shortcodes and Elementor widgets):**
  1. **Booking Form** — step-by-step wizard (`[chronoforge_booking]`)
  2. **Service Catalog** — filterable service cards (`[chronoforge_catalog]`)
  3. **Events & Classes** — multi-seat events with tickets (`[chronoforge_events]`)
  4. **Book Now Button** — opens the booking form in a popup, or links to a page (`[chronoforge_button]`)
  5. **Team Members** — staff cards with photo, bio, services and "Book with …" (`[chronoforge_team]`)
  6. **Customer Panel** — customers reschedule, cancel or pay (`[chronoforge_customer_portal]`)
  7. **Employee Panel** — each staff member's agenda and check-in (`[chronoforge_staff_portal]`)
- **Elementor:** seven widgets in a *ChronoForge Booking* category. Services, categories, staff and locations are dropdowns filled from your data. The Style tab has colours, typography, corner radius, spacing, card border/shadow and button styles, with responsive columns. Works with free Elementor and in Elementor popups.
- **Payments, no commission:**
  - **Stripe Checkout** (cards, Apple Pay / Google Pay where Stripe enables them) with signed webhooks
  - **PayPal Orders v2** with verified webhooks
  - **Bank transfer** with your own instructions and the booking code as payment reference
  - **Pay at venue**, and **deposits** (percentage or fixed)
  - Slots are held while the customer pays and released if they don't; refunds (full or partial) from the admin; Test Connection buttons
  - **Add your own gateway** with the `chronoforge_payment_gateways` filter (see [docs/EXTENDING.md](./docs/EXTENDING.md))
- **Scheduling:** per-day working hours and breaks per staff member, services per staff member, staff time off, company holidays (optionally every year), minimum notice and how far ahead people can book, buffers, extras, group capacity, recurring bookings, customer time zones. The calendar only offers days that have free times.
- **Emails:** branded HTML emails with an `.ics` calendar file; every customer and admin email can be edited or switched off in **Settings → Email templates**.
- **Team access:** a *Booking Manager* role can run bookings without being a WordPress administrator; only administrators change settings and payment keys.
- **Safety:** rate limits on public booking, coupon and lookup endpoints; CSV exports protected against spreadsheet formula injection; secrets never sent to the browser.
- **Translation ready:** every string in PHP and JavaScript uses the `chronoforge-booking` text domain; template in `languages/chronoforge-booking.pot`.
- **REST API** (`/wp-json/chronoforge/v1/`) for the front end, apps and AI agents.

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
│   ├── EXTENDING.md                            # Hooks, filters and custom payment gateways
│   └── UML_DIAGRAMS.md                         # Mermaid Sequence, ER, State & Class Diagrams
├── languages/chronoforge-booking.pot           # Translation template
├── includes/
│   ├── class-cf-db.php                         # Database installer (`dbDelta`) and upgrades
│   ├── class-cf-bookings.php                   # Booking creation, pricing, holds, reschedule/cancel
│   ├── class-cf-events.php                     # Event tickets with atomic seat reservation
│   ├── class-cf-availability.php               # Real-time slot & capacity calculation engine
│   ├── class-cf-payments.php                   # Stripe Checkout & PayPal Orders v2, webhooks, refunds
│   ├── class-cf-rest.php                       # WordPress REST API Controller (`chronoforge/v1`)
│   ├── class-cf-admin.php                      # WP-Admin SPA Mount & CSV Exporters
│   ├── class-cf-shortcodes.php                 # Shortcodes & Gutenberg Block renderers
│   ├── class-cf-elementor.php                  # Elementor category & widget loader
│   ├── class-cf-notifications.php              # Which email goes when, ICS files, WP-Cron & webhooks
│   ├── class-cf-emails.php                     # Editable HTML email templates and layout
│   ├── class-cf-roles.php                      # Capabilities and the Booking Manager role
│   ├── class-cf-security.php                   # Rate limits and CSV cell safety
│   ├── class-cf-demo.php                       # Optional demo data
│   ├── gateways/                               # Payment gateway API + Stripe, PayPal, bank, on site
│   └── widgets/                                # Seven Elementor widgets and their shared base class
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

## Quick Start

1. Copy the `chronoforge-booking` folder into `wp-content/plugins/` and activate **ChronoForge Booking** under **Plugins**.
   - Activation creates the plugin's tables and one default location. It does not add sample data to a client's site.
2. Open **ChronoForge** in the admin menu. On a fresh install the dashboard offers **Load demo data** (sample services, staff, events and a `WELCOME20` coupon) if you want something to try.
3. Add your services and staff. In **Employees → Edit schedule** set each person's hours, breaks, services and time off. Add public holidays under **Company holidays & closures**.
4. In **Settings** turn on the payment methods you want (Stripe, PayPal, bank transfer, pay at venue), set the booking window, and adjust the emails.
5. Build pages with the Elementor widgets (search "ChronoForge"), or paste shortcodes:
   - `[chronoforge_booking]` — booking form
   - `[chronoforge_catalog]` — service catalog
   - `[chronoforge_events]` — events and classes
   - `[chronoforge_button text="Book now" service="3"]` — Book Now button with popup
   - `[chronoforge_team]` — team members
   - `[chronoforge_customer_portal]` — customer panel
   - `[chronoforge_staff_portal]` — employee panel

   All attributes are listed in [SETUP.md → Shortcodes](./SETUP.md#5-shortcodes-reference-works-in-gutenberg-classic-editor-bricks-divi--elementor).

---

## Taking Payments

See **[SETUP.md → Connecting Stripe and PayPal](./SETUP.md#4-connecting-stripe-and-paypal)** for the step-by-step setup: API keys, webhook URLs, which webhook events to select, and the PayPal Webhook ID. **[docs/INTEGRATIONS.md](./docs/INTEGRATIONS.md)** explains the payment flow in detail.

## Automated Tests

`tests/e2e` holds about 85 Playwright tests (API, real-browser and static-demo) that run every booking and payment flow end to end against a local stand-in for the Stripe and PayPal APIs. See [docs/TESTING_AND_DEBUGGING.md](./docs/TESTING_AND_DEBUGGING.md) for how to run them. They do not call the real Stripe/PayPal, so do one test booking with your own sandbox accounts before going live.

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
- [Hooks, Filters & Custom Gateways (docs/EXTENDING.md)](./docs/EXTENDING.md)
- [Testing & Debugging Guide (docs/TESTING_AND_DEBUGGING.md)](./docs/TESTING_AND_DEBUGGING.md)
- [UML & Architecture Diagrams (docs/UML_DIAGRAMS.md)](./docs/UML_DIAGRAMS.md)

---

## License

GPL-2.0-or-later — 100% Free for personal, client, agency, and commercial use.
