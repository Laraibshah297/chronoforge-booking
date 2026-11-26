# Design System & UI/UX Specification (DESIGN.md) — ChronoForge Booking

**Design Philosophy:** *"Swiss Precision Meets Tactile Calm"*  
**Inspirations:** Cal.com, Linear, Stripe Checkout, Raycast, Apple Human Interface Guidelines  
**Anti-Goals (Zero AI-Slop Policy):**
- **NO** glowing purple-to-cyan neon gradients (`linear-gradient(135deg, #667eea, #764ba2)` is strictly banned).
- **NO** excessive glassmorphism blur overlays or floating decorative 3D blobs.
- **NO** cluttered multi-row forms with misaligned inputs or generic Bootstrap alert boxes.
- **NO** jarring layout shifts when switching steps or loading time slots.

---

## 1. Visual Language & Design Principles

1. **Architectural Structure Over Decoration:** Interface hierarchy is established through crisp `1px solid` borders, intentional whitespace, subtle surface elevation, and tabular numerals (`font-variant-numeric: tabular-nums`) so prices, durations, and time slots align to the pixel.
2. **Progressive Disclosure with Live Context:** In the Booking Wizard, a persistent **Booking Summary Sidebar** updates in real time as the user selects a service, staff member, add-on extras, date/time slot, and coupon code—eliminating checkout anxiety.
3. **Elementor-Native Token Architecture:** Every color, radius, border, shadow, and font family on the front end is exposed as CSS Custom Properties (`--cf-*`), allowing Elementor widget controls to override them live in the editor canvas without `!important` stylesheet wars.

---

## 2. Color Palette & Surface Tokens

### 2.1 Public Booking UI (Light Mode Default + Custom Brand Themeable)

| Token | Hex / Value | Purpose |
| :--- | :--- | :--- |
| `--cf-bg-surface` | `#FFFFFF` | Primary card, wizard container, and slot pill background |
| `--cf-bg-subtle` | `#F8FAFC` | Sidebar summary background, inactive step bar, hover wells |
| `--cf-bg-muted` | `#F1F5F9` | Skeleton loader shimmer, disabled date cells, tag pills |
| `--cf-border` | `#E2E8F0` | Structural 1px hairlines, card dividers, input borders |
| `--cf-border-strong` | `#CBD5E1` | Hover input border and interactive slot border |
| `--cf-text-primary` | `#0F172A` | Headings, active time slots, prices, primary labels |
| `--cf-text-secondary` | `#475569` | Service descriptions, staff bios, summary metadata |
| `--cf-text-muted` | `#94A3B8` | Disabled dates, timezone sublabels, placeholders |
| `--cf-accent` | `#0F172A` | Primary action brand accent (Obsidian Slate by default; customizable in Elementor) |
| `--cf-accent-brand` | `#2563EB` | Interactive selection highlight (Royal Cobalt), active step ring, selected slot fill |
| `--cf-accent-soft` | `#EFF6FF` | Selected service card tint and active slot background |
| `--cf-success` | `#10B981` | Available dot indicator, confirmed badge, coupon applied |
| `--cf-warning` | `#F59E0B` | Deposit badge, "Only 2 spots left", waitlist notice |
| `--cf-danger` | `#EF4444` | Validation error, cancellation action, sold-out indicator |

### 2.2 Admin Command Center (`wp-admin` Dark-Sidebar + High-Contrast Workspace)
- **Navigation Rail:** `#0B0F19` deep obsidian rail with `#94A3B8` inactive items and `#FFFFFF` on `#1E293B` active pill indicator.
- **Workspace Canvas:** `#F8FAFC` background with `#FFFFFF` cards, `1px solid #E2E8F0` borders, and `0 1px 2px rgba(15, 23, 42, 0.04)` subtle elevation.

---

## 3. Typography & Numeric Precision

* **Primary UI Font Stack:** `'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif`
* **Monospace / Reference Tokens / Prices:** `'JetBrains Mono', 'SFMono-Regular', Consolas, monospace`
* **Typographic Scale:**
  - **Wizard Step Title:** `1.25rem` (`20px`), weight `600`, letter-spacing `-0.02em`, line-height `1.3`.
  - **Service Card Title:** `1.0rem` (`16px`), weight `600`, letter-spacing `-0.01em`.
  - **Body & Descriptions:** `0.875rem` (`14px`), weight `400`, line-height `1.5`, color `--cf-text-secondary`.
  - **Time Slot Pill & Price Tag:** `0.875rem` (`14px`), weight `600`, `font-variant-numeric: tabular-nums`.
  - **Micro Labels / Badges:** `0.75rem` (`12px`), weight `600`, uppercase letter-spacing `0.04em`.

---

## 4. Layout Architecture & Component Specs

### 4.1 Split-Pane Booking Wizard (`max-width: 980px`)
```
+-----------------------------------------------------------------------+
|  [1. Service]  --->  [2. Extras]  --->  [3. Date & Time]  ---> [4. Pay]|
+-----------------------------------------------+-----------------------+
|                                               |  BOOKING SUMMARY      |
|  Select a Service                             |  -------------------  |
|  [ All ] [ Consultations ] [ Wellness ]       |  Service:             |
|                                               |  Executive Strategy   |
|  +-----------------------------------------+  |  Duration: 60 min     |
|  | (o) Executive Strategy Session   $150   |  |  Staff: Sarah Jenkins |
|  |     60 mins • Deposit $45 available     |  |  Date: Nov 28, 2026   |
|  +-----------------------------------------+  |  Time: 10:30 AM       |
|  +-----------------------------------------+  |  Extras: +$25         |
|  | ( ) Deep Audit & Roadmap         $280   |  |  -------------------  |
|  |     90 mins • Includes PDF Deliverable  |  |  Total:       $175.00 |
|  +-----------------------------------------+  |  Due Now:      $52.50 |
|                                               |                       |
|  Staff Member: [ Any Available Staff   v ]    |  [ Continue -> ]      |
+-----------------------------------------------+-----------------------+
```

### 4.2 Interactive Calendar & Time-Slot Matrix
- **Month Grid:** 7-column CSS Grid (`grid-template-columns: repeat(7, 1fr)`). Dates with open slots display a subtle `4px` emerald availability dot below the date number. Past or closed dates are muted with `cursor: not-allowed`.
- **Time-Slot Grouping:** Instead of an overwhelming wall of 40 buttons, slots are grouped cleanly into **Morning (AM)**, **Afternoon (12–5 PM)**, and **Evening (5 PM+)** sections in a 3-column responsive grid.
- **Timezone Bar:** Displays detected user timezone (`🌐 Auto-detected: Asia/Karachi (GMT+5)`) directly above the time slots so cross-border clients never book the wrong hour.

### 4.3 Payment Gateway Selector (Stripe & PayPal Cards)
- Radio cards with crisp SVG brand badges for **Credit / Debit Card (Stripe)**, **PayPal Express Checkout**, and **Pay at Venue / Cash**.
- When a service supports deposits, a segmented toggle allows the customer to choose between **Pay Deposit Now (e.g., 30%)** or **Pay Full Amount**.

---

## 5. Motion, Micro-Interactions & Responsiveness

* **Step Transitions:** `160ms cubic-bezier(0.16, 1, 0.3, 1)` opacity + `translateY(4px)` transition.
* **Mobile Breakpoint (`< 768px`):** The split-pane wizard collapses into a single-column vertical flow with a sticky bottom summary bar displaying total price and the primary `Continue` CTA button.
* **Touch Targets:** Minimum `44px × 44px` hit areas on calendar days, slot pills, and quantity steppers (`-` / `+`).
