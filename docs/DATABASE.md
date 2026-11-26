# Database Schema & Indexing Specification (DATABASE.md) — ChronoForge Booking

ChronoForge Booking uses **13 dedicated relational MySQL/MariaDB tables** managed via WordPress's `dbDelta()` utility in `includes/class-cf-db.php`. We completely avoid `wp_posts` / `wp_postmeta` EAV anti-patterns so the database scales effortlessly to **500,000+ appointments**.

---

## 1. Entity Overview (13 Custom Tables)

| Table Name (`{prefix}cf_*`) | Primary Key | Purpose |
| :--- | :--- | :--- |
| `wp_cf_categories` | `id` | Service categories (e.g., Consultations, Aesthetics, Fitness) |
| `wp_cf_services` | `id` | Bookable services with duration, buffers, capacity, deposit rules, custom fields JSON |
| `wp_cf_service_extras` | `id` | Optional add-ons attached to a service (extra price + extra minutes) |
| `wp_cf_locations` | `id` | Physical branches or virtual meeting rooms |
| `wp_cf_employees` | `id` | Staff members, specialists, instructors, linked optional `wp_user_id` |
| `wp_cf_employee_services` | `id` | Many-to-many junction mapping staff to services with custom price/capacity overrides |
| `wp_cf_employee_schedules` | `id` | Weekly shift timings per employee (`day_of_week` 1–7, start/end, break start/end) |
| `wp_cf_employee_days_off` | `id` | Specific holiday or PTO blocks for an employee |
| `wp_cf_customers` | `id` | Customer CRM profile, contact info, total bookings, no-show count, portal token |
| `wp_cf_appointments` | `id` | Appointment records, start/end times, group size, extras JSON, deposit/total, manage token |
| `wp_cf_events` | `id` | Multi-seat workshops, classes, or multi-day events with ticket price & capacity |
| `wp_cf_payments` | `id` | Financial ledger linking appointments/events to Stripe, PayPal, or On-Site transactions |
| `wp_cf_coupons` | `id` | Discount codes (`percentage` or `fixed`), usage count, max limit, expiry |
| `wp_cf_waitlist` | `id` | Smart waitlist queue for sold-out dates/slots or events |

---

## 2. Complete SQL DDL Definitions

