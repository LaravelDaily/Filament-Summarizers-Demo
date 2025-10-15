# Project: ArtisanHub — Multi-Vendor Marketplace Admin

Here's the official Filament 4 documentation of Table Summarizers. https://filamentphp.com/docs/4.x/tables/summaries 

The goal of this demo project is to create a demo project showing those examples on video, but with a project different from the official docs examples, different Eloquent models and use cases.

# Project Description

A small marketplace where independent vendors list products, customers place orders, and the platform takes a fee. The admin uses Filament to monitor revenue, fulfillment, inventory, payouts, support SLAs, and coupon performance. The goal is to demonstrate **practical Table Summaries** in contexts people actually build.

## Core Objectives (what to show on video)

1. Numeric totals (sum, avg, min, max), currency formatting.
2. Counts and percentages (e.g., % fulfilled, % in-stock).
3. Boolean summaries (e.g., how many urgent tickets).
4. Relationship-aware and filter-aware summaries (summaries update when filters/search change).
5. Per-page vs entire-query summaries (toggle to demonstrate).
6. Custom computed summaries (e.g., Net Revenue = Gross – Fees – Refunds; SLA compliance rate).
7. Conditional styling/labels on summaries (emphasize “at a glance” insights).
8. “Partial data” edge cases (empty tables, zero totals, mixed nulls) to prove robustness.

---

## Data Model (Laravel Eloquent)

### Users

* `id`, `name`, `email`, `role` enum: `admin`, `vendor`, `customer`
* Timestamps

### Vendors

* `id`, `user_id` (owner), `display_name`, `status` enum: `active`, `paused`, `banned`
* `onboarding_completed_at` nullable
* Timestamps

### Categories

* `id`, `name`, `slug`
* Timestamps

### Products

* `id`, `vendor_id`, `category_id`, `name`, `sku`
* `price_cents` integer
* `cost_cents` integer
* `stock` integer
* `is_active` boolean
* `rating` decimal(3,2) nullable (1.00–5.00)
* Timestamps

### Coupons

* `id`, `code`, `description` nullable
* `discount_percent` integer (0–100)
* `is_active` boolean
* `max_redemptions` integer nullable
* `expires_at` nullable
* Timestamps

### Orders

* `id`, `customer_id`, `vendor_id`
* `status` enum: `pending`, `paid`, `fulfilled`, `refunded`, `cancelled`
* `subtotal_cents` integer
* `discount_cents` integer default 0
* `platform_fee_cents` integer
* `tax_cents` integer
* `shipping_cents` integer
* `total_cents` integer (derived in code but stored for realism)
* `coupon_id` nullable
* `paid_at` nullable, `fulfilled_at` nullable, `refunded_at` nullable
* Timestamps

### OrderItems

* `id`, `order_id`, `product_id`
* `unit_price_cents` integer
* `quantity` integer
* `line_total_cents` integer
* Timestamps

### Payouts

* `id`, `vendor_id`
* `period_start_date`, `period_end_date`
* `gross_sales_cents` integer
* `platform_fees_cents` integer
* `refunds_cents` integer
* `net_payout_cents` integer
* `status` enum: `pending`, `in_transit`, `paid`, `failed`
* Timestamps

### Tickets (Support)

* `id`, `order_id` nullable, `vendor_id` nullable
* `priority` enum: `low`, `normal`, `high`, `urgent`
* `status` enum: `open`, `awaiting_customer`, `resolved`, `closed`
* `opened_at`, `first_response_at` nullable, `resolved_at` nullable
* Timestamps

---

## Seeders & Factories

* Generate:

  * 1 admin, ~10 vendors (mixed statuses), ~200 customers.
  * ~300 products across ~8 categories; random `stock`, `price_cents`, `cost_cents`, `rating`.
  * ~1,500 orders spread over 90 days with realistic distributions of status; ~3 items/order avg.
  * ~6 coupons (some expired, some capped).
  * Payouts per vendor per biweekly period covering last 3 months with coherent numbers.
  * ~200 tickets with varied priorities/statuses and realistic time deltas for SLA demos.
* Ensure edge cases:

  * Vendors with zero sales.
  * Products with null ratings.
  * Orders with refunds and cancellations.
  * Empty current payout period for at least one vendor.

---

## Filament Resources & Tables (with Summaries)

> Notes:
>
> * Use currency helpers for `_cents` fields (format as €, $, etc.; pick one and stick to it).
> * For each table, include filters and global search so the **summaries visibly react**.

### 1) OrdersResource (main stage for money metrics)

**Columns**

* `id`, `status` (badge), `customer.name`, `vendor.display_name`
* `paid_at` (date), `fulfilled_at` (date)
* `subtotal_cents` (money), `discount_cents` (money)
* `platform_fee_cents` (money), `tax_cents` (money), `shipping_cents` (money), `total_cents` (money)
* `coupon.code` nullable badge

**Filters**

* Status (multi-select), Date range (paid_at), Vendor, Coupon, “Refunded only”

**Summaries**

* `Sum(total_cents)` → **Gross Revenue**
* `Sum(platform_fee_cents)` → **Platform Fees**
* `Sum(discount_cents)` → **Discounts Given**
* `Sum(tax_cents)` and `Sum(shipping_cents)`
* `Avg(total_cents)` → **Avg Order Value**
* `Min(total_cents)`, `Max(total_cents)`
* `Count()` → **Orders**
* **Custom:** `Net Revenue = Sum(total_cents) - Sum(platform_fee_cents) - Sum(discount_cents) - Sum(refund_amounts)`

  * If refunds aren’t stored line-by-line, use `status = refunded` with `total_cents` as proxy or add `refund_cents` column for accuracy.
