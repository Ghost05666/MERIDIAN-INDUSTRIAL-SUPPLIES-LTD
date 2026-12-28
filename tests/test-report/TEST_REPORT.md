# Meridian SIWMS — Full Quality Assurance & Visual Test Report

**Project:** Meridian Industrial Supplies Ltd. — Smart Inventory & Warehouse Management System (SIWMS)
**Test Date:** 2026-12-28
**Environment:** macOS XAMPP (Apache + PHP 8.2.4 + MariaDB 10.4.28 InnoDB) · Chrome 1440×900 (`@2x`)

### Executive Test Summary

| Test Suite | Passed | Failed | Skipped | Notes |
|---|---:|---:|---:|---|
| **PHP Syntax Lint (`php -l`)** | **56** | 0 | 0 | Every `.php` file across root, `config/`, `includes/`, `auth/`, `modules/`, `api/`, `tests/` |
| **Automated CLI Suite (`tests/run_tests.php`)** | **20** | 0 | 0 | 7 Domain/Schema + 7 Security Hardening + 6 Live MySQL Integration checks |
| **Live Browser Visual & Functional QA** | **24** | 0 | 0 | 100% pass across all modules, 2D SVG, 3D Three.js, QR Scanner & RBAC; **0 unexpected console errors** |
| **Total Verified Checks** | **100** | **0** | **0** | **100% PASS** |

---

## 1. Automated Backend, Security & Live MySQL Tests (`tests/run_tests.php`)

Executed via `/Applications/XAMPP/xamppfiles/bin/php tests/run_tests.php`:

### A. Domain & Static Architecture Checks (7 / 7 Passed)
| Test ID | Test Case | Verified Outcome | Status |
|---|---|---|---|
| `AUTO-01` | Approved warehouse zone count | Exactly 10 descriptive zones configured in `SIWMS_APPROVED_ZONES` | **PASS** |
| `AUTO-02` | Zone naming compliance | Semantic codes (`REC`, `QC`, `RAW`, `COMP`, `FG`, `PROD`, `PICK`, `PACK`, `DISP`, `RET`), zero `Z01`–`Z10` | **PASS** |
| `AUTO-03` | Default currency configuration | Currency constant equals `NGN` (`₦`) | **PASS** |
| `AUTO-04` | Native PHP QR Code generator | `SiwmsQrCode::renderSvg('RAW-A01-R02-S03-B04')` emits valid scannable `<svg>` markup | **PASS** |
| `AUTO-05` | Relational database schema completeness | `database/schema.sql` defines all 38 required InnoDB tables | **PASS** |
| `AUTO-06` | Seed data naming compliance | `database/seed.sql` contains zero legacy `Z01`–`Z10` codes | **PASS** |
| `AUTO-07` | Seed data descriptive zone names | Seeds `Receiving & Unloading Area` through `Returns & Quarantine Area` | **PASS** |

### B. Security Hardening Verification (7 / 7 Passed)
| Test ID | Test Case | Verified Outcome | Status |
|---|---|---|---|
| `SEC-01` | CSV formula injection neutralization | `sanitizeCsvCell('=CMD|"/C calc"!A0')` prefixes leading `=` with `'` | **PASS** |
| `SEC-02` | CSV normal cell preservation | `sanitizeCsvCell('Steel Sheet')` remains unchanged | **PASS** |
| `SEC-03` | Password strength validation | Rejects short/weak passwords; accepts `Meridian@2026` | **PASS** |
| `SEC-04` | Brute-force rate limiter block | Blocks bucket (`allowed === false`) after max failed attempts | **PASS** |
| `SEC-05` | Rate limiter reset | Clears cleanly (`allowed === true`) after `clearRateLimit()` | **PASS** |
| `SEC-06` | Root `.htaccess` hardening | `Options -Indexes` enabled; blocks `config/`, `includes/`, `database/`, `tests/`, `.env` | **PASS** |
| `SEC-07` | Upload RCE protection (`storage/.htaccess`) | Disables PHP engine (`php_flag engine off`) and denies script extensions | **PASS** |