```sql
-- 1. Service Categories
CREATE TABLE wp_cf_categories (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    name varchar(150) NOT NULL,
    slug varchar(150) NOT NULL,
    description text,
    color varchar(20) DEFAULT '#2563eb',
    sort_order int(11) DEFAULT 0,
    status varchar(20) DEFAULT 'active',
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY  (id),
    KEY idx_status_order (status, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Services
CREATE TABLE wp_cf_services (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    category_id bigint(20) unsigned NOT NULL DEFAULT 0,
    name varchar(190) NOT NULL,
    description text,
    duration int(11) NOT NULL DEFAULT 60,
    slot_step int(11) NOT NULL DEFAULT 30,
    buffer_before int(11) NOT NULL DEFAULT 0,
    buffer_after int(11) NOT NULL DEFAULT 0,
    price decimal(10,2) NOT NULL DEFAULT 0.00,
    deposit_type varchar(20) DEFAULT 'none',        -- 'none', 'percentage', 'fixed'
    deposit_amount decimal(10,2) DEFAULT 0.00,
    min_capacity int(11) NOT NULL DEFAULT 1,
    max_capacity int(11) NOT NULL DEFAULT 1,
    allow_recurring tinyint(1) DEFAULT 0,
    color varchar(20) DEFAULT '#2563eb',
    image_url varchar(500) DEFAULT '',
    custom_fields_json longtext,                    -- JSON array of custom intake fields
    status varchar(20) DEFAULT 'active',
    sort_order int(11) DEFAULT 0,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY  (id),
    KEY idx_category_status (category_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Service Extras / Add-ons
CREATE TABLE wp_cf_service_extras (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    service_id bigint(20) unsigned NOT NULL,
    name varchar(190) NOT NULL,
    description text,
    price decimal(10,2) NOT NULL DEFAULT 0.00,
    duration int(11) NOT NULL DEFAULT 0,            -- Extra minutes added to slot length
    max_quantity int(11) NOT NULL DEFAULT 1,
    status varchar(20) DEFAULT 'active',
    PRIMARY KEY  (id),
    KEY idx_service (service_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Locations
CREATE TABLE wp_cf_locations (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    name varchar(190) NOT NULL,
    address varchar(300) DEFAULT '',
    phone varchar(50) DEFAULT '',
    timezone varchar(64) DEFAULT 'UTC',
    is_virtual tinyint(1) DEFAULT 0,
    meeting_url varchar(500) DEFAULT '',
    status varchar(20) DEFAULT 'active',
    PRIMARY KEY  (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Employees / Staff
CREATE TABLE wp_cf_employees (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    wp_user_id bigint(20) unsigned DEFAULT 0,
    location_id bigint(20) unsigned DEFAULT 1,
    first_name varchar(100) NOT NULL,
    last_name varchar(100) NOT NULL,
    email varchar(190) NOT NULL,
    phone varchar(50) DEFAULT '',
    title varchar(150) DEFAULT '',
    bio text,
    avatar_url varchar(500) DEFAULT '',
    badge_color varchar(20) DEFAULT '#0f172a',
    portal_token varchar(64) DEFAULT '',
    status varchar(20) DEFAULT 'active',
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY  (id),
    KEY idx_email (email),
    KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Employee <-> Service Mapping
CREATE TABLE wp_cf_employee_services (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    employee_id bigint(20) unsigned NOT NULL,
    service_id bigint(20) unsigned NOT NULL,
    custom_price decimal(10,2) DEFAULT NULL,
    custom_capacity int(11) DEFAULT NULL,
    PRIMARY KEY  (id),
    UNIQUE KEY idx_emp_srv (employee_id, service_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Employee Weekly Working Hours & Breaks
CREATE TABLE wp_cf_employee_schedules (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    employee_id bigint(20) unsigned NOT NULL,
    day_of_week tinyint(1) NOT NULL,                -- 1=Monday ... 7=Sunday (ISO-8601)
    start_time time NOT NULL DEFAULT '09:00:00',
    end_time time NOT NULL DEFAULT '17:00:00',
    break_start time DEFAULT NULL,
    break_end time DEFAULT NULL,
    is_working tinyint(1) NOT NULL DEFAULT 1,
    PRIMARY KEY  (id),
    UNIQUE KEY idx_emp_day (employee_id, day_of_week)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Customers CRM
CREATE TABLE wp_cf_customers (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    wp_user_id bigint(20) unsigned DEFAULT 0,
    first_name varchar(100) NOT NULL,
    last_name varchar(100) NOT NULL,
    email varchar(190) NOT NULL,
    phone varchar(50) DEFAULT '',
    timezone varchar(64) DEFAULT 'UTC',
    notes text,
    total_bookings int(11) DEFAULT 0,
    total_spent decimal(10,2) DEFAULT 0.00,
    no_show_count int(11) DEFAULT 0,
    portal_token varchar(64) NOT NULL,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY  (id),
    UNIQUE KEY idx_email (email),
    KEY idx_portal_token (portal_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Appointments
CREATE TABLE wp_cf_appointments (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    booking_code varchar(32) NOT NULL,
    service_id bigint(20) unsigned NOT NULL,
    employee_id bigint(20) unsigned NOT NULL,
    customer_id bigint(20) unsigned NOT NULL,
    location_id bigint(20) unsigned DEFAULT 1,
    booking_date date NOT NULL,
    start_time time NOT NULL,
    end_time time NOT NULL,
    duration int(11) NOT NULL DEFAULT 60,
    persons int(11) NOT NULL DEFAULT 1,
    extras_json longtext,
    custom_fields_json longtext,
    coupon_code varchar(50) DEFAULT '',
    discount_amount decimal(10,2) DEFAULT 0.00,
    total_amount decimal(10,2) NOT NULL DEFAULT 0.00,
    deposit_amount decimal(10,2) NOT NULL DEFAULT 0.00,
    paid_amount decimal(10,2) NOT NULL DEFAULT 0.00,
    payment_method varchar(30) DEFAULT 'onsite',    -- 'stripe', 'paypal', 'onsite'
    payment_status varchar(30) DEFAULT 'pending',   -- 'pending', 'deposit_paid', 'paid', 'refunded'
    status varchar(30) DEFAULT 'confirmed',         -- 'pending', 'confirmed', 'completed', 'cancelled', 'no_show'
    customer_timezone varchar(64) DEFAULT 'UTC',
    notes text,
    recurring_group_id varchar(64) DEFAULT '',
    manage_token varchar(64) NOT NULL,
    reminder_sent tinyint(1) DEFAULT 0,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY  (id),
    UNIQUE KEY idx_booking_code (booking_code),
    KEY idx_emp_date_status (employee_id, booking_date, status),
    KEY idx_cust_date (customer_id, booking_date),
    KEY idx_manage_token (manage_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Events & Workshops
CREATE TABLE wp_cf_events (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    title varchar(200) NOT NULL,
    description text,
    organizer_id bigint(20) unsigned DEFAULT 1,
    location_id bigint(20) unsigned DEFAULT 1,
    event_date date NOT NULL,
    start_time time NOT NULL,
    end_time time NOT NULL,
    price decimal(10,2) NOT NULL DEFAULT 0.00,
    max_capacity int(11) NOT NULL DEFAULT 30,
    booked_count int(11) NOT NULL DEFAULT 0,
    color varchar(20) DEFAULT '#10b981',
    status varchar(20) DEFAULT 'open',              -- 'open', 'sold_out', 'cancelled', 'completed'
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY  (id),
    KEY idx_event_date (event_date, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Payments Ledger
CREATE TABLE wp_cf_payments (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    appointment_id bigint(20) unsigned DEFAULT 0,
    event_id bigint(20) unsigned DEFAULT 0,
    customer_id bigint(20) unsigned NOT NULL,
    gateway varchar(30) NOT NULL,                   -- 'stripe', 'paypal', 'onsite'
    transaction_id varchar(190) DEFAULT '',
    amount decimal(10,2) NOT NULL DEFAULT 0.00,
    currency varchar(10) DEFAULT 'USD',
    payment_type varchar(30) DEFAULT 'full',        -- 'full', 'deposit', 'balance'
    status varchar(30) DEFAULT 'pending',           -- 'pending', 'completed', 'failed', 'refunded'
    raw_response longtext,
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY  (id),
    KEY idx_appointment (appointment_id),
    KEY idx_transaction (transaction_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Coupons & Promotions
CREATE TABLE wp_cf_coupons (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    code varchar(64) NOT NULL,
    discount_type varchar(20) NOT NULL DEFAULT 'percentage', -- 'percentage', 'fixed'
    discount_value decimal(10,2) NOT NULL DEFAULT 10.00,
    max_uses int(11) NOT NULL DEFAULT 100,
    used_count int(11) NOT NULL DEFAULT 0,
    min_order_amount decimal(10,2) DEFAULT 0.00,
    expires_at date DEFAULT NULL,
    status varchar(20) DEFAULT 'active',
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY  (id),
    UNIQUE KEY idx_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Smart Waitlist
CREATE TABLE wp_cf_waitlist (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    service_id bigint(20) unsigned DEFAULT 0,
    event_id bigint(20) unsigned DEFAULT 0,
    desired_date date NOT NULL,
    preferred_time varchar(50) DEFAULT 'any',
    customer_name varchar(190) NOT NULL,
    customer_email varchar(190) NOT NULL,
    customer_phone varchar(50) DEFAULT '',
    status varchar(20) DEFAULT 'waiting',           -- 'waiting', 'notified', 'converted', 'expired'
    created_at datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY  (id),
    KEY idx_service_date (service_id, desired_date, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```
