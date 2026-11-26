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
   - Creates all **13 relational database tables** (`wp_cf_*`).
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

## 4. Setting Up Free Stripe & PayPal Sandbox/Live Gateways

ChronoForge talks directly to Stripe and PayPal REST APIs using native WordPress HTTP requests (`wp_remote_post`), so you pay **$0 in plugin add-on fees**.

### 4.1 Stripe Setup (Free Account)
1. Create a free account at [dashboard.stripe.com](https://dashboard.stripe.com/register).
2. Toggle **Test Mode** on in the top right of the Stripe Dashboard.
3. Go to **Developers → API Keys** and copy:
   - **Publishable Key:** `pk_test_...`
   - **Secret Key:** `sk_test_...`
4. Optional (for live webhook confirmation): Go to **Developers → Webhooks → Add Endpoint**:
   - **Endpoint URL:** `https://your-site.com/wp-json/chronoforge/v1/webhooks/stripe`
   - **Events:** `checkout.session.completed`, `payment_intent.succeeded`
   - Copy the **Signing Secret** (`whsec_...`).
5. Paste these keys into **WP Admin → ChronoForge → Settings → Payment Gateways (Stripe)** and click **Save Settings**.

### 4.2 PayPal Setup (Free Developer Sandbox / Live Account)
1. Log into [developer.paypal.com](https://developer.paypal.com/) with your free PayPal account.
2. Navigate to **Apps & Credentials** → Toggle **Sandbox** (or **Live**) → Click **Create App**.
3. Copy your **Client ID** and **Secret Key 1**.
4. In **WP Admin → ChronoForge → Settings → Payment Gateways (PayPal)**:
   - Enable PayPal, choose `Sandbox` or `Live` mode, paste your **Client ID** and **Client Secret**, and click **Save Settings**.

---

## 5. Shortcodes Reference (Works in Gutenberg, Classic Editor, Bricks, Divi & Elementor)

| Shortcode | Attributes | Description |
| :--- | :--- | :--- |
| `[chronoforge_booking]` | `service="1" category="2" employee="1" location="1" accent="#2563eb"` | Renders the Split-Pane Step-by-Step Booking Wizard |
| `[chronoforge_catalog]` | `category="all" columns="3" show_search="yes"` | Renders the Service Catalog Grid with instant drawer booking |
| `[chronoforge_events]` | `limit="6"` | Renders the Upcoming Events & Workshops Ticket Calendar |
| `[chronoforge_customer_portal]` | *(none)* | Customer Self-Service Portal (reschedule, cancel, `.ics` export) |
| `[chronoforge_staff_portal]` | *(none)* | Employee Front-End Portal (daily schedule, attendance, notes) |
