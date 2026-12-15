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
3. Activation creates the plugin's database tables (`wp_cf_*`), one default location, and the **Booking Manager** role. It adds **no sample data**, so a client's live site starts clean.
4. Click **ChronoForge** in the admin menu. While the site has no services, staff or bookings, the dashboard shows a **Getting started** card with **Load demo data**: 3 categories, 4 services with extras, 3 staff members with schedules, 2 events and a `WELCOME20` coupon. Delete them before going live.
5. Set up your real data:
   - **Services**: name, duration, price, buffers, deposit, capacity.
   - **Employees → Edit schedule**: hours and breaks for each day, which services the person does, and their time off.
   - **Employees → Company holidays & closures**: days nobody can be booked (tick *Repeat every year* for fixed public holidays).
   - **Settings → Booking rules**: *Minimum notice* (default 30 minutes) and *How far ahead customers can book* (default 90 days).
6. To let a colleague run bookings without being an administrator, give them the **Booking Manager** role under **Users**. They can't see Settings or payment keys.

---

## 3. Setting Up Elementor (Free Version Is Enough)

ChronoForge works with the **free Elementor** from WordPress.org; Elementor Pro is not required.
1. Install and activate **Elementor** (**Plugins → Add New Plugin**).
2. Edit a page with Elementor and search the widget panel for `ChronoForge`, or open the **ChronoForge Booking** category:

   | Widget | Use it for |
   | :--- | :--- |
   | **Booking Form** | The step-by-step booking wizard. Optionally lock it to one service, category, staff member or location. |
   | **Service Catalog** | Service cards with prices; "Schedule" opens the booking form under the grid. Responsive columns, optional search. |
   | **Events & Classes** | Upcoming multi-seat events with ticket booking. |
   | **Book Now Button** | A button that opens the booking form in a popup (optionally preset to a service or staff member), or links to a page. |
   | **Team Members** | Staff cards with photo, title, bio, services and a "Book with …" button that opens the popup for that person. |
   | **Customer Panel** | Customers find their booking to reschedule, cancel or pay. |
   | **Employee Panel** | Each staff member's agenda from their private link. |

3. **Content** tab: services, categories, staff and locations are dropdowns of your own data.
4. **Style** tab: brand colour, text, backgrounds, borders, typography for body and headings, corner radius, padding, card border and shadow, and button colours (normal and hover), typography, padding and radius. Hover and light shades follow the brand colour automatically.
5. Widgets also work inside **Elementor popups** and update live in the editor.

The site-wide brand colour is in **ChronoForge → Settings → Brand accent color**; a widget's own colour overrides it.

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

### 4.3 Bank transfer, pay at venue and holds
- **Bank transfer**: turn it on in **Settings → Bank transfer**, set the name customers see (e.g. "Bank transfer / JazzCash") and your account details. Customers who choose it get a confirmed booking, and the instructions, with the amount and their booking code as the reference, on the receipt and in the confirmation email. When the money arrives, open the booking and click **Mark paid**. Bank transfer is only offered once the instructions are filled in.
- **Pay at Venue** lets customers book now and pay in person. Turn it off if you only want online payment.
- **Hold unpaid online bookings for** (default 30 minutes) is how long a slot stays reserved while the customer is paying. Unpaid holds are released automatically.
- Payments need HTTPS on a live site. Webhooks need the site to be reachable from the internet, so they will not arrive on `localhost`. Bookings still confirm when the customer returns from the gateway, and you can use the [Stripe CLI](https://docs.stripe.com/stripe-cli) (`stripe listen --forward-to …`) to test webhooks locally.

---

## 5. Shortcodes Reference (Works in Gutenberg, Classic Editor, Bricks, Divi & Elementor)

| Shortcode | Attributes | Description |
| :--- | :--- | :--- |
| `[chronoforge_booking]` | `service="1" category="2" employee="1" location="1" title="…" show_sidebar="yes" accent="#2563eb" surface="#ffffff" radius="16px"` | Booking form. A preset `service` or `employee` locks the form to that choice. |
| `[chronoforge_catalog]` | `category="2" columns="3" show_search="yes" accent="…"` | Service catalog; `columns` 1–4 (fewer on tablets and phones). |
| `[chronoforge_events]` | `limit="6" accent="…"` | Upcoming events and classes. |
| `[chronoforge_button]` | `text="Book now" service="1" employee="2" category="3" location="1" align="center" accent="…"` or `url="https://…" new_tab="yes"` | Book Now button. Opens the booking form in a popup; with `url` it links to that page instead. |
| `[chronoforge_team]` | `service="1" ids="1,3" columns="3" show_bio="yes" show_services="yes" show_button="yes" button_text="Book with %s"` | Team cards; `%s` in the button text becomes the first name. |
| `[chronoforge_customer_portal]` | `accent="…"` | Customer panel (reschedule, cancel, pay, `.ics`). |
| `[chronoforge_staff_portal]` | `accent="…"` | Employee panel (agenda, check-in, notes). |
