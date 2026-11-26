# Product Requirements Document (PRD) — ChronoForge Booking for WordPress

**Product Name:** ChronoForge Booking (`chronoforge-booking`)  
**Version:** 1.0.0  
**Author:** Laraib Shahzad ([laraibshahzad.com](https://laraibshahzad.com))  
**Target Budget:** \$0 (100% Free, Self-Hosted, Zero Paid Dependencies or SaaS Taxes)  
**Category:** Enterprise Appointment, Event & Service Scheduling WordPress Plugin  
**Benchmarked Competitors Outclassed:** Amelia Pro/Elite, Calendly Teams, Bookly Pro, LatePoint, Simply Schedule Appointments  

---

## 1. Executive Summary & Problem Statement

WordPress site owners, agencies, clinics, salons, fitness studios, consultants, and educational businesses face a broken market when choosing a booking system:
1. **SaaS Per-Seat Taxes (Calendly / Acuity):** Charge \$12–\$20/user/month forever, force external redirects or clunky iframes that hurt conversion and SEO, and lock out deep Elementor styling.
2. **Paywalled WordPress Plugins (Amelia / Bookly):** Advertise a "free" lite version that strips away essential features—Stripe/PayPal payments, employee schedules, recurring appointments, service extras, coupons, multi-location, custom fields, and customer portals—forcing \$79–\$319/year recurring license fees.
3. **Dated or "AI-Slop" UI/UX:** Existing WordPress booking forms look either like 2014 Bootstrap forms or generic AI-generated neon-gradient templates with poor mobile ergonomics, sluggish multi-second AJAX spinners, and confusing time-zone handling.

**ChronoForge Booking** solves all three problems by delivering a **100% free, open-source, self-hosted WordPress booking engine** that includes every Amelia Elite + Calendly Teams capability out of the box, pairs native **Elementor widget controls** with a **Linear / Cal.com / Stripe Checkout** design language, and connects directly to **Stripe** and **PayPal REST APIs** with zero middleman fees.

---

## 2. Competitor Tear-Down & How ChronoForge Outclasses Them

| Capability | Amelia Lite (Free) | Amelia Elite (\$319/yr) | Calendly (\$16/seat/mo) | ChronoForge Booking (\$0 Free) |
| :--- | :--- | :--- | :--- | :--- |
| **Step-by-Step Booking Wizard** | Basic only | Yes | Yes | **Yes (60fps keyboard-navigable)** |
| **Service Catalog & Category Cards** | No | Yes | No | **Yes (Filterable grid + drawer)** |
| **Events, Workshops & Multi-Day Tickets** | Limited | Yes | No | **Yes (Capacity + Waitlist)** |
| **Direct Stripe & PayPal Payments** | No (Paywalled) | Yes | Yes | **Yes (Native REST API, \$0 fee)** |
| **Deposits / Partial Payments** | No | Yes | No | **Yes (% or Fixed Deposit + Balance)** |
| **Unlimited Staff & Custom Schedules** | No | Yes | Paid per seat | **Yes (Working hours, breaks, days off)** |
| **Service Extras, Packages & Group Capacity** | No | Yes | Limited | **Yes (Duration + Price modifiers)** |
| **Smart Auto-Fill Waitlist & No-Show Guard** | No | No | No | **Yes (Auto-notifies next in queue)** |
| **Elementor Native Visual Styling Controls** | Basic wrapper | Basic wrapper | Iframe only | **Deep Native Elementor Controls** |
| **Self-Service Customer & Staff Portals** | No | Yes | External only | **Yes (Magic-Token & WP Auth)** |
| **MCP / AI Agent Booking Endpoints** | No | No | No | **Yes (`chronoforge/v1` MCP-Ready)** |

---

## 3. Target User Personas

| Persona | Business Type | Primary Pain Point | ChronoForge Winning Value |
| :--- | :--- | :--- | :--- |
| **Elena (Agency Builder)** | Builds 25+ Elementor client sites/yr | Hates paying \$300/yr Amelia licenses or fighting ugly iframe CSS | Drops native ChronoForge Elementor widgets onto any page and styles tokens visually in 2 minutes |
| **Dr. Aris (Clinic / MedSpa Owner)** | 8 practitioners, 2 branches, 40 services | Needs deposits, service add-ons, buffers, and practitioner-specific pricing | Configures custom staff schedules, 30% Stripe deposits, and intake fields with zero SaaS bills |
| **Zain (Fitness & Workshop Host)** | Runs 1-on-1 coaching + 30-seat bootcamps | Needs both appointment slots and ticketed group events in one system | Uses ChronoForge Appointment Wizard + Events Calendar with automated waitlist promotion |
| **Maya (End Customer)** | Books on mobile via Instagram/Google link | Abandons slow forms that require account creation before showing slots | Sees timezone-adjusted slots immediately, selects extras, and pays via Stripe/PayPal in < 35 seconds |

---

## 4. Product Goals & Success Metrics (KPIs)

* **Booking Completion Time:** End customer completes service selection, slot selection, intake details, and payment initiation in **< 35 seconds** on mobile (375px viewport).
* **Slot Engine Latency:** Real-time availability computation across employee schedules, buffers, and conflicts executes in **< 80ms** via indexed SQL queries.
* **Setup Velocity:** A WordPress administrator can activate ChronoForge, load realistic seed data or add their first service/staff, and publish an Elementor booking page in **< 5 minutes**.
* **Zero-Cost Guarantee:** 100% functional on any standard free/shared PHP 8.0+ & MySQL/MariaDB WordPress host (LocalWP, wp-env, Hostinger, Cloudways) using native WordPress HTTP APIs (`wp_remote_request`) with zero paid SaaS dependencies.

---

## 5. Core Functional Scope

### 5.1 Multi-Mode Front-End Booking Experiences
1. **Amelia-Outclass Step-by-Step Booking Wizard (`[chronoforge_booking]` / Elementor Widget):**
   - Step 1: Service & Category selection (with optional Location & Employee selection or "Any Available Staff" auto-allocation).
   - Step 2: Interactive Extras / Add-ons & Group Headcount selector (`+1` to `max_capacity`).
   - Step 3: Timezone-aware Calendar & Time Slot Matrix (Morning / Afternoon / Evening pills with instant capacity indicators and Waitlist fallback if sold out).
   - Step 4: Customer Details, Dynamic Custom Intake Fields, Coupon Code application, Deposit vs. Full Payment toggle, and Payment Method selection (`Stripe`, `PayPal`, `On-Site / Pay Later`).
   - Step 5: Instant Confirmation Receipt with 1-Click `Add to Google Calendar`, `Outlook`, `.ics` file download, and booking reference token.
2. **Service Catalog Grid (`[chronoforge_catalog]` / Elementor Widget):**
   - Category filter tabs, search bar, duration/price badges, employee avatars, and 1-click slide-over booking modal.
3. **Events & Workshops Calendar (`[chronoforge_events]` / Elementor Widget):**
   - Multi-date workshops, seminar ticketing, live remaining seat counters, and automated waitlist signup when capacity hits zero.
4. **Customer Self-Service Portal (`[chronoforge_customer_portal]`):**
   - Passwordless booking lookup (Email + Booking Token or logged-in WP User), 1-click rescheduling within cancellation window, cancellation, invoice download, and `.ics` export.
5. **Employee / Staff Front-End Portal (`[chronoforge_staff_portal]`):**
   - Dedicated view for staff members to inspect their daily agenda, mark appointments `Completed` or `No-Show`, and view customer intake notes without accessing `wp-admin`.

### 5.2 Back-Office Command Center (`wp-admin` SPA)
- **Executive Analytics Dashboard:** Revenue, bookings count, occupancy rate, no-show rate, top services, staff utilization, and upcoming schedule feed.
- **Interactive Master Calendar & Timeline:** Day / Week / List views filterable by Employee, Location, and Service, plus quick appointment creation drawer.
- **Services, Categories & Extras Builder:** Duration, buffer before/after, min/max capacity, deposit rules (% or fixed), custom JSON intake fields, and attachable add-ons.
- **Employees & Shifts Engine:** Weekly working hours, daily break intervals, service-specific price/capacity overrides, and holiday/day-off blocks.
- **Events, Customers CRM, Coupons, Waitlist & Payments Ledger:** Full CRUD with instant search, status mutations, CSV export, and refund/payment status tracking.

---

## 6. Non-Functional Requirements

* **No External Build Required at Runtime:** Pure, clean ES6+ Vanilla JavaScript and modular CSS Variables ensure zero React/Webpack bundle bloat on customer pages (< 25KB gzipped front-end footprint).
* **Accessibility (WCAG 2.1 AA):** Full keyboard navigation (`Tab`, `Arrow` keys, `Enter`, `Escape`), ARIA roles on step indicators and slot buttons, and high-contrast tokens.
* **Security:** WordPress REST nonces (`X-WP-Nonce`), capability checks (`manage_options`, `edit_posts`), prepared `$wpdb->prepare()` SQL queries, cryptographic booking manage tokens (`bin2hex(random_bytes(16))`), and HMAC-SHA256 webhook signature verification for Stripe/PayPal.