### C. Live MySQL Integration & Business Rules (6 / 6 Passed)
| Test ID | Test Case | Verified Outcome | Status |
|---|---|---|---|
| `DB-01` | All 38 tables live in `SIWMS_database` | `SHOW TABLES` returns 38 InnoDB tables | **PASS** |
| `DB-02` | Approved zones seeded | `SELECT COUNT(*) FROM zones` equals `10` | **PASS** |
| `DB-03` | Industrial product catalogue seeded | `SELECT COUNT(*) FROM products` equals `15` | **PASS** |
| `DB-04` | Negative stock prevention | Deducting `-999999` units inside a transaction throws `RuntimeException` and rolls back | **PASS** |
| `DB-05` | Location capacity violation prevention | Storing `999999` units throws `Capacity exceeded` and rolls back | **PASS** |
| `DB-06` | Bcrypt authentication hash verification | `password_verify('Meridian@2026', $hash)` returns `true` for `admin` | **PASS** |

---

## 2. Live Browser QA Walkthrough & Visual Evidence (24 / 24 Passed)

All 24 screenshots below were captured live in Chrome (`1440×900`) against `http://localhost/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/` and stored in [`screenshots/`](screenshots/).

---

### `UI-01` — `.env` Direct Access Blocked (`403 Forbidden`) · **PASS**
- **URL:** `http://localhost/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/.env`
- **Verified:** Apache returned **HTTP 403 Forbidden** ("Access forbidden!"), preventing environment secrets from ever leaking over HTTP.

![UI-01 .env 403 Forbidden](screenshots/01_env_403_blocked.png)

---

### `UI-02` — Split-Screen Login Page · **PASS**
- **URL:** `/login.php`
- **Verified:** Split-screen authentication shell rendered cleanly with Meridian SIWMS logo, CSRF token, interactive isometric showcase panel, and demo credentials disclosure; 0 console errors.

![UI-02 Login Page](screenshots/02_login_page.png)

---

### `UI-03` — Invalid Credentials Rejection & Toast Feedback · **PASS**
- **Steps:** Submitted `admin` / `WrongPassword123`.
- **Verified:** API returned expected **HTTP 401 Unauthorized** and displayed dark bottom-right `SiwmsToast`: *"Validation error — Invalid credentials. Please check your password."*

![UI-03 Invalid Login Error](screenshots/03_login_invalid_error.png)

---

### `UI-04` — Operations Dashboard (14 Live MySQL KPIs) · **PASS**
- **URL:** `/dashboard.php` (signed in as Administrator `admin`)
- **Verified:** All 14 live KPIs populated from MySQL with zero `--` placeholders: **15** registered products, **2,488** total qty, **₦183,973,500.00** valuation, **2,213** available, **133** reserved, **1** low-stock, **1** out-of-stock, **1** pending QC, **1** pending put-away, **3** active POs, **1** production order, **1** pending dispatch, **138** quarantined, **27.7%** capacity utilisation; 0 console errors.

![UI-04 Dashboard 14 KPIs](screenshots/04_dashboard_kpis.png)

---

### `UI-05` — Dashboard Charts, Alerts, Tasks & Recent Transactions · **PASS**
- **URL:** `/dashboard.php` (scrolled view)
- **Verified:** All 6 Chart.js graphs rendered alongside Active Alerts & Notifications, Pending Operational Tasks, Audit Feed, and the immutable Recent Inventory Transactions ledger; 0 console errors.

![UI-05 Dashboard Charts and Ledger](screenshots/05_dashboard_charts_ledger.png)

---

### `UI-06` — Product Catalogue & Live Product Detail Modal · **PASS**
- **URL:** `/modules/products/index.php`
- **Verified:** All 15 industrial products loaded in NGN. Clicked **Details** on `Viton High-Temp Hydraulic Seal Kit` (`MIS-MRO-001`) — modal displayed live valuation (`₦318,000.00`), current storage location (`RET-HOLD01`), and transaction history cleanly; 0 console errors.

![UI-06 Products Detail Modal](screenshots/06_products_detail_modal.png)

---

### `UI-07` — Procurement & Suppliers · **PASS**
- **URL:** `/modules/procurement/index.php`
- **Verified:** Purchase Orders (`PO-2026-0001` through `PO-2026-0003`) loaded with supplier details, NGN totals (incl. 7.5% VAT), status badges, and role-appropriate approval/cancel actions; 0 console errors.

