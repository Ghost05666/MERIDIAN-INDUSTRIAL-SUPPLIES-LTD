# Meridian Industrial Supplies Ltd. — Smart Inventory & Warehouse Management System (SIWMS)

Welcome to **Meridian SIWMS** — a complete enterprise **Smart Inventory and Warehouse Management System** built for **Meridian Industrial Supplies Ltd.** (Lagos, Nigeria).

Instead of being a static marketing website or disconnected prototype, Meridian SIWMS runs the entire warehouse and manufacturing lifecycle inside **one integrated 38-table MySQL/MariaDB database**: from ordering raw steel and hydraulic parts from suppliers, to receiving deliveries, running quality inspections, putting stock into QR-coded bins, manufacturing finished industrial equipment via MRP, fulfilling customer orders, and generating executive analytics in **Nigerian Naira (`NGN` / `₦`)**.

> **Important Note on Data:** All preloaded companies, products, orders, balances, and user accounts in `database/seed.sql` are clearly labelled **simulated demonstration data** designed for local testing, academic demonstration, and training.

---

## Table of Contents

0. [Technology Stack & Stack Deviation Notice](#technology-stack--stack-deviation-notice)
1. [The Operational Flow — Explained Simply](#1-the-operational-flow--explained-simply)
2. [How the Application Works Under the Hood](#2-how-the-application-works-under-the-hood)
3. [User Roles & Permissions](#3-user-roles--permissions)
4. [Approved Warehouse Zones & Bin Naming](#4-approved-warehouse-zones--bin-naming)
5. [Complete Folder & File Guide](#5-complete-folder--file-guide)
6. [Database Overview (All 38 Tables)](#6-database-overview-all-38-tables)
7. [Platform-by-Platform Setup Guides](#7-platform-by-platform-setup-guides)
   - [Option 1: Windows Setup (XAMPP)](#option-1-windows-setup-xampp)
   - [Option 2: macOS Setup (XAMPP or Homebrew)](#option-2-macos-setup-xampp-or-homebrew)
   - [Option 3: Linux Setup (Ubuntu/Debian/Fedora Native LAMP or XAMPP)](#option-3-linux-setup-ubuntudebianfedora-native-lamp-or-xampp)
   - [Optional: Frontend & PHP Developer Tooling (npm / Composer)](#optional-frontend--php-developer-tooling-npm--composer)
8. [Demo Login Accounts & Verification Checklist](#8-demo-login-accounts--verification-checklist)
9. [Running Automated Tests](#9-running-automated-tests)
10. [Troubleshooting Common Issues (Every Platform)](#10-troubleshooting-common-issues-every-platform)
11. [Glossary of All Abbreviations, Acronyms & Code Prefixes](#11-glossary-of-all-abbreviations-acronyms--code-prefixes)

---

## Technology Stack & Stack Deviation Notice

> **Important Architectural Note:** While an earlier proposal/specification referenced a React + Vite + FastAPI + PostgreSQL 16 stack, **this implementation deliberately uses a native PHP + MySQL/MariaDB + HTML5/Tailwind CSS/Vanilla JS stack** to run directly on Apache/XAMPP with zero framework overhead, direct PDO transaction control, and out-of-the-box local deployment.

### Implemented Stack vs. Originally Approved Stack

| Layer | Originally Approved Stack | Actual Implemented Stack (Used in This Repository) |
|---|---|---|
| **Frontend** | React with JavaScript | **HTML5 + Vanilla JavaScript (ES6+)** with Fetch API, Chart.js, Lucide Icons, SVG (2D floor plan), Three.js (3D warehouse), and `html5-qrcode` |
| **Build Tool** | Vite | **No bundler required to run** (optional Node.js/npm CLI for rebuilding Tailwind CSS via `package.json`) |
| **Styling** | Plain CSS | **Tailwind CSS** (`assets/css/input.css` → precompiled `assets/css/output.css`) blended with OKLCH steel-neutral tokens (`assets/css/auth.css`, `assets/css/components.css`) |
| **Backend** | Python with FastAPI | **Native PHP 8.2 / 8.3+ (PDO)** REST JSON API endpoints, PHP Sessions, `password_hash()` / `password_verify()`, RBAC, and CSRF protection |
| **Database** | PostgreSQL 16 | **MySQL 8.0+ / MariaDB 10.4+ (InnoDB)** with 38 relational tables, foreign keys, `CHECK` constraints, and ACID transactions |
| **Web Server / Runtime** | Uvicorn / Node dev server | **Apache HTTP Server (XAMPP / LAMP)** with `.htaccess` security rules and `mod_rewrite` |

All setup instructions, database scripts (`database/schema.sql`, `database/seed.sql`), API endpoints (`api/`), and automated tests (`tests/run_tests.php`) in this repository target the **actual implemented PHP + MySQL/MariaDB + Vanilla JS stack**.

---

## 1. The Operational Flow — Explained Simply

Think of Meridian SIWMS as following a physical item from the moment it is ordered from a supplier until the finished machine leaves the warehouse on a customer's truck. **Every single movement is locked inside a database transaction and permanently recorded in the inventory ledger.**

```text
  [1] SUPPLIER & PO         -->  Create a Purchase Order & get Administrator approval
          |
          v
  [2] GOODS RECEIVING       -->  Truck arrives at Receiving & Unloading Area (REC-DOCK01)
          |                      System creates a Goods Receipt Note (GRN); stock is held pending QC
          v
  [3] QUALITY CONTROL       -->  QC Officer inspects goods at Quality Inspection Area (QC-BENCH01)
          |                      Must balance: Accepted + Damaged + Quarantined = Inspected
          |                      (Damaged/Quarantined stock is locked away in Returns & Quarantine Area)
          v
  [4] PUT-AWAY MANAGEMENT   -->  Warehouse Operator moves ONLY Accepted goods to a storage bin
          |                      System suggests best zone/bin & checks free capacity (e.g. RAW-A01-R01-S01-B01)
          v
  [5] INVENTORY & MAPS      -->  Stock is now Available. Tracked on live 2D SVG Floor Plan,
          |                      3D Three.js Warehouse View, QR Labels, Transfers & Ledger
          v
  [6] PRODUCTION & MRP      -->  Create a Bill of Materials (BOM) & Production Order
          |                      MRP checks if enough raw materials/parts exist or flags shortages
          |                      Operator issues materials -> Factory builds machine -> Finished Good stored in FG
          v
  [7] CUSTOMER ORDER        -->  Create Customer Order -> System checks stock & Reserves FIFO stock
          |                      (Automatically creates Picking Tasks; stock is NOT deducted yet)
          v
  [8] PICKING & PACKING     -->  Operator picks items from assigned bins & packs crates in PACK-STN01
          |
          v
  [9] DISPATCH CONFIRMATION -->  Load truck at DISP-DOCK01 & enter waybill/carrier
          |                      ONLY NOW does the system permanently deduct inventory on hand!
          v
 [10] RETURNS & REPORTS     -->  Any customer return enters Quarantine first (never auto-available)
                                 Dashboard KPIs, Alerts & 12 CSV-exportable Reports update live
```

### Step-by-Step Plain-English Walkthrough

1. **Sign In (`login.php`):** An employee signs in with their work email or username and password. The server verifies their bcrypt password hash, starts a secure session cookie (`SIWMS_SESSION`), generates a CSRF security token, and loads their role permissions.
2. **Dashboard Overview (`dashboard.php`):** The employee lands on the live dashboard showing **14 real-time MySQL KPIs** (products, units, NGN valuation, low/out-of-stock counts, pending inspections/put-aways/dispatches, capacity utilisation) and **6 Chart.js graphs**.
3. **Register Products & Suppliers (`modules/products/`, `modules/procurement/`):** Administrators define products (SKU, NGN cost, min/max/reorder thresholds, preferred storage zone, optional image) and suppliers.
4. **Create & Approve a Purchase Order (`modules/procurement/`):** A manager selects a supplier, adds one or more products with quantities and unit prices (7.5% Nigerian VAT is calculated automatically), and submits the PO. An Administrator approves it (`Draft` → `Pending Approval` → `Approved`).
5. **Receive the Delivery (`modules/receiving/`):** When the truck arrives at `REC-DOCK01`, the Receiving Officer selects the approved PO, enters how many units actually arrived (partial deliveries are fully supported), enters the waybill/batch/expiry, and generates a **Goods Receipt Note (GRN)**. The system places those units in the receiving dock under **quarantine hold** so nobody can accidentally sell or use uninspected stock.
6. **Inspect Quality (`modules/quality-control/`):** The QC Officer selects the GRN lot, inspects it at `QC-BENCH01`, optionally uploads photo/PDF evidence, and splits the count into **Accepted**, **Damaged**, and **Quarantined**. The system mathematically enforces:
   > `Accepted + Damaged + Quarantined = Inspected Quantity`
   - **Accepted** goods move to the QC bench ready for put-away.
   - **Damaged** and **Quarantined** goods are isolated in `Returns & Quarantine Area` (`RET-HOLD01`) and cannot be picked.
7. **Put-Away into Storage (`modules/warehouse/putaway.php`):** A Warehouse Operator opens Put-away Management. The system recommends an active storage bin in the product's preferred zone (e.g., `RAW-A01-R02-S03-B04`) with enough free capacity. Confirming put-away moves the stock, updates bin capacity utilisation, and logs a `Put-away` transaction.
8. **Monitor, Transfer, Scan & Visualise (`modules/inventory/`, `modules/warehouse/`):**
   - **Inventory:** View every balance (On Hand, Reserved, Available, Damaged, Quarantined, NGN value), monitor reorder/expiry dates, make permissioned adjustments, or execute **Stock Transfers** between bins (checks source stock + destination capacity in one atomic transaction).
   - **Warehouse 2D/3D & QR:** Explore live occupancy on an **interactive 2D SVG floor plan** or **3D Three.js warehouse model**, download/print **QR code labels** for every bin, and scan bin QR codes with a camera or manual lookup.
9. **Plan Manufacturing & Run MRP (`modules/production/`):**
   - Define a **Bill of Materials (BOM)** listing the components needed to build a finished good (e.g., building a *Meridian HPU-550 Hydraulic Power Unit* requires motors, valves, bearings, oil, and a skid frame).
   - Create a **Production Order**. The **MRP tab** automatically calculates Gross Requirements, Available Stock, Reserved Stock, Scheduled PO Receipts, and exact Shortages.
   - Issue components from storage (recording consumed & wastage quantities), then **Complete Production** to register the finished machines directly into `Finished Goods Storage` (`FG`).
10. **Fulfil Customer Orders (`modules/orders/`):**
    - Create a Customer Order. The system checks available stock across non-restricted zones, reserves stock using **FIFO** (earliest expiry/oldest batch first), and generates **Picking Tasks**.
    - Warehouse Operators confirm picks and record **Packing** details (`PACK-STN01`).
    - When the truck is loaded at `DISP-DOCK01`, confirming **Dispatch** enters the carrier/waybill and **deducts the inventory** (cancelling an un-dispatched order safely releases the reservation back to available stock).
11. **Handle Returns (`modules/returns/`):** Any returned product is logged directly into `Returns & Quarantine Area`. It **never** automatically becomes sellable stock — an authorised officer must inspect it and explicitly choose **Release** (choosing a storage bin with free capacity) or **Mark Damaged**.
12. **Alerts, Reports & Administration (`modules/notifications/`, `modules/reports/`, `modules/administration/`):**
    - The alert engine automatically flags low stock, stockouts, bins ≥ 85% full, delayed POs, overdue inspections, quarantine holds, and MRP shortages.
    - Reports provide **12 operational reports**, **5 calculated KPIs**, interactive filters, charts, and **one-click CSV downloads**.
    - Administrators manage users, tweak the **Role Permission Matrix**, and review immutable **Audit Logs**.

---

## 2. How the Application Works Under the Hood

Every feature follows the same clean, framework-free architecture:

```text
  [ Browser UI ]
  HTML5 + Tailwind CSS (assets/css/output.css) + Vanilla JS (ES6+)
        |
        |  Fetch API JSON request with X-CSRF-Token header (via SiwmsApp.api())
        v
  [ PHP REST API Endpoint ]  (api/<module>/index.php)
        |  1. requireApiPermission('...')   --> Checks session + RBAC role permission
        |  2. requireCsrfToken()            --> Blocks cross-site request forgery
        |  3. Server-side input validation  --> Validates quantities, SKUs, capacity
        |  4. dbTransaction(PDO)            --> Runs all stock/ledger writes atomically
        |  5. logAudit()                    --> Writes permanent audit trail
        v
  [ MySQL / MariaDB InnoDB ] (SIWMS_database — 38 tables)
        |  Enforces PRIMARY/FOREIGN KEYS, UNIQUE constraints, and CHECK (qty >= 0)
        v
  [ Standardized JSON Response ]
  { "success": true, "message": "...", "data": { ... } }
        |
        v
  [ Browser updates tables/charts/maps live + shows dark bottom-right SiwmsToast ]
```

---

## 3. User Roles & Permissions

Permissions are stored in MySQL (`roles`, `permissions`, `role_permissions`) and enforced **server-side in PHP** on every page and API endpoint:

| Role | What They Can Do |
|---|---|
| **Administrator** (`ADMIN`) | Full access to all 14 modules: manage users, custom roles & permissions, products, suppliers, approve/cancel POs, manage warehouse locations, approve stock adjustments, view all 12 reports and audit logs. |
| **Receiving & Quality Control Officer** (`RECEIVING_QC`) | View dashboard/products/inventory/warehouse/POs, receive supplier deliveries & generate GRNs, perform quality inspections, record damaged/quarantined stock, release accepted stock for put-away, manage returns & quarantine, view reports & alerts. |
| **Warehouse Operator** (`WAREHOUSE_OP`) | View dashboard/products/inventory/warehouse, execute put-away into bins, transfer stock between bins, scan QR codes, pick & pack customer orders, confirm dispatches, issue production materials, and view alerts. |
| **Dispatch Rider** (`DISPATCH_RIDER`) | View assigned outbound orders and dispatch docks, confirm outbound dispatch loading, mark shipments as **Delivered** (proof of delivery), and view operational alerts. |
| **Procurement Officer** (`PROCUREMENT`) | Manage products, suppliers, and Purchase Orders (create, submit, approve, close/cancel) plus view supplier delivery & procurement reports. |
| **Production Supervisor** (`PROD_SUPERVISOR`) | Create and manage versioned BOMs, schedule production orders, monitor live MRP shortages, issue components, record finished goods output, and view production reports. |
| **Inventory & Finance Auditor** (`AUDITOR`) | Read-only oversight across dashboard, products, inventory balances, NGN valuations, warehouse maps, procurement, orders, production, and all 12 CSV-exportable reports. |

---

## 4. Approved Warehouse Zones & Bin Naming

Meridian SIWMS operates **one central warehouse** (`Meridian Central Industrial Warehouse`, Lagos) divided into **ten approved descriptive zones**. Generic labels like `Z01`, `Z02`, or `Z03` are strictly forbidden across the UI, database, maps, and QR labels.

| Short Code | Full Descriptive Zone Name | Category | Example Location Codes |
|---|---|---|---|
| `REC` | Receiving & Unloading Area | Inbound | `REC-DOCK01`, `REC-DOCK02` |
| `QC` | Quality Inspection Area | Inspection | `QC-BENCH01`, `QC-BENCH02` |
| `RAW` | Raw Materials Storage | Storage | `RAW-A01-R01-S01-B01`, `RAW-A01-R02-S03-B04` |
| `COMP` | Components & Parts Storage | Storage | `COMP-A01-R01-S01-B01`, `COMP-A02-R01-S02-B03` |
| `FG` | Finished Goods Storage | Storage | `FG-A01-R01-S01-B01`, `FG-A01-R03-S01-B02` |
| `PROD` | Production Supply Area | Production | `PROD-LINE01-S01-B01`, `PROD-LINE02-S01-B02` |
| `PICK` | Order Picking Area | Fulfilment | `PICK-A01-B01`, `PICK-A01-B05` |
| `PACK` | Packing & Labelling Area | Fulfilment | `PACK-STN01`, `PACK-STN02` |
| `DISP` | Dispatch & Loading Area | Outbound | `DISP-DOCK01`, `DISP-DOCK02` |
| `RET` | Returns & Quarantine Area | Restricted | `RET-HOLD01`, `RET-HOLD02`, `RET-DAMAGE01` |

**Location Hierarchy:** `Warehouse → Zone → Aisle → Rack → Shelf → Bin`
**Code Pattern:** `ZONE-AISLE-RACK-SHELF-BIN` (e.g., `RAW-A01-R02-S03-B04`).

---

## 5. Complete Folder & File Guide

### High-Level Directory Map

```text
MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/
├── index.php                     # Smart root router (logged in -> dashboard.php, else -> login.php)
├── login.php                     # Main operator sign-in page (split-screen showcase + CSRF)
├── logout.php                    # Ends PHP session, logs audit event, redirects to login.php
├── dashboard.php                 # Live Operations Dashboard (14 KPIs + 6 Chart.js charts)
├── .env                          # Your private local DB credentials (ignored by Git & blocked by Apache)
├── .env.example                  # Template for creating .env on any machine
├── .htaccess                     # Apache security rules (blocks .env/composer/package.json over HTTP)
├── .gitignore                    # Excludes .env, vendor/, node_modules/, and runtime uploads from Git
├── composer.json                 # PHP dependencies manifest (optional chillerlan/php-qrcode & phpunit)
├── package.json                  # Node/npm scripts for rebuilding Tailwind CSS
├── design.md                     # Visual design principles (OKLCH steel palette + Apple HIG spacing/buttons)
├── LICENSE                       # MIT License
├── README.md                     # This complete guide
│
├── config/                       # Core PHP configuration
├── includes/                     # Shared PHP backend libraries & HTML layout templates
├── auth/                         # Password recovery screen & shared auth showcase panel
├── modules/                      # All user-facing operational web pages (14 sidebar sections)
├── api/                          # All backend JSON REST API endpoints (PDO + RBAC + CSRF)
├── assets/                       # Frontend CSS, Vanilla JS, self-hosted fonts, brand SVGs
├── database/                     # Official 38-table schema.sql & simulated seed.sql
├── storage/                      # Runtime file storage (uploaded images, QC docs, QR codes)
├── tests/                        # Automated PHP lint, domain & live MySQL test suite
├── hardware/esp32/               # Optional embedded ESP32 barcode scanner C++ scaffold
└── services/                     # Optional PHP domain service layer scaffold
```

---

### Detailed Folder-by-Folder & File-by-File Explanation

#### 1. Root Files
| File | Purpose |
|---|---|
| `index.php` | Entrypoint when you open the site root. Sends signed-in users to `dashboard.php` and guests to `login.php`. |
| `login.php` | Split-screen sign-in UI featuring Meridian branding, username/email + password login, CSRF token, password visibility toggle, demo help disclosure, and the right-hand showcase panel. |
| `logout.php` | Writes a `USER_LOGOUT` entry to `audit_logs`, clears the session cookie, destroys the PHP session, and redirects to `login.php`. |
| `dashboard.php` | Main executive & operations dashboard displaying 14 live KPIs, 6 Chart.js charts, active alerts, pending task shortcuts, recent audit logs, and recent inventory transactions. |
| `.env` / `.env.example` | Stores environment variables (`SIWMS_DB_HOST`, `SIWMS_DB_NAME`, `SIWMS_DB_USER`, `SIWMS_DB_PASS`, `SIWMS_DB_SOCKET`). Copy `.env.example` to `.env` during setup. |
| `.htaccess` | Apache configuration that blocks browsers from downloading `.env`, `composer.json`, `package.json`, or `*.local.php` files (`403 Forbidden`), sets `index.php` as default, and maps `/favicon.ico`. |
| `design.md` | Full UI/UX specification detailing the OKLCH steel-neutral colour system, recessed-tray card hierarchy, `Plus Jakarta Sans` typography, and Apple HIG whitespace, spacing, and 4-tier button standards. |
| `composer.json` / `package.json` | Optional manifests for installing Composer packages (`chillerlan/php-qrcode`, `phpunit`) or rebuilding Tailwind CSS (`npm run build:css`). Not required to run the app in XAMPP. |

#### 2. `config/` — Application & Database Wiring
| File | Purpose |
|---|---|
| `config/app.php` | Defines global constants (`SIWMS_APP_NAME`, `SIWMS_CURRENCY = NGN`, `Africa/Lagos` timezone, the 10 `SIWMS_APPROVED_ZONES`) and dynamic URL helpers (`appBaseUrl()`, `appUrl()`) so links work regardless of your subfolder or domain. |
| `config/database.php` | Reads `.env` / `.env.local`, opens a shared strict **PDO** connection (`getDbConnection()` with emulated prepares disabled), and provides `dbTransaction(callable)` to guarantee atomic commit/rollback on every stock movement. |

#### 3. `includes/` — Core Backend Engine & Shared UI Shell
| File | Purpose |
|---|---|
| `includes/auth.php` | Hardened PHP session management (`SIWMS_SESSION`, `HttpOnly`, `SameSite=Lax`, session ID regeneration on login), CSRF token generation & constant-time verification (`csrfToken()`, `requireCsrfToken()`), and route guards (`requireAuth()`, `requireApiAuth()`). |
| `includes/permissions.php` | Role-Based Access Control (RBAC): loads permissions from `role_permissions`, provides `hasPermission()`, `isAdmin()`, `requirePermission()` (renders 403 page for unauthorized UI visits), and `requireApiPermission()` (returns 403 JSON for unauthorized API calls). |
| `includes/functions.php` | The heart of SIWMS business rules: output escaping (`h()`), NGN & quantity formatting, JSON response helpers, `logAudit()`, `syncLocationUtilisation()`, `assertLocationCapacity()`, `adjustStockBalance()` (enforces zero negative stock), `recordInventoryTransaction()` (immutable ledger), `resolveOrCreateBatch()`, `syncOperationalNotifications()` (live alert scanner), and `handleSecureUpload()` (MIME-checked uploads). |
| `includes/qrcode.php` | Spec-compliant native PHP ISO/IEC 18004 QR Code SVG encoder (automatically uses `chillerlan/php-qrcode` if installed via Composer, and otherwise encodes real scannable QR SVGs natively with zero dependencies). |
| `includes/sidebar.php` | Renders the sticky floating rounded-`24px` collapsible sidebar containing all 14 navigation modules (filtered by the current user's permissions), `⌘K` Quick Search button, live unread alert badge, and operator profile/sign-out card. |
| `includes/navbar.php` | Renders the `<head>` tags (CSRF meta tag, `output.css`), mobile slide-in drawer toggle, frameless breadcrumbs, page title/subtitle, simulated-data pill, and top-right Alerts + page action buttons. |
| `includes/footer.php` | Closes the page layout, injects the reusable confirmation modal dialog (`SiwmsApp.confirm()`), and loads Lucide Icons, GSAP, `notifications.js`, `app.js`, and any module-specific scripts. |
| `includes/header.php` | Legacy v0 scaffold stub (superseded by `includes/navbar.php`). |

#### 4. `auth/` — Authentication Supporting Pages
| File | Purpose |
|---|---|
| `auth/_showcase.php` | Shared right-hand panel for login and password reset, featuring the interactive isometric `BackgroundCubesGrid` `<canvas>` and 3-slide capability carousel (`RAW-A01-R02-S03-B04` location spec & atomic ledger preview). |
| `auth/forgot-password.php` | Password recovery page that posts to `api/auth.php` with CSRF protection to generate a 1-hour SHA-256 reset token in `users`. |
| `auth/login.php` | Compatibility redirect forwarding `/auth/login.php` directly to `/login.php`. |

#### 5. `modules/` — User-Facing Web Pages (All 14 Sidebar Items)
| File | What Users Do Here |
|---|---|
| `modules/products/index.php` | Full industrial product catalogue: search/filter by category & status, add/edit/deactivate SKUs, upload product images, and inspect stock by bin, NGN valuation, and movement history. |
| `modules/inventory/index.php` | Four-tab inventory hub: **Stock Overview** (On Hand, Reserved, Available, Damaged, Quarantined, NGN value), **Stock Transfers** (atomic bin-to-bin moves), **Movement Ledger** (immutable audit history), and **Reorder & Expiry Monitor**. |
| `modules/warehouse/index.php` | Four-tab warehouse hub: **2D Interactive SVG Floor Plan** (all 10 zones & clickable bins), **3D Three.js Warehouse Model** (drag to orbit, scroll to zoom, click racks to inspect live MySQL stock), **Zones & Locations Directory** (CRUD + capacity bars), and **QR Labels & Camera/Manual Scanner**. |
| `modules/warehouse/putaway.php` | Dedicated Put-away screen showing QC-accepted lots awaiting storage, recommending compatible bins with free capacity, and confirming bin placement atomically. |
| `modules/procurement/index.php` | Manage **Suppliers** and multi-line **Purchase Orders** (with automatic 7.5% VAT calculation and `Draft → Pending Approval → Approved → Partially Received → Fully Received → Closed/Cancelled` workflow). |
| `modules/receiving/index.php` | Select Approved/Partially Received POs, record full or partial incoming deliveries, capture batch/expiry/discrepancies, and generate **Goods Receipt Notes (GRN)** into `REC-DOCK01`. |
| `modules/quality-control/index.php` | Inspect received GRN items at `QC-BENCH01`, upload evidence (JPG/PNG/PDF), reconcile `Accepted + Damaged + Quarantined = Inspected`, isolate rejects into `RET`, and release accepted goods for put-away. |
| `modules/orders/index.php` | Four-tab fulfilment workspace: **Customer Orders** (auto-reserves FIFO stock & creates picking tasks, supports cancellation/reservation release), **FIFO Picking**, **Packing & Dispatch Confirmation** (deducts stock strictly upon dispatch), and **Customers Directory**. |
| `modules/production/index.php` | Three-tab manufacturing hub: **Production Orders** (issue components with wastage tracking & complete finished output into `FG`), **Live MRP Shortages** (Gross Req, Available, Reserved, Scheduled POs, Net Shortage), and **Versioned Bills of Materials (BOM)**. |
| `modules/returns/index.php` | Register customer returns directly into restricted quarantine bays, inspect conditions, mark damaged stock, or release approved stock back to available storage bins. |
| `modules/reports/index.php` | Five live warehouse KPIs + selector for all **12 operational reports**, date/zone/category/product filters, Chart.js visual summary, and one-click **CSV download**. |
| `modules/notifications/index.php` | Live operational alert centre with single and bulk acknowledgement history. |
| `modules/administration/index.php` | Admin-only console: **Users** (CRUD with bcrypt password hashing), **Roles & Permissions Matrix** (live DB toggle), and **Audit Logs**. |
| *Legacy redirects:* `modules/dispatch/index.php`, `modules/picking/index.php`, `modules/packing/index.php`, `modules/warehouse/{floor-plan,locations,qr-codes,transfers}.php`, `dashboard/index.php` | Clean HTTP redirects to their consolidated live module pages so no old bookmarks or links ever break. |

#### 6. `api/` — Backend JSON REST Endpoints
| Endpoint | Methods & Responsibilities |
|---|---|
| `api/auth.php` | `POST` login (username or email), forgot-password token generation, logout. |
| `api/dashboard/index.php` | `GET` all 14 live KPIs, 6 Chart.js datasets, recent transactions, audit feed, and open alerts. |
| `api/products/index.php` | `GET` list/filter/single product detail; `POST` create, edit, image upload, deactivate (unique SKU check). |
| `api/inventory/index.php` | `GET` stock balances, transfers, ledger, reorder/expiry lists; `POST` atomic stock transfer (`transfer`) & permissioned stock adjustment (`adjust`). |
| `api/warehouse/index.php` | `GET` warehouse, 10 zones, 30+ locations, or single location lookup by ID/QR code; `POST` create/edit location (blocks `Z01`-`Z10` codes & duplicates). |
| `api/warehouse/putaway.php` | `GET` QC-accepted queue with recommended storage bins; `POST` confirm put-away with capacity validation. |
| `api/warehouse/qr.php` | `GET` authenticated SVG QR code renderer & `?download=1` file download endpoint. |
| `api/procurement/index.php` | `GET` suppliers & POs with line items; `POST` save supplier, create multi-line PO, transition PO approval/close/cancel status. |
| `api/receiving/index.php` | `GET` approved POs, receiving bays, GRN history; `POST` record partial/full delivery, stage in `REC` quarantine hold, update PO status. |
| `api/quality-control/index.php` | `GET` uninspected GRN items & QC history; `POST` submit inspection with strict reconciliation + evidence upload. |
| `api/orders/index.php` | `GET` customers, orders, picks, packing, dispatches; `POST` add customer, create order + FIFO reserve + generate picking tasks, cancel & release reservations, confirm pick, pack order. |
| `api/dispatch/index.php` | `POST` confirm outbound dispatch, fulfil active reservations, and deduct physical stock atomically. |
| `api/returns/index.php` | `GET` returns & quarantine holds; `POST` register return into quarantine, resolve quarantine (`Released` or `Damaged`). |
| `api/production/index.php` | `GET` BOMs, production orders, live MRP table; `POST` create BOM, create production order, issue components (with wastage), complete production into `FG`. |
| `api/notifications/index.php` | `GET` refreshes & lists alerts; `POST` acknowledge single or all alerts. |
| `api/reports/index.php` | `GET` 5 KPIs + 12 filtered reports in JSON or downloadable `?format=csv`. |
| `api/administration/index.php` | `GET` users, roles, permissions, audit logs; `POST` save user, update role permission matrix. |
| *Legacy v0 stubs:* flat `api/{hardware,inventory,orders,receiving,reports,returns,warehouse}.php` | Retained from initial project scaffolding; all active UI modules call the modular `api/<module>/index.php` endpoints above. |

#### 7. `assets/` — Stylesheets, Scripts, Fonts & Brand Art
| Folder / File | Purpose |
|---|---|
| `assets/css/input.css` | Tailwind CSS source file with `design.md` OKLCH custom properties. |
| `assets/css/output.css` | Precompiled, production-ready stylesheet loaded by all dashboard and module pages (works immediately without running npm). |
| `assets/css/auth.css` & `components.css` | Split-screen authentication layout, `@font-face` rules for `Plus Jakarta Sans`, and bottom-right dark `SiwmsToast` styling. |
| `assets/js/app.js` | Shared Vanilla JS core (`SiwmsApp.api()`, CSRF header injection, modal manager, confirmation dialogs, sidebar collapse/mobile drawer, `⌘K` search, NGN/qty formatters, badge renderer). |
| `assets/js/notifications.js` | GSAP-animated dark bottom-right toast stack (`SiwmsToast.show()`) with reduced-motion CSS fallback. |
| `assets/js/auth.js` | Login/forgot-password validation, password reveal toggle, showcase carousel, and interactive isometric `BackgroundCubesGrid` `<canvas>` physics simulation. |
| `assets/js/{dashboard,products,inventory,warehouse,procurement,receiving,orders,production,reports}.js` | Dedicated ES6 Vanilla JS controllers for each operational module (Chart.js, 2D SVG map, Three.js 3D warehouse, html5-qrcode scanner, dynamic forms, CSV triggers). |
| `assets/fonts/` | Self-hosted `Plus Jakarta Sans` (and auxiliary WOFF2 fonts) so typography loads offline without external Google Fonts calls. |
| `assets/images/` | `brand-mark.svg`, `favicon.svg`, `meridian-logo.svg`, and background visuals. |

#### 8. `database/`, `storage/`, `tests/`, `hardware/` & `services/`
| Folder / File | Purpose |
|---|---|
| `database/schema.sql` | **Official schema** — creates `SIWMS_database` and all **38 InnoDB tables** with primary keys, foreign keys, unique constraints, and `CHECK` constraints (automatically cleans up any legacy v0 prototype tables). |
| `database/seed.sql` | **Official seed dataset** — inserts 3 roles, 24 permissions, 4 users, 1 Lagos central warehouse, 10 approved zones, 30 locations, 6 categories, 7 UOMs, 3 Nigerian suppliers, 15 industrial products in NGN, batches, stock balances, POs, GRNs, inspections, customer orders, BOMs, production orders, returns, notifications, and audit logs. |
| `database/SIWMS_database.sql` & `seeds.sql` | Legacy v0 prototype dump/stub — **do not import these**; always use `schema.sql` + `seed.sql`. |
| `storage/{product-images,documents,qr-codes}/` | Writable runtime folders for uploaded product images, QC inspection evidence (JPG/PNG/PDF), and cached QR exports. |
| `tests/run_tests.php` | Automated CLI test suite verifying domain rules, 38-table schema, QR SVG encoding, zero `Z01`-`Z10` violations, negative-stock rejection, capacity checks, and bcrypt credentials. |
| `hardware/esp32/` & `services/` | Optional embedded ESP32 barcode-scanner C++ files and service stubs kept from early hardware prototyping. |

---

## 6. Database Overview (All 38 Tables)

All tables live inside `SIWMS_database` using **InnoDB** (`utf8mb4_unicode_ci`) for full ACID transaction safety:

| Domain | Tables (38 Total) |
|---|---|
| **Auth & RBAC (4)** | `users`, `roles`, `permissions`, `role_permissions` |
| **Warehouse Structure (3)** | `warehouses`, `zones`, `locations` |
| **Catalogue & Suppliers (5)** | `product_categories`, `units_of_measurement`, `products`, `suppliers`, `product_suppliers` |
| **Procurement & QC (6)** | `purchase_orders`, `purchase_order_items`, `goods_receipts`, `goods_receipt_items`, `inspections`, `inspection_items` |
| **Inventory & Ledger (5)** | `batches`, `stock_balances`, `inventory_transactions`, `stock_reservations`, `stock_transfers` |
| **Orders, Dispatch & Returns (8)** | `customers`, `customer_orders`, `customer_order_items`, `picking_tasks`, `packing_records`, `dispatches`, `returns`, `quarantine_records` |
| **Manufacturing & MRP (5)** | `bills_of_materials`, `bom_items`, `production_orders`, `production_materials`, `production_outputs` |
| **Monitoring & Audit (2)** | `notifications`, `audit_logs` |

---

## 7. Platform-by-Platform Setup Guides

Choose the guide for your operating system below. Every command is provided verbatim so you can copy and paste.

---

### Option 1: Windows Setup (XAMPP)

#### Step 1: Install XAMPP for Windows
1. Download **XAMPP for Windows** (PHP **8.2** or **8.3+**) from [https://www.apachefriends.org](https://www.apachefriends.org).
2. Run the installer and install to the default path `C:\xampp` (avoid `C:\Program Files` to prevent Windows UAC permission headaches).
3. Ensure **Apache**, **MySQL**, **PHP**, and **phpMyAdmin** are checked during installation.

#### Step 2: Place the Project Inside `htdocs`
Open **PowerShell** (or Git Bash) and clone or copy the project into `C:\xampp\htdocs\MERIDIAN-INDUSTRIAL-SUPPLIES-LTD`:
```powershell
cd C:\xampp\htdocs
git clone <your-repo-url> MERIDIAN-INDUSTRIAL-SUPPLIES-LTD
cd MERIDIAN-INDUSTRIAL-SUPPLIES-LTD
```
*(If you downloaded a ZIP archive, extract it so `index.php` sits directly at `C:\xampp\htdocs\MERIDIAN-INDUSTRIAL-SUPPLIES-LTD\index.php`.)*

#### Step 3: Verify Apache `.htaccess` & `mod_rewrite` Settings
1. Open `C:\xampp\apache\conf\httpd.conf` in Notepad or VS Code.
2. Search for `mod_rewrite` and make sure this line does **not** start with `#`:
   ```apache
   LoadModule rewrite_module modules/mod_rewrite.so
   ```
3. Search for `<Directory "C:/xampp/htdocs">` and confirm `AllowOverride All` is set inside that block:
   ```apache
   <Directory "C:/xampp/htdocs">
       Options Indexes FollowSymLinks Includes ExecCGI
       AllowOverride All
       Require all granted
   </Directory>
   ```
4. Save the file.

#### Step 4: Start Apache & MySQL
1. Open **XAMPP Control Panel** (run as Administrator if Windows prompts for ports).
2. Click **Start** next to **Apache** (turns green, ports `80, 443`).
3. Click **Start** next to **MySQL** (turns green, port `3306`).

#### Step 5: Import the Database (`schema.sql` then `seed.sql`)
**Method A — PowerShell CLI (Fastest):**
```powershell
cmd /c "C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -u root < C:\xampp\htdocs\MERIDIAN-INDUSTRIAL-SUPPLIES-LTD\database\schema.sql"
cmd /c "C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -u root < C:\xampp\htdocs\MERIDIAN-INDUSTRIAL-SUPPLIES-LTD\database\seed.sql"
```
*(Note: `cmd /c` is used because PowerShell does not support `<` input redirection directly. If your MySQL `root` user has a password, add `-p` after `-u root`.)*

**Method B — phpMyAdmin Browser GUI:**
1. Open **`http://localhost/phpmyadmin`** in your browser.
2. Click the **Import** tab at the top.
3. Click **Choose File**, select `C:\xampp\htdocs\MERIDIAN-INDUSTRIAL-SUPPLIES-LTD\database\schema.sql`, and click **Import** (or **Go**).
4. In the left sidebar, click **`SIWMS_database`**, click **Import** again, select `database\seed.sql`, and click **Import**.
5. Confirm **`SIWMS_database`** now shows **38 tables**.

#### Step 6: Create & Configure `.env`
In PowerShell inside the project folder:
```powershell
Copy-Item .env.example .env
```
Open `.env` in a text editor and verify the Windows settings (keep `SIWMS_DB_SOCKET=` empty on Windows!):
```dotenv
SIWMS_APP_NAME="Meridian SIWMS"
SIWMS_APP_ENV=local
SIWMS_APP_URL=http://localhost/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD
SIWMS_APP_KEY=6ae42301f2c953b95d7da73522eeedaeaa39dc41f6d655af97e92dce05e74828
SIWMS_CURRENCY=NGN
SIWMS_TIMEZONE=Africa/Lagos

SIWMS_DB_HOST=127.0.0.1
SIWMS_DB_PORT=3306
SIWMS_DB_NAME=SIWMS_database
SIWMS_DB_USER=root
SIWMS_DB_PASS=
SIWMS_DB_CHARSET=utf8mb4
SIWMS_DB_SOCKET=
```

#### Step 7: Run Tests & Open the App
```powershell
C:\xampp\php\php.exe tests\run_tests.php
```
Expected output: `13 passed, 0 failed, 0 skipped`.
Open your browser to **`http://localhost/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/`**.

---

### Option 2: macOS Setup (XAMPP or Homebrew)

#### Path A — XAMPP for macOS (Recommended)

1. **Install XAMPP:** Download XAMPP for macOS (PHP 8.2 / 8.3+) from [https://www.apachefriends.org](https://www.apachefriends.org) and install it into `/Applications/XAMPP`.
2. **Place the Project in `htdocs`:**
   ```bash
   cd /Applications/XAMPP/xamppfiles/htdocs
   git clone <your-repo-url> MERIDIAN-INDUSTRIAL-SUPPLIES-LTD
   cd MERIDIAN-INDUSTRIAL-SUPPLIES-LTD
   ```
3. **Ensure Apache Allows `.htaccess`:**
   Check `/Applications/XAMPP/xamppfiles/etc/httpd.conf` and verify `LoadModule rewrite_module modules/mod_rewrite.so` is uncommented and `<Directory "/Applications/XAMPP/xamppfiles/htdocs">` contains `AllowOverride All`.
4. **Make Runtime Upload Folders Writable by Apache (`daemon` user on macOS XAMPP):**
   ```bash
   mkdir -p storage/product-images storage/documents storage/qr-codes
   chmod -R 775 storage
   ```
   *(If Apache still reports permission denied when uploading product images or QC files, run `chmod -R 777 storage` for local development.)*
5. **Start Apache & MySQL:**
   Open **manager-osx** (`/Applications/XAMPP/manager-osx.app`) → **Manage Servers** tab → click **Start All** (wait until both **Apache Web Server** and **MySQL Database** turn green).
   Or via Terminal:
   ```bash
   sudo /Applications/XAMPP/xamppfiles/xampp start
   ```
6. **Import the Database (`schema.sql` + `seed.sql`):**
   ```bash
   /Applications/XAMPP/xamppfiles/bin/mysql -h 127.0.0.1 -u root < database/schema.sql
   /Applications/XAMPP/xamppfiles/bin/mysql -h 127.0.0.1 -u root < database/seed.sql
   ```
   *(You can also import both files in order via `http://localhost/phpmyadmin`.)*
7. **Create `.env`:**
   ```bash
   cp .env.example .env
   ```
   Generate a fresh random app key if desired:
   ```bash
   /Applications/XAMPP/xamppfiles/bin/php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"
   ```
   Keep `SIWMS_DB_HOST=127.0.0.1` and `SIWMS_DB_SOCKET=` empty (or set `SIWMS_DB_SOCKET=/Applications/XAMPP/xamppfiles/var/mysql/mysql.sock` if you prefer Unix socket connections).
8. **Verify & Launch:**
   ```bash
   /Applications/XAMPP/xamppfiles/bin/php tests/run_tests.php
   ```
   Open **`http://localhost/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/`** in Safari or Chrome.

#### Path B — macOS Homebrew (No XAMPP Required)

If you prefer native macOS Homebrew tooling:
1. Install PHP 8.3 and MariaDB (or MySQL):
   ```bash
   brew install php@8.3 mariadb
   brew services start mariadb
   ```
2. Import the database:
   ```bash
   mysql -h 127.0.0.1 -u root < database/schema.sql
   mysql -h 127.0.0.1 -u root < database/seed.sql
   ```
3. Configure `.env` (`cp .env.example .env`, set `SIWMS_DB_HOST=127.0.0.1`, `SIWMS_DB_USER=root`, and your password if any).
4. Start PHP's built-in development server from the project root:
   ```bash
   php -S 127.0.0.1:8000
   ```
   Open **`http://127.0.0.1:8000/login.php`** (note: `appBaseUrl()` automatically detects root serving when run via `php -S`).

---

### Option 3: Linux Setup (Ubuntu/Debian/Fedora Native LAMP or XAMPP)

#### Path A — Native LAMP Stack (Ubuntu / Debian)

1. **Install Apache, PHP 8.2/8.3, Required Extensions & MariaDB:**
   ```bash
   sudo apt update
   sudo apt install -y apache2 mariadb-server php php-mysql php-mbstring php-fileinfo php-json libapache2-mod-php git
   ```
   *(On **Fedora / RHEL / Rocky**, run: `sudo dnf install -y httpd mariadb-server php php-mysqlnd php-mbstring php-json git` and enable `httpd` + `mariadb` via `systemctl`.)*

2. **Enable Apache `mod_rewrite` & Start Services:**
   ```bash
   sudo a2enmod rewrite
   sudo systemctl enable --now apache2 mariadb
   ```

3. **Clone into `/var/www/html` & Set Permissions:**
   ```bash
   cd /var/www/html
   sudo git clone <your-repo-url> MERIDIAN-INDUSTRIAL-SUPPLIES-LTD
   cd MERIDIAN-INDUSTRIAL-SUPPLIES-LTD
   sudo mkdir -p storage/product-images storage/documents storage/qr-codes
   sudo chown -R www-data:www-data storage
   sudo chmod -R 775 storage
   ```
   *(On Fedora/RHEL, Apache runs as `apache:apache` instead of `www-data:www-data`, and you may need `sudo chcon -R -t httpd_sys_rw_content_t storage` if SELinux is enforcing.)*

4. **Allow `.htaccess` Overrides in Apache:**
   Create `/etc/apache2/conf-available/meridian-siwms.conf`:
   ```apache
   <Directory /var/www/html/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD>
       AllowOverride All
       Require all granted
   </Directory>
   ```
   Enable it and reload Apache:
   ```bash
   sudo a2enconf meridian-siwms
   sudo systemctl reload apache2
   ```

5. **Create a Dedicated MySQL User & Import the Database:**
   *(Ubuntu MariaDB uses `unix_socket` auth for `root` by default, so creating a password-authenticated local user is the cleanest approach.)*
   ```bash
   sudo mysql -e "CREATE USER IF NOT EXISTS 'siwms_user'@'127.0.0.1' IDENTIFIED BY 'SiwmsLocalPass123!'; GRANT ALL PRIVILEGES ON SIWMS_database.* TO 'siwms_user'@'127.0.0.1'; FLUSH PRIVILEGES;"
   sudo mysql < database/schema.sql
   sudo mysql < database/seed.sql
   ```

6. **Configure `.env`:**
   ```bash
   sudo cp .env.example .env
   sudo nano .env
   ```
   Set:
   ```dotenv
   SIWMS_DB_HOST=127.0.0.1
   SIWMS_DB_PORT=3306
   SIWMS_DB_NAME=SIWMS_database
   SIWMS_DB_USER=siwms_user
   SIWMS_DB_PASS=SiwmsLocalPass123!
   SIWMS_DB_CHARSET=utf8mb4
   SIWMS_DB_SOCKET=
   ```

7. **Run Tests & Open in Browser:**
   ```bash
   php tests/run_tests.php
   ```
   Visit **`http://localhost/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/`**.

#### Path B — XAMPP for Linux (`/opt/lampp`)

1. Download and install XAMPP for Linux to `/opt/lampp`.
2. Clone the repository into `/opt/lampp/htdocs/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD`.
3. Ensure `AllowOverride All` is set for `/opt/lampp/htdocs` in `/opt/lampp/etc/httpd.conf` and `storage/` is writable (`chmod -R 777 storage`).
4. Start XAMPP and import the database:
   ```bash
   sudo /opt/lampp/lampp start
   /opt/lampp/bin/mysql -u root < /opt/lampp/htdocs/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/database/schema.sql
   /opt/lampp/bin/mysql -u root < /opt/lampp/htdocs/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/database/seed.sql
   ```
5. Copy `.env.example` to `.env` (you may set `SIWMS_DB_SOCKET=/opt/lampp/var/mysql/mysql.sock` or leave it empty with `SIWMS_DB_HOST=127.0.0.1`).
6. Verify with `/opt/lampp/bin/php tests/run_tests.php` and open **`http://localhost/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/`**.

---

### Optional: Frontend & PHP Developer Tooling (npm / Composer)

Meridian SIWMS works **immediately out-of-the-box** without Node.js or Composer because `assets/css/output.css` is precompiled and `includes/qrcode.php` generates scannable QR SVGs natively.

If you plan to customise Tailwind utility classes or add Composer packages:

```bash
# Optional: Install & rebuild Tailwind CSS
npm install
npm run build:css        # One-off minified build
npm run watch:css        # Live rebuild while editing

# Optional: Install Composer packages (chillerlan/php-qrcode & phpunit)
composer install
```

---

## 8. Demo Login Accounts & Verification Checklist

### Simulated Local Development Credentials

All seven operational roles share the local development password **`Meridian@2026`** (stored as bcrypt hashes in `database/seed.sql`):

| Role | Email | Username | Password |
|---|---|---|---|
| **Administrator** | `admin@meridianindustrial.ng` | `admin` | `Meridian@2026` |
| **Receiving & Quality Control Officer** | `qc@meridianindustrial.ng` | `qc_lead` | `Meridian@2026` |
| **Warehouse Operator** | `operator@meridianindustrial.ng` | `operator` | `Meridian@2026` |
| **Dispatch Rider** | `rider@meridianindustrial.ng` | `rider` | `Meridian@2026` |
| **Procurement Officer** | `procurement@meridianindustrial.ng` | `procurement` | `Meridian@2026` |
| **Production Supervisor** | `production@meridianindustrial.ng` | `production` | `Meridian@2026` |
| **Inventory & Finance Auditor** | `auditor@meridianindustrial.ng` | `auditor` | `Meridian@2026` |

### 60-Second Post-Setup Verification Checklist

1. **`.env` Security Check:** Visit `http://localhost/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/.env` → must return **`403 Forbidden`**.
2. **Sign In:** Visit `http://localhost/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/` → sign in as `admin` / `Meridian@2026`.
3. **Live Dashboard:** Confirm all **14 KPI cards** show live numbers (not `--`) and all **6 Chart.js charts** render smoothly.
4. **2D & 3D Warehouse Maps:** Open **Warehouse Management** → click any bin on the **2D Floor Plan (SVG)**, switch to **3D Warehouse (Three.js)** and drag/click a 3D rack, then open **QR Labels & Scanner** and click **Inspect** on any bin.
5. **End-to-End Flow Test:** Try approving `PO-2026-0003` in **Procurement**, receiving it in **Goods Receiving**, inspecting it in **Quality Control**, putting it away in **Put-away Management**, and exporting a CSV in **Reports & Analytics**.
6. **RBAC Check:** Sign out and sign in as `operator` (`Meridian@2026`) → verify **Administration** is hidden from the sidebar and directly visiting `modules/administration/index.php` shows **403 Access Denied**.

---

## 9. Running Automated Tests

Run the built-in PHP QA suite (replace `php` with your platform's PHP binary if not on `PATH`):

- **Windows (XAMPP):** `C:\xampp\php\php.exe tests\run_tests.php`
- **macOS (XAMPP):** `/Applications/XAMPP/xamppfiles/bin/php tests/run_tests.php`
- **Linux (LAMP):** `php tests/run_tests.php`
- **Linux (XAMPP):** `/opt/lampp/bin/php tests/run_tests.php`

The suite verifies:
- All 10 approved descriptive warehouse zones (and zero `Z01`-`Z10` legacy codes)
- Default `NGN` currency configuration
- Native PHP QR Code SVG generation
- All 38 InnoDB tables present in both `database/schema.sql` and your live MySQL server
- At least 15 simulated industrial products seeded
- Strict rejection of negative stock operations
- Strict rejection of capacity-exceeding put-away/transfer operations
- Bcrypt verification of administrator credentials

---

## 10. Troubleshooting Common Issues (Every Platform)

| Problem | Likely Cause | Fix |
|---|---|---|
| **Visiting `/` gives 404 or directory listing** | Apache `mod_rewrite` disabled or `AllowOverride None` | Enable `mod_rewrite`, set `AllowOverride All` for `htdocs` / `/var/www/html`, and restart Apache. |
| **`.env` is readable in the browser (not 403)** | `.htaccess` is ignored by Apache | Confirm `AllowOverride All` in Apache config and restart Apache. |
| **MySQL `ERROR 2002` / `Unable to connect to SIWMS database`** | MySQL stopped, wrong host/socket, or bad password in `.env` | Start MySQL in XAMPP/systemd. Set `SIWMS_DB_HOST=127.0.0.1` and leave `SIWMS_DB_SOCKET=` empty on Windows/TCP. |
| **MySQL `errno 150` when importing `schema.sql`** | Stale prototype tables from an older database import | Always import the latest `database/schema.sql` (it drops legacy v0 tables automatically) followed by `database/seed.sql`. |
| **Apache won't start on Windows (Port 80 in use)** | IIS, Skype, or another web server is using port 80 | In XAMPP Control Panel → Apache **Config** → `httpd.conf`, change `Listen 80` to `Listen 8080` and access via `http://localhost:8080/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/`. |
| **MySQL won't start (Port 3306 in use)** | Another local MySQL/MariaDB instance is already running | Stop the conflicting service (`brew services stop mysql` on macOS, `services.msc` on Windows, `systemctl stop mysql` on Linux) or update `SIWMS_DB_PORT` in `.env`. |
| **Product image or QC evidence upload fails** | `storage/` directory isn't writable by Apache | Run `chmod -R 775 storage` (and `chown -R www-data:www-data storage` on Linux). |
| **Camera QR scanner says permission denied** | Browsers only allow webcam access on `localhost` or `HTTPS` | Open the app via `http://localhost/...` (not a raw LAN IP over HTTP), or use the **Manual Location Lookup** input right next to the camera button. |
| **CSRF token error on form submit** | Browser cookies disabled or stale tab after server restart | Refresh the page (`Cmd+R` / `Ctrl+R`) to receive a fresh session CSRF token and retry. |
| **Hosted inside a different folder name** | `.htaccess` `RewriteBase` still points to `/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/` | Update `RewriteBase /your-folder-name/` (or `RewriteBase /` for a VirtualHost root) in `.htaccess`. |

---

## 11. Glossary of All Abbreviations, Acronyms & Code Prefixes

Every abbreviation, operational code, document prefix, and technical acronym used anywhere in Meridian SIWMS is explained in plain English below.

### A. Warehouse, Inventory & Manufacturing Abbreviations

| Abbreviation | Full Term | Plain-English Meaning in Meridian SIWMS |
|---|---|---|
| **SIWMS** | Smart Inventory and Warehouse Management System | The full enterprise software platform managing Meridian Industrial Supplies Ltd.'s warehouse, procurement, manufacturing, and distribution operations. |
| **SKU** | Stock Keeping Unit | A unique product code (e.g., `MIS-RAW-001`) that identifies a single specific item in the catalogue. Duplicate SKUs are strictly blocked. |
| **UOM** | Unit of Measurement | How a product is counted or measured (`PCS` = Pieces, `KG` = Kilograms, `LTR` = Litres, `SET` = Sets, `UNIT` = Units, `BOX` = Boxes, `MTR` = Metres). |
| **PO** | Purchase Order | An official buying order sent to a supplier listing products, quantities, NGN unit prices, 7.5% VAT, and expected delivery date. |
| **SO** | Sales Order (Customer Order) | A customer's order requesting finished goods or parts from the warehouse. |
| **GRN** | Goods Receipt Note | Official warehouse intake document generated when a supplier truck delivers items against an approved PO (supports partial deliveries). |
| **QC** | Quality Control | The inspection process where received goods are checked and reconciled (`Accepted + Damaged + Quarantined = Inspected`). |
| **QA** | Quality Assurance | End-to-end testing and verification checks (including `tests/run_tests.php`) confirming business rules work reliably. |
| **FIFO** | First-In, First-Out | Stock allocation method that picks the oldest batch (or earliest expiring batch) first when fulfilling customer orders. |
| **BOM** | Bill of Materials | A versioned manufacturing recipe listing every raw material, component, quantity, and scrap percentage needed to build one finished product. |
| **MRP** | Material Requirements Planning | Automated calculation comparing open production demand against available stock, reserved stock, and incoming POs to detect component shortages before manufacturing starts. |
| **WIP** | Work in Progress | Partially fabricated assemblies currently on the factory floor (e.g., welded pump skid base frames awaiting motor installation). |
| **FG** | Finished Goods | Completed, quality-checked industrial machines ready to be sold and dispatched to customers. |
| **MRO** | Maintenance, Repair, and Operations | Spare parts and preventive maintenance supplies (e.g., Viton hydraulic seal kits) used to service machinery. |
| **RMA** | Return Merchandise Authorization | A customer return record. All returned goods enter Quarantine first and never automatically become sellable stock. |
| **QRN** | Quarantine Record Number | Tracking reference for stock held in isolation (from a failed QC inspection or customer return) until released or marked damaged. |
| **KPI** | Key Performance Indicator | Executive performance metric calculated live from MySQL (e.g., Inventory Accuracy %, Warehouse Utilisation %, Order Fulfilment Rate %, Stockout Rate %, Inventory Turnover). |
| **NGN (`₦`)** | Nigerian Naira | Default currency used for all product unit costs, inventory valuations, purchase orders, and customer orders. |
| **VAT** | Value Added Tax | Nigerian standard `7.5%` tax automatically calculated on Purchase Orders. |
| **MIS** | Meridian Industrial Supplies | Company prefix used in warehouse and SKU codes (e.g., `MIS-LAG-01` for Lagos Central Warehouse, `MIS-FG-001` for Finished Good #1). |

### B. Warehouse Zone Codes & Location Segments

| Code | Full Name | Role in Location Codes (`ZONE-AISLE-RACK-SHELF-BIN`) |
|---|---|---|
| **REC** | Receiving & Unloading Area | Inbound truck dock bays (e.g., `REC-DOCK01`). |
| **QC** | Quality Inspection Area | Dedicated inspection benches (e.g., `QC-BENCH01`). |
| **RAW** | Raw Materials Storage | Heavy racking for steel, aluminium, and polymers (e.g., `RAW-A01-R02-S03-B04`). |
| **COMP** | Components & Parts Storage | Precision bearings, valves, motors, fasteners, consumables (e.g., `COMP-A02-R01-S02-B03`). |
| **FG** | Finished Goods Storage | Completed industrial units ready for allocation (e.g., `FG-A01-R03-S01-B02`). |
| **PROD** | Production Supply Area | Shop-floor staging bays feeding assembly lines (e.g., `PROD-LINE01-S01-B01`). |
| **PICK** | Order Picking Area | Fast-access FIFO picking lanes (e.g., `PICK-A01-B05`). |
| **PACK** | Packing & Labelling Area | Order consolidation and crating stations (e.g., `PACK-STN01`). |
| **DISP** | Dispatch & Loading Area | Outbound haulage loading bays (e.g., `DISP-DOCK01`). |
| **RET** | Returns & Quarantine Area | Physically isolated hold & damage bays (e.g., `RET-HOLD01`, `RET-DAMAGE01`). |
| **A / R / S / B** | Aisle / Rack / Shelf / Bin | Physical rack address coordinates inside storage zones (e.g., `A01-R02-S03-B04` = Aisle 1, Rack 2, Shelf 3, Bin 4). |
| **DOCK / BENCH / STN / LINE / HOLD / DMG** | Functional Bay Types | Non-racked operational bays: Loading Dock, QC Bench, Packing Station, Production Line, Quarantine Hold, and Damaged Hold. |

### C. System-Generated Reference Number Prefixes

| Prefix | Example | Document / Record Type |
|---|---|---|
| `SUP-` | `SUP-LAG-001` | Supplier master code |
| `CUS-` | `CUS-NG-001` | Customer master code |
| `PO-` | `PO-2026-0001` | Purchase Order |
| `GRN-` | `GRN-2026-0001` | Goods Receipt Note (incoming delivery) |
| `QC-` | `QC-2026-0001` | Quality Control Inspection record |
| `BTH-` | `BTH-RAW01-2610` | Inventory batch / lot number |
| `TXN-` | `TXN-2026-0001` | Immutable inventory movement ledger entry |
| `TRF-` | `TRF-2026-0001` | Bin-to-bin stock transfer |
| `SO-` | `SO-2026-0001` | Customer Sales Order |
| `RES-` | `RES-2026-0001` | FIFO stock reservation for an order |
| `PCK-` | `PCK-2026-0001` | Warehouse picking task |
| `PKG-` | `PKG-2026-0001` | Packing & crating record |
| `DSP-` | `DSP-2026-0001` | Outbound dispatch & waybill confirmation |
| `RMA-` | `RMA-2026-0001` | Customer return record |
| `QRN-` | `QRN-2026-0001` | Quarantine hold record |
| `BOM-` | `BOM-HPU-550-V1` | Bill of Materials recipe |
| `PRD-` | `PRD-2026-0001` | Manufacturing Production Order |
| `OUT-` | `OUT-2026-0001` | Production completion / finished goods output record |

### D. Software, Security & Technical Acronyms

| Acronym | Full Term | What It Does in This Project |
|---|---|---|
| **API / REST** | Application Programming Interface / Representational State Transfer | The backend PHP JSON endpoints in `api/` that the browser calls via `fetch()` without reloading the whole page. |
| **JSON** | JavaScript Object Notation | Standard response format (`{ "success": true, "message": "...", "data": {} }`) used between PHP and JavaScript. |
| **PDO** | PHP Data Objects | PHP's secure database interface used with **prepared statements** to completely prevent SQL injection. |
| **InnoDB & ACID** | InnoDB Storage Engine / Atomicity, Consistency, Isolation, Durability | MySQL's transactional engine ensuring stock balances, location utilisation, and ledger entries either all succeed together or all roll back on error. |
| **RBAC** | Role-Based Access Control | Security system restricting pages and API endpoints based on a user's assigned role (`Administrator`, `Dispatch Rider`, `Warehouse Operator`, etc.). |
| **CSRF** | Cross-Site Request Forgery | Security attack prevented by verifying a unique per-session `X-CSRF-Token` header on every `POST` request. |
| **BCRYPT** | Blowfish Cryptographic Hash | One-way password hashing algorithm (`password_hash()` / `password_verify()`) so plaintext passwords are never stored in MySQL. |
| **QR / SVG** | Quick Response Code / Scalable Vector Graphics | Crisp vector barcodes generated by `includes/qrcode.php` (and vector 2D floor plans) that stay razor-sharp at any print or screen zoom size. |
| **CSV** | Comma-Separated Values | Spreadsheet-ready export format supported by all 12 reports in `modules/reports/index.php` (opens directly in Excel or Google Sheets). |
| **UI / UX / HIG** | User Interface / User Experience / Human Interface Guidelines | Visual and interaction standards documented in `design.md` (combining OKLCH steel neutrals with Apple HIG 44px button ergonomics and whitespace). |
| **OKLCH** | Oklab Lightness, Chroma, Hue | Perceptually uniform CSS colour model used across the auth and dashboard stylesheets for crisp, accessible contrast. |
| **XAMPP / LAMP** | Cross-Platform (or Linux) Apache, MySQL/MariaDB, PHP, Perl | Local web server stacks used to run Meridian SIWMS on Windows, macOS, and Linux. |
| **CLI** | Command-Line Interface | Terminal / PowerShell commands used for importing SQL files and running `php tests/run_tests.php`. |
| **MIME** | Multipurpose Internet Mail Extensions | File content-type inspection (`finfo`) used during uploads to ensure only genuine JPG/PNG/WebP images or PDFs are accepted. |
| **ESP32** | Espressif 32-bit Wi-Fi Microcontroller | Optional embedded hardware scaffold in `hardware/esp32/` for physical floor barcode scanners. |