* **Custom % Fulfilled:** `fulfilled_count / paid_count * 100` (show as percentage; guard divide-by-zero)
* **Per-page toggle:** Demonstrate per-page vs full-query summaries (e.g., a small switch in the UI or two summary rows labeled accordingly).
* **Conditional styling:** If Net Revenue < 0 (after filters), render the summary in a danger tone.

### 2) ProductsResource (inventory & margins)

**Columns**

* `name`, `vendor.display_name`, `category.name`
* `price_cents` (money), `cost_cents` (money)
* `stock`, `is_active` (boolean), `rating` (stars)
* Computed “Gross Margin %” = `(price - cost) / price * 100` (hidden on xs)

**Filters**

* Category, Vendor, Active only, Low stock (< 10), Unrated (rating null)

**Summaries**

* `Sum(stock)` → **Units In Stock**
* `Avg(price_cents)`, `Min(price_cents)`, `Max(price_cents)`
* **Custom % In-Stock Active:** `active_in_stock / active_products * 100`
* **Custom Avg Margin %:** Weighted by price or simple avg—pick one; label accordingly.
* `Count()` → **Products Listed**

### 3) VendorsResource (portfolio health)

**Columns**

* `display_name`, `status`, `onboarding_completed_at` (badge “Ready” / “Incomplete”)
* **Related Sales:** eager aggregate for last 30 days (computed accessor or view)
* **Payout status:** last payout’s `status`

**Filters**

* Status, Onboarding Completed, Has Sales Past 30 Days

**Summaries**

* `Count()` → **Vendors**
* **Custom % Active Vendors:** `active / total * 100`
* **Custom Sales Last 30d (Sum)** across relationship (use subquery or cached aggregate): shows relationship-aware summary.

### 4) PayoutsResource (period accounting)

**Columns**

* `vendor.display_name`, `period_start_date` → `period_end_date`
* `gross_sales_cents`, `platform_fees_cents`, `refunds_cents`, `net_payout_cents` (money)
* `status`

**Filters**

* Period date range, Status, Vendor

**Summaries**

* `Sum(gross_sales_cents)` → **Gross Sales (Period)**
* `Sum(platform_fees_cents)`, `Sum(refunds_cents)`
* `Sum(net_payout_cents)` → **Total Payouts**
* `Avg(net_payout_cents)` → **Avg Payout**
* `Count()` → **Payout Records**

### 5) TicketsResource (support & SLA)

**Columns**

* `priority` (badge with color), `status`
* `opened_at`, `first_response_at`, `resolved_at`
* `vendor.display_name` nullable, `order_id` nullable

**Derived/Accessors**

* `first_response_mins` (diff in minutes)
* `resolution_hours` (diff in hours)

**Filters**

* Priority, Status, “Breached SLA” (first_response_mins > 60 or resolution_hours > 72), Vendor

**Summaries**

* `Count()` → **Tickets**
* **Boolean/Count by Priority:** Show counts per priority using multiple `Count` summaries with `->query()` scopes.
* **Custom SLA Compliance %:**

  * First-response: `% within 60 minutes` = `count(first_response_mins <= 60) / count(open)`
  * Resolution: `% within 72 hours` = `count(resolution_hours <= 72) / count(closed/resolved)`
* **Avg First Response (mins)**, **Avg Resolution (hours)** (exclude nulls).
* **Conditional styling:** If SLA < 80%, show warning color.

### 6) CouponsResource (marketing efficacy)

**Columns**

* `code` (badge), `discount_percent`, `is_active`, `max_redemptions`, `expires_at`
* Computed: `redemptions_count` (relation to orders)

**Filters**

* Active, Expired, Near Expiry (<= 7 days), Low Remaining Redemptions

**Summaries**

* `Count()` → **Coupons**
* `Sum(redemptions_count)` → **Total Redemptions**
* `Avg(discount_percent)`, `Max(discount_percent)`
* **Custom Redemption Rate %:** `orders_with_coupon / total_orders_in_range * 100`

  * Make the denominator respond to global date filter to prove filter-aware summaries.

---

## UX/Implementation Notes (Filament specifics)

* Use `->summarize([...])` on `Tables\Table`.
* Demonstrate:

  * `->label()` and `->suffix()` (e.g., “€” symbol handled via money formatter; use suffix for units like “mins”).
  * `->formatStateUsing()` or column formatting for currency; keep the summary formatting consistent with columns.
  * `->query()` on a summary to compute scoped counts (e.g., per status/priority).
  * Per-page vs full-query summaries: one set uses default (full result set), another set uses `->using()` with the paginated collection to showcase per-page numbers; label both rows clearly (“This page” vs “All results”).
  * Null-safe averages (exclude nulls) to avoid divide-by-zero; show empty-state summaries when a filter yields zero rows.
  * Conditional colors via `->color('success'|'danger'|...)` based on thresholds (e.g., SLA %).
* Keep mobile responsive columns; ensure summaries don’t overflow on small screens (stack them or collapse to a “Totals” panel).

---

## Acceptance Criteria (handy for another AI to implement)

1. All six resources render tables with at least **4 distinct summaries** each; at least **2 custom** summaries across the project.
2. Summaries **change live** when filters or search are applied (record a quick clip proving it).
3. Currency values are formatted consistently (e.g., `€ 1,234.56`).
4. A clear **Net Revenue** custom summary exists on Orders and correctly accounts for refunds/fees/discounts.
5. A clear **SLA Compliance %** summary exists on Tickets with thresholds and color coding.
6. Per-page vs entire-query summaries are visibly distinct on at least one table (Orders).
7. Edge cases (empty filters, null dates, zero stock) don’t crash summaries; they display `0`, `—`, or “N/A”.
8. Seeders generate convincing distributions so summaries look interesting (not all zeros).