![UI-07 Procurement and Suppliers](screenshots/07_procurement_pos.png)

---

### `UI-08` — Goods Receiving (GRN) · **PASS**
- **URL:** `/modules/receiving/index.php`
- **Verified:** Approved/Partially Received PO selector, receiving dock bay dropdown (`REC-DOCK01`/`02`), partial delivery entry table, and GRN history (`GRN-2026-0001`, `GRN-2026-0002`) rendered cleanly; 0 console errors.

![UI-08 Goods Receiving](screenshots/08_goods_receiving.png)

---

### `UI-09` — Quality Control Inspection & Reconciliation · **PASS**
- **URL:** `/modules/quality-control/index.php`
- **Verified:** Uninspected GRN lots, live reconciliation validator (`Accepted + Damaged + Quarantined = Inspected`), evidence upload field, and inspection history (`QC-2026-0001`) loaded cleanly; 0 console errors.

![UI-09 Quality Control](screenshots/09_quality_control.png)

---

### `UI-10` — Put-away Management · **PASS**
- **URL:** `/modules/warehouse/putaway.php`
- **Verified:** Accepted QC lots awaiting put-away loaded with recommended storage bins, free capacity display, and recent put-away ledger history; 0 console errors.

![UI-10 Put-away Management](screenshots/10_putaway_management.png)

---

### `UI-11` — Inventory Management Overview · **PASS**
- **URL:** `/modules/inventory/index.php`
- **Verified:** All live stock balance rows loaded across zones with On Hand, Reserved, Available, Damaged/Quarantined, NGN value, status badges, Transfer & Adjustment triggers, and tabs; 0 console errors.

![UI-11 Inventory Overview](screenshots/11_inventory_overview.png)

---

### `UI-12` — Warehouse Interactive 2D SVG Floor Plan · **PASS**
- **URL:** `/modules/warehouse/index.php` (2D Floor Plan tab)
- **Verified:** All 10 approved descriptive zones rendered with colour-coded bins (zero `Z01`–`Z10`). Clicking a bin in **Raw Materials Storage** populated the live Zone & Location Inspector on the right; 0 console errors.

![UI-12 Warehouse 2D Floor Plan](screenshots/12_warehouse_2d_floorplan.png)

---

### `UI-13` — Warehouse Interactive 3D Visualisation (Three.js — Fully Labelled) · **PASS**
- **URL:** `/modules/warehouse/index.php` (3D Warehouse tab)
- **Verified:** WebGL Three.js scene rendered all 10 zones, perimeter outlines, capacity-scaled 3D racks, and crisp floating billboard labels for **every zone and every storage bin**, plus Zone/Bin label toggle controls and status legend; 0 console errors.

![UI-13 Warehouse 3D Labelled](screenshots/13_warehouse_3d_labelled.png)

---

### `UI-14` — QR Code Labels & Authenticated Location Inspector · **PASS**
- **URL:** `/modules/warehouse/index.php` (QR Labels & Scanner tab)
- **Verified:** Native PHP QR SVG cards rendered for every bin. Clicking **Inspect** on `REC-DOCK01` queried live MySQL stock (`Cold-Rolled Carbon Steel Sheet (2mm)`, `120 / 600` = `20.0%`) and recent movements; 0 console errors.

![UI-14 Warehouse QR Labels and Scanner](screenshots/14_warehouse_qr_scanner.png)

---

### `UI-15` — Customer Orders & FIFO Reservations · **PASS**
- **URL:** `/modules/orders/index.php` (Customer Orders tab)
- **Verified:** Customer orders (`SO-2026-0001` through `SO-2026-0003`) rendered with line items, NGN totals, status badges, and Cancel & Release controls; 0 console errors.

![UI-15 Customer Orders](screenshots/15_orders_dispatch.png)

---

### `UI-16` — Packing & Outbound Dispatch Confirmation · **PASS**
- **URL:** `/modules/orders/index.php` (Packing & Dispatch tab)
- **Verified:** Packing form, Confirm Dispatch form, and Dispatch History (`DSP-2026-0001` with **Mark Delivered** button, `DSP-2026-0002`) rendered cleanly; 0 console errors.

