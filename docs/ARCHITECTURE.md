# System Architecture Specification (ARCHITECTURE.md) — ChronoForge Booking

## 1. High-Level Architectural Overview

ChronoForge Booking follows a **Decoupled Headless-Inside-WordPress Architecture**. Rather than relying on legacy server-rendered PHP forms or bloated third-party React build pipelines that break WordPress themes, ChronoForge separates concerns into four crisp layers:

```mermaid
flowchart TB
    subgraph Presentation["1. Presentation & Page Builder Layer"]
        EL["Elementor Native Widgets<br/>(Wizard / Catalog / Events)"]
        SC["Shortcodes & Gutenberg Blocks<br/>([chronoforge_*])"]
        PORTAL["Customer & Staff Self-Service Portals"]
        ADMIN["WP-Admin Command Center SPA"]
    end

    subgraph API["2. WordPress REST API Layer (/wp-json/chronoforge/v1)"]
        PUB_API["Public Booking, Slot Matrix, Coupons & Portals"]
        ADM_API["Authenticated Admin CRUD & Analytics Endpoints"]
        WH_API["Stripe & PayPal HMAC Webhook Receivers"]
        MCP_API["AI Agent / MCP Conversational Booking Endpoints"]
    end

    subgraph Domain["3. Core Domain Engines (PHP 8.0+ Services)"]
        AVAIL["CF_Availability Engine<br/>(Shifts, Buffers, Extras, Capacity)"]
        PAY["CF_Payments Engine<br/>(Stripe REST, PayPal v2, Deposits)"]
        NOTIF["CF_Notifications Engine<br/>(Emails, RFC 5545 .ics, Waitlist, Cron)"]
    end

    subgraph Storage["4. Relational Persistence Layer ($wpdb Custom Tables)"]
        DB[("13 Custom InnoDB Tables<br/>wp_cf_services, wp_cf_appointments, ...")]
        OPT[("wp_options<br/>chronoforge_settings")]
    end

    EL --> PUB_API
    SC --> PUB_API
    PORTAL --> PUB_API
    ADMIN --> ADM_API
    PUB_API --> AVAIL
    PUB_API --> PAY
    PUB_API --> NOTIF
    ADM_API --> AVAIL
    ADM_API --> PAY
    WH_API --> PAY
    WH_API --> NOTIF
    MCP_API --> AVAIL
    AVAIL --> DB
    PAY --> DB
    PAY --> OPT
    NOTIF --> DB
```

---

## 2. Core Architectural Pillars

### 2.1 Zero-Bloat Vanilla ES6+ Front-End Runtime (`cf-public.js` & `cf-admin.js`)
- **Why not compiled React/Vue bundles on the public front end?** Many WordPress plugins ship 800KB+ React bundles that conflict with Elementor, optimization plugins (WP Rocket, Autoptimize), and theme scripts.
- **ChronoForge Approach:** Uses a deterministic, state-driven ES6 state machine (`ChronoForgeWizard`, `ChronoForgeCatalog`, `ChronoForgeEvents`, `ChronoForgePortal`) scoped to each container instance (`data-cf-instance`). Multiple booking widgets can coexist on the same Elementor page without ID collisions.

### 2.2 Sub-80ms Real-Time Availability Engine (`includes/class-cf-availability.php`)
Unlike competitors that query `wp_posts` and `wp_postmeta` with 15+ `INNER JOIN` clauses (which slows to a crawl after 2,000 bookings), ChronoForge stores all scheduling entities in dedicated, indexed custom tables (`wp_cf_*`).
When a user requests slots for `service_id` on `date`:
1. Loads the service's `duration`, `buffer_before`, `buffer_after`, `slot_step`, and `max_capacity` + any selected extras' `extra_duration`.
2. Loads eligible employees assigned to the service (or the specific chosen employee).
3. Evaluates each employee's weekly working shift (`wp_cf_employee_schedules`) and subtracts break windows and holiday exceptions (`wp_cf_employee_days_off`).
4. Queries existing active appointments (`status IN ('confirmed', 'pending', 'approved')`) for that date via composite index `idx_emp_date (employee_id, booking_date)`.
5. Evaluates interval overlap:
   $$\text{CandidateStart} - \text{BufferBefore} < \text{BookedEnd} + \text{BookedBufferAfter}$$
   $$\text{and}\quad \text{CandidateEnd} + \text{BufferAfter} > \text{BookedStart} - \text{BookedBufferBefore}$$
6. Returns available time slots along with remaining group capacity and assigned employee IDs.

### 2.3 Direct Zero-Dependency Payment Engine (`includes/class-cf-payments.php`)
- **No Composer Vendor Folder Required:** Uses WordPress's native `wp_remote_post()` and PHP's built-in `hash_hmac('sha256', ...)` to communicate directly with:
  - **Stripe REST API (`https://api.stripe.com/v1/checkout/sessions` & `/v1/payment_intents`)**
  - **PayPal Orders v2 API (`https://api-m.sandbox.paypal.com/v2/checkout/orders` & `/v1/oauth2/token`)**
- Supports automatic fallback to **Instant Test/Demo Checkout Simulation** when running on `localhost` before live API keys are entered, ensuring smooth testing out of the box.

### 2.4 Native Elementor Widget Architecture (`includes/class-cf-elementor.php`)
- Hooks into `elementor/elements/categories_registered` to register the `ChronoForge Booking` category.
- Hooks into `elementor/widgets/register` to register 3 first-class `Elementor\Widget_Base` classes.
- Injects Elementor control values directly as inline CSS Custom Properties (`--cf-accent-brand`, `--cf-bg-surface`, `--cf-radius`) on the widget wrapper so style changes preview instantaneously inside the Elementor canvas.
