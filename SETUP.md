# Zero-Cost Setup & Deployment Guide (SETUP.md) — ChronoForge Booking

Everything required to develop, test, and run **ChronoForge Booking** in production is **100% free (\$0)**. No paid plugin licenses, no paid Composer gateways, and no paid SaaS accounts are required.

---

## 1. Free Local WordPress Development Environments (Pick One)

### Option A: LocalWP (Recommended for Windows / macOS / Linux — 100% Free)
1. Download and install [LocalWP](https://localwp.com/) (Free forever).
2. Click **Create a New Site** → Name it `chronoforge-test` → Choose **Preferred** (PHP 8.1+, MySQL 8.0, Nginx/Apache).
3. Copy or symlink this repository into your site's plugins folder:
   ```powershell
   # PowerShell (Run from anywhere)
   Copy-Item -Path "C:\Users\Haroon Traders\.gemini\antigravity\scratch\chronoforge-booking" `
             -Destination "$env:USERPROFILE\Local Sites\chronoforge-test\app\public\wp-content\plugins\chronoforge-booking" -Recurse -Force
   ```

### Option B: WordPress Playground (Zero Install — Runs in Browser or via `npx`)
You can launch a disposable WordPress instance with ChronoForge mounted immediately:
```powershell
npx @wp-playground/cli server --mount="C:\Users\Haroon Traders\.gemini\antigravity\scratch\chronoforge-booking:/wordpress/wp-content/plugins/chronoforge-booking"
```

### Option C: XAMPP / Laragon (Free Local Apache + MySQL)
Drop the `chronoforge-booking` folder inside `htdocs/wordpress/wp-content/plugins/` or `laragon/www/wordpress/wp-content/plugins/`.

---

## 2. Activating the Plugin & Demo Data

1. Log into WordPress Admin (`/wp-admin`).
2. Navigate to **Plugins → Installed Plugins** and click **Activate** on **ChronoForge Booking**.
3. Upon activation, `CF_DB::install()` automatically:
   - Creates all **14 relational database tables** (`wp_cf_*`).
   - Seeds **3 Categories**, **4 Services** (with buffer times & deposit options), **4 Service Extras**, **2 Locations**, **3 Staff Members** (with Monday–Saturday shift schedules), **2 Upcoming Workshops/Events**, and a **`WELCOME20`** coupon code (20% off).
4. Click **ChronoForge** in the left WordPress Admin menu to open the Command Center SPA.

---

## 3. Setting Up Elementor (100% Free Core Version)

ChronoForge works with the **Free version of Elementor** from WordPress.org (Elementor Pro is **not** required):
1. In WordPress Admin, go to **Plugins → Add New Plugin** → Search **Elementor** → Click **Install Now** & **Activate**.
2. Create a new page (**Pages → Add New**) and click **Edit with Elementor**.
3. In the left Elementor widget panel, scroll to the **ChronoForge Booking** category or search `ChronoForge`:
   - Drag **ChronoForge Booking Wizard** onto the canvas for the step-by-step appointment scheduler.
   - Drag **ChronoForge Service Catalog** onto the canvas for the filterable service cards grid.
   - Drag **ChronoForge Events Calendar** onto the canvas for multi-seat workshops and events.
4. Use the **Content** tab to pre-filter by Category, Service, Employee, or Location, and use the **Style** tab to customize the Brand Accent Color, Surface Color, Text Color, and Border Radius live!

---

## 4. Connecting Stripe and PayPal

ChronoForge sends customers to Stripe Checkout or PayPal to pay, then checks the result with Stripe/PayPal before confirming the booking. Payments go straight into your own accounts, with no add-on fees.

Before you start, create two pages and paste their URLs into **ChronoForge → Settings & Gateways → Booking Rules & Pages**:
- a **Manage Booking** page containing `[chronoforge_customer_portal]` (confirmation emails link here)
- a **Staff** page containing `[chronoforge_staff_portal]` (each staff member gets a private link to it from **Employees → Copy private link**)

### 4.1 Stripe
1. Create a free account at [dashboard.stripe.com](https://dashboard.stripe.com/register) and switch on **Test mode**.
2. **Developers → API keys**: copy the **Publishable key** (`pk_test_…`) and **Secret key** (`sk_test_…`).
3. **Developers → Webhooks → Add endpoint**:
   - Endpoint URL: shown in ChronoForge Settings, e.g. `https://your-site.com/wp-json/chronoforge/v1/webhooks/stripe`
   - Events: `checkout.session.completed`, `checkout.session.async_payment_succeeded`, `checkout.session.async_payment_failed`, `checkout.session.expired`, `charge.refunded`
   - Copy the endpoint's **Signing secret** (`whsec_…`).
4. In **ChronoForge → Settings & Gateways → Stripe**: turn on **Accept card payments with Stripe**, paste the three values, click **Save All Settings**, then **Test Stripe Connection**.
5. Book a test appointment on your booking page and pay with Stripe's test card `4242 4242 4242 4242` (any future date, any CVC). The booking should show **Confirmed** and appear in **Coupons & Payments** as `completed`.
6. To go live, repeat steps 2–4 with live-mode keys and a live-mode webhook.

### 4.2 PayPal
1. Log into [developer.paypal.com](https://developer.paypal.com/) → **Apps & Credentials** → **Sandbox** → **Create App**. Copy the **Client ID** and **Secret**.
2. In the app, under **Webhooks → Add Webhook**:
   - Webhook URL: shown in ChronoForge Settings, e.g. `https://your-site.com/wp-json/chronoforge/v1/webhooks/paypal`
   - Events: `CHECKOUT.ORDER.APPROVED`, `PAYMENT.CAPTURE.COMPLETED`, `PAYMENT.CAPTURE.DENIED`, `PAYMENT.CAPTURE.REFUNDED`
   - Copy the **Webhook ID**.
3. In **ChronoForge → Settings & Gateways → PayPal**: turn on **Accept PayPal payments**, choose **Sandbox**, paste the Client ID, Secret and Webhook ID, then **Save** and **Test PayPal Connection**.
4. Pay for a test booking with a sandbox *personal* account (**Testing Tools → Sandbox Accounts**).
5. To go live, create a Live app, switch the environment to **Live** and use the live credentials and live webhook ID.

### 4.3 Pay at venue and holds
- **Pay at Venue** lets customers book now and pay in person. Turn it off if you only want online payment.
- **Hold unpaid online bookings for** (default 30 minutes) is how long a slot stays reserved while the customer is paying. Unpaid holds are released automatically.
- Payments need HTTPS on a live site. Webhooks need the site to be reachable from the internet, so they will not arrive on `localhost`. Bookings still confirm when the customer returns from the gateway, and you can use the [Stripe CLI](https://docs.stripe.com/stripe-cli) (`stripe listen --forward-to …`) to test webhooks locally.

---

## 5. Shortcodes Reference (Works in Gutenberg, Classic Editor, Bricks, Divi & Elementor)

| Shortcode | Attributes | Description |
| :--- | :--- | :--- |
| `[chronoforge_booking]` | `service="1" category="2" employee="1" location="1" accent="#2563eb"` | Renders the Split-Pane Step-by-Step Booking Wizard |
| `[chronoforge_catalog]` | `category="all" columns="3" show_search="yes"` | Renders the Service Catalog Grid with instant drawer booking |
| `[chronoforge_events]` | `limit="6"` | Renders the Upcoming Events & Workshops Ticket Calendar |
| `[chronoforge_customer_portal]` | *(none)* | Customer Self-Service Portal (reschedule, cancel, `.ics` export) |
| `[chronoforge_staff_portal]` | *(none)* | Employee Front-End Portal (daily schedule, attendance, notes) |
