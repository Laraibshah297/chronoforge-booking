# Autonomous Background Jobs & AI Agents Specification (AGENTS.md) — ChronoForge Booking

ChronoForge Booking includes built-in autonomous automation routines powered by **WordPress Cron (`CF_Notifications`)** and an **AI Conversational Booking Agent interface** exposed over REST and Model Context Protocol (MCP). Every automation operates at **$0 cost** without external paid orchestration servers.

---

## 1. Internal Autonomous Workers (Zero-Cost WP-Cron Agents)

### 1.1 Smart Waitlist Auto-Fill Agent
- **Trigger:** Fires immediately whenever an appointment is cancelled (`status -> 'cancelled'`) either via the Customer Self-Service Portal or the Admin Command Center.
- **Logic:**
  1. Queries `wp_cf_waitlist` for rows matching `service_id`, `desired_date = booking_date`, and `status = 'waiting'` ordered by `created_at ASC`.
  2. Sends an instant priority slot-opening notification email (and optional webhook) with a direct booking deep link pre-filled for that released time slot.
  3. Marks the waitlist record `status = 'notified'` so the business recovers lost revenue automatically without human intervention.

### 1.2 Appointment Reminder & No-Show Prevention Agent
- **Trigger:** Scheduled via `wp_schedule_event` (`chronoforge_hourly_cron`).
- **Logic:**
  1. Scans `wp_cf_appointments` for `status = 'confirmed'`, `reminder_sent = 0`, and `TIMESTAMP(booking_date, start_time)` within the next 24 hours.
  2. Dispatches a clean HTML reminder email containing:
     - Booking code & timezone-adjusted start time.
     - RFC 5545 `.ics` attachment.
     - 1-Click **Reschedule / Cancel Portal Link** (`?cf_manage_token=...`) so customers who cannot make it reschedule instead of becoming a costly no-show.
     - WhatsApp Click-to-Chat link for instant venue contact.
  3. Sets `reminder_sent = 1`.

### 1.3 Stale Pending-Payment Sweeper Agent
- **Trigger:** Runs hourly during `chronoforge_hourly_cron`.
- **Logic:** Releases abandoned `payment_status = 'pending'` online-checkout bookings older than the configurable timeout (default: 45 minutes) if the customer closed the Stripe/PayPal tab without completing payment, freeing the slot for paying customers.

---

## 2. Conversational AI Booking Concierge (`/wp-json/chronoforge/v1/ai/concierge`)

ChronoForge provides a natural-language intent endpoint `/wp-json/chronoforge/v1/ai/concierge` that parses user requests (e.g., *"What slots are open for an Executive Strategy Session tomorrow afternoon?"* or *"Do you have any discounts?"*) into structured live availability and catalog answers.

- **Zero API Key Required Mode (Deterministic Local NLP Matcher):** Works out of the box using keyword, service-name, date-expression (`today`, `tomorrow`, `monday`, `YYYY-MM-DD`), and time-of-day (`morning`, `afternoon`, `evening`) parsing against `CF_Availability`.
- **Optional LLM Enhanced Mode:** If the site owner optionally enters a free Gemini API key (`GEMINI_API_KEY`) in ChronoForge Settings, the endpoint uses tool-calling over the local catalog and slot engine.
