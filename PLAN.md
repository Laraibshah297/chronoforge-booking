# Engineering & Delivery Plan (PLAN.md) — ChronoForge Booking

**Objective:** Deliver an enterprise-grade, $0-cost WordPress Booking Plugin that outclasses Amelia Elite and Calendly, complete with 15 technical specifications, full PHP/JS/CSS source code, native Elementor widgets, Stripe & PayPal REST integrations, and GitHub repository deployment.

---

## Phase 1: Product Strategy, Architecture & Specification Suite (Completed)
1. **Market & Competitor Tear-Down (`PRD.md`, `docs/FEATURES.md`):**
   - Benchmark every paywalled feature in Amelia Pro/Elite, Bookly Pro, and Calendly Teams.
   - Define zero-cost native implementations for payments, deposits, extras, recurring bookings, waitlists, and portals.
2. **Design System Engineering (`DESIGN.md`):**
   - Establish CSS variable tokens (`--cf-*`), Swiss typographic scale, tabular numeral rules, split-pane wizard geometry, and Elementor style bindings.
3. **Technical Blueprints (`docs/ARCHITECTURE.md`, `docs/DATABASE.md`, `docs/APIS.md`, `docs/UML_DIAGRAMS.md`):**
   - Design 13 normalized MySQL tables (`dbDelta` compatible) with composite indexes for sub-80ms slot calculation.
   - Specify REST endpoints under `/wp-json/chronoforge/v1/` and document Mermaid sequence, ER, class, and state diagrams.
4. **Ecosystem & AI Specs (`docs/AUTH.md`, `docs/MCP.md`, `docs/AGENTS.md`, `docs/INTEGRATIONS.md`, `docs/TESTING_AND_DEBUGGING.md`, `SETUP.md`):**
   - Detail cryptographic magic-token customer auth, MCP tool definitions for AI booking assistants, Stripe/PayPal direct HTTP flows, and verification checklists.

---

## Phase 2: Core Backend Engine (WordPress PHP 8.0+)
1. **Database & Demo Seed Engine (`includes/class-cf-db.php`):**
   - Create `cf_categories`, `cf_services`, `cf_service_extras`, `cf_locations`, `cf_employees`, `cf_employee_services`, `cf_employee_schedules`, `cf_employee_days_off`, `cf_customers`, `cf_appointments`, `cf_events`, `cf_payments`, `cf_coupons`, and `cf_waitlist`.
   - Seed immediate plug-and-play demo data on first activation.
2. **Availability & Conflict Resolution Engine (`includes/class-cf-availability.php`):**
   - Calculate real-time slots by intersecting employee shift windows, break times, days off, service duration + selected extras duration, buffer before/after, and active appointment capacity.
3. **Direct Payment Gateways (`includes/class-cf-payments.php`):**
   - Implement zero-dependency Stripe Checkout Session & PaymentIntent creation via `wp_remote_post` + `Stripe-Signature` HMAC-SHA256 verification.
   - Implement PayPal Orders v2 OAuth2 token exchange, order creation, and capture via `wp_remote_post`.
   - Calculate coupon discounts (`percentage` / `fixed`) and partial deposits (`percentage` / `fixed`).
4. **REST API Controller (`includes/class-cf-rest.php`):**
   - Expose public booking, slot matrix, coupon validation, waitlist, customer portal, staff portal, payment webhook, and conversational AI endpoints.
   - Expose full admin CRUD endpoints for Dashboard KPIs, Calendar, Appointments, Services, Extras, Employees, Locations, Events, Customers, Coupons, Payments, and Settings.
5. **Notifications & Calendar Sync (`includes/class-cf-notifications.php`):**
   - Generate RFC 5545 `.ics` iCalendar attachments, Google/Outlook deep links, WhatsApp `wa.me` click-to-chat links, HTML transactional emails, and automated waitlist promotion notifications.

---

## Phase 3: Elementor Widgets, Shortcodes & World-Class Front-End UI
1. **Native Elementor Widgets (`includes/class-cf-elementor.php` + `includes/widgets/*`):**
   - Register the `ChronoForge Booking` widget category in Elementor.
   - Build `CF_Elementor_Booking_Widget`, `CF_Elementor_Catalog_Widget`, and `CF_Elementor_Events_Widget` with native Elementor style and filter controls.
2. **Public Booking Experience (`assets/css/cf-public.css`, `assets/js/cf-public.js`):**
   - Split-pane Step-by-Step Booking Wizard with real-time sticky summary, timezone detection, Morning/Afternoon/Evening slot pills, extras picker, coupon checker, deposit toggle, and Stripe/PayPal checkout.
   - Filterable Service Catalog Grid, Events & Workshops Calendar, and Customer/Staff Self-Service Portals.
3. **Back-Office Command Center SPA (`assets/css/cf-admin.css`, `assets/js/cf-admin.js`):**
   - High-density single-page application inside `wp-admin` featuring Executive KPIs, Master Schedule Calendar, Appointments Manager, Services & Extras Builder, Staff Shift Matrix, Events Manager, Customers CRM, Coupons, Waitlist, and Payment Gateway Settings.

---

## Phase 4: Verification & GitHub Deployment
1. Validate PHP syntax and file integrity across all modules.
2. Initialize local Git repository, commit all 15 documentation files and full plugin codebase, create the GitHub repository via GitHub CLI (`gh`), and push to `main`.