![UI-16 Packing and Dispatch](screenshots/16_packing_dispatch_tab.png)

---

### `UI-17` — Returns & Quarantine Management · **PASS**
- **URL:** `/modules/returns/index.php`
- **Verified:** Active Quarantine Holds (`QRN-2026-0001`, `QRN-2026-0002`) with Release/Mark Damaged controls and Customer Returns History (`RMA-2026-0001`) loaded cleanly; 0 console errors.

![UI-17 Returns and Quarantine](screenshots/17_returns_quarantine.png)

---

### `UI-18` — Production Planning & Orders · **PASS**
- **URL:** `/modules/production/index.php` (Production Orders tab)
- **Verified:** Production orders (`PRD-2026-0001`, `PRD-2026-0002`) rendered with BOM versions, component issuance rows, wastage inputs, and Complete Production button; 0 console errors.

![UI-18 Production Orders](screenshots/18_production_orders.png)

---

### `UI-19` — Live Material Requirements Planning (MRP Shortages) · **PASS**
- **URL:** `/modules/production/index.php` (MRP Shortages tab)
- **Verified:** Live MRP calculation rendered Gross Requirements, Available Stock, Reserved Stock, Scheduled PO Receipts, Net Requirements, and Shortages (flagging `MIS-CMP-003` Low Stock with net requirement of `2`); 0 console errors.

![UI-19 Production MRP Shortages](screenshots/19_production_mrp.png)

---

### `UI-20` — Notifications & Operational Alerts · **PASS**
- **URL:** `/modules/notifications/index.php`
- **Verified:** All 11 live operational alerts rendered across severity levels (`danger`, `warning`, `info`) with individual Acknowledge and Acknowledge All controls; 0 console errors.

![UI-20 Notifications and Alerts](screenshots/20_notifications_alerts.png)

---

### `UI-21` — Reports & Analytics (5 KPIs, 12 Reports & CSV Export) · **PASS**
- **URL:** `/modules/reports/index.php`
- **Verified:** All 5 live KPIs populated (**100.0%** Inventory Accuracy, **27.7%** Warehouse Utilisation, **33.3%** Order Fulfilment Rate, **6.7%** Stockout Rate, **0.02x** Inventory Turnover) along with 12-report selector, Chart.js graph, data table, and Export CSV button; 0 console errors.

![UI-21 Reports and Analytics](screenshots/21_reports_analytics.png)

---

### `UI-22` — Administration (Users, 7 Roles & Custom Role Creation) · **PASS**
- **URL:** `/modules/administration/index.php`
- **Verified:** All 8 user accounts across all 7 operational roles (including **Dispatch Rider**, **Procurement Officer**, **Production Supervisor**, and **Inventory & Finance Auditor**) rendered with **Add Role** and **Add User** controls; 0 console errors.

![UI-22 Administration Users and Roles](screenshots/22_administration_users.png)

---

### `UI-23` — RBAC Sidebar Filtering (Signed in as Dispatch Rider `rider`) · **PASS**
- **Steps:** Logged out via `/logout.php` and signed in as `rider` (`Tunde Adesina [Demo]` — Dispatch Rider).
- **Verified:** Navigation sidebar dynamically restricted to **Dashboard**, **Orders & Dispatch**, and **Notifications** only — Administration, Products, Procurement, Quality Control, Production, and Reports are hidden; 0 console errors.

![UI-23 Dispatch Rider Sidebar](screenshots/23_dispatch_rider_dashboard.png)

---

### `UI-24` — Server-Side RBAC Enforcement (`403 Access Denied`) · **PASS**
- **URL:** `/modules/administration/index.php` (direct URL access while signed in as Dispatch Rider `rider`)
- **Verified:** PHP server-side `requirePermission('admin.manage')` returned **HTTP 403 Forbidden** and rendered the **Access Denied** screen (*"Your role (Dispatch Rider) does not have permission to access this module."*).

![UI-24 RBAC Access Denied](screenshots/24_rbac_access_denied.png)
