# Model Context Protocol (MCP) & AI Agent Integration (MCP.md) — ChronoForge Booking

ChronoForge Booking is the first WordPress booking plugin designed from day one to be **AI-Agent & MCP (Model Context Protocol) Ready**. AI assistants (Claude Desktop, Cursor, Antigravity, n8n AI Agents, or custom WhatsApp/Voice receptionists) can query live availability, book appointments, reschedule customers, and inspect store KPIs through ChronoForge's structured REST endpoints.

---

## 1. MCP Architecture Overview

```mermaid
sequenceDiagram
    participant User as End User / Voice / Chat
    participant Agent as MCP Client (Claude / Antigravity / n8n)
    participant WP as ChronoForge REST API (/wp-json/chronoforge/v1)
    participant Engine as CF_Availability & CF_DB

    User->>Agent: "Book an Executive Strategy Session with Dr. Sarah this Saturday at 10 AM"
    Agent->>WP: GET /catalog (Discover service_id & employee_id)
    WP-->>Agent: Returns services & employees JSON
    Agent->>WP: GET /slots?service_id=1&employee_id=1&date=2026-11-28
    WP->>Engine: Compute shift, buffer & conflict matrix
    Engine-->>WP: Available slots including 10:00 AM
    WP-->>Agent: Confirms 10:00 AM is available
    Agent->>WP: POST /bookings (service_id=1, employee_id=1, date=2026-11-28, start_time=10:00, customer={...})
    WP-->>Agent: Booking confirmed (Code: CF-902411, Manage Link, Payment URL)
    Agent-->>User: "Confirmed! Your booking code is CF-902411 for Saturday at 10:00 AM."
```

---

## 2. ChronoForge MCP Tool Schema Definitions

Any MCP server or OpenAI/Gemini tool-calling agent can bind directly to ChronoForge using the following tool definitions:

### Tool 1: `chronoforge_list_catalog`
- **Description:** Lists all active bookable services, categories, durations, prices, deposit rules, extras, locations, and staff members.
- **HTTP Mapping:** `GET /wp-json/chronoforge/v1/catalog`
- **Parameters:** None.

### Tool 2: `chronoforge_check_availability`
- **Description:** Returns available time slots for a specific service and date (`YYYY-MM-DD`), optionally filtered by employee and add-on extras.
- **HTTP Mapping:** `GET /wp-json/chronoforge/v1/slots`
- **Parameters:**
  ```json
  {
    "type": "object",
    "properties": {
      "service_id": { "type": "integer", "description": "ID of the service from catalog" },
      "date": { "type": "string", "description": "Date in YYYY-MM-DD format" },
      "employee_id": { "type": "integer", "description": "Optional employee ID (0 for any available)" }
    },
    "required": ["service_id", "date"]
  }
  ```

### Tool 3: `chronoforge_create_booking`
- **Description:** Books an appointment slot for a customer and returns the booking code, `.ics` data, and Stripe/PayPal payment URL if applicable.
- **HTTP Mapping:** `POST /wp-json/chronoforge/v1/bookings`
- **Parameters:**
  ```json
  {
    "type": "object",
    "properties": {
      "service_id": { "type": "integer" },
      "employee_id": { "type": "integer" },
      "booking_date": { "type": "string", "description": "YYYY-MM-DD" },
      "start_time": { "type": "string", "description": "HH:MM (24-hour format)" },
      "payment_method": { "type": "string", "enum": ["onsite", "stripe", "paypal"] },
      "pay_mode": { "type": "string", "enum": ["full", "deposit"] },
      "coupon_code": { "type": "string" },
      "customer": {
        "type": "object",
        "properties": {
          "first_name": { "type": "string" },
          "last_name": { "type": "string" },
          "email": { "type": "string" },
          "phone": { "type": "string" }
        },
        "required": ["first_name", "email"]
      }
    },
    "required": ["service_id", "booking_date", "start_time", "customer"]
  }
  ```

### Tool 4: `chronoforge_manage_customer_booking`
- **Description:** Reschedules or cancels an existing appointment using the customer's booking code and email or magic manage token.
- **HTTP Mapping:** `POST /wp-json/chronoforge/v1/portal/customer/action`

---

## 3. Built-In Conversational Concierge Endpoint

ChronoForge also exposes a ready-to-use natural-language endpoint:
- **Endpoint:** `POST /wp-json/chronoforge/v1/ai/concierge`
- **Body:** `{ "message": "What services and discounts do you have available tomorrow?" }`
- **Response:** Returns natural-language guidance paired with structured slot and service cards.
