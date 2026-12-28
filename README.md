<div align="center">

<img src="assets/images/brand-mark.svg" alt="Meridian SIWMS Logo" width="64" height="64" />

# Meridian SIWMS
### Smart Inventory & Warehouse Management System — Meridian Industrial Supplies Ltd. (Lagos, Nigeria)

[![PHP 8.2+](https://img.shields.io/badge/PHP-8.2%20%2F%208.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL / MariaDB](https://img.shields.io/badge/MySQL%20%2F%20MariaDB-38%20InnoDB%20Tables-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind%20CSS-Precompiled-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)](https://tailwindcss.com/)
[![Vanilla JS](https://img.shields.io/badge/JavaScript-ES6%2B%20Vanilla-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)](https://developer.mozilla.org/)
[![Three.js](https://img.shields.io/badge/Warehouse-2D%20SVG%20%2B%203D%20Three.js-000000?style=for-the-badge&logo=threedotjs&logoColor=white)](https://threejs.org/)
[![QA Verified](https://img.shields.io/badge/QA%20Checks-100%2F100%20Passing-16A34A?style=for-the-badge)](tests/test-report/TEST_REPORT.md)

<p>
  <strong>An integrated enterprise warehouse, procurement, quality control, manufacturing (MRP), and distribution platform running on one unified relational MySQL/MariaDB database in Nigerian Naira (<code>NGN</code> / <code>₦</code>).</strong>
</p>

<p>
  <a href="#technology-stack--stack-deviation-notice"><strong>Stack Notice</strong></a> &middot;
  <a href="#1-all-user-accounts-authentication--rbac"><strong>All Users &amp; Auth</strong></a> &middot;
  <a href="#2-the-operational-flow--explained-simply"><strong>Simple Flow</strong></a> &middot;
  <a href="#4-complete-folder--file-guide"><strong>Files &amp; Folders</strong></a> &middot;
  <a href="#6-platform-by-platform-setup-guides"><strong>Setup Guides</strong></a> &middot;
  <a href="#8-qa--automated-test-suite"><strong>Test Report</strong></a> &middot;
  <a href="#10-glossary-of-all-abbreviations-acronyms--code-prefixes"><strong>Glossary</strong></a>
</p>

</div>

---

> [!NOTE]
> **Simulated Demonstration Data:** All seeded suppliers, customers, 15 industrial products, 30 bin locations, stock balances, orders, BOMs, and demo operator accounts in `database/seed.sql` are clearly identified **simulated data** for local testing, training, and academic demonstration.

---

## Quick Highlights (Bootstrap-Style Feature Grid)

<table>
  <tr>
    <td width="50%" valign="top">
      <h4>&#128274; Enterprise Auth, RBAC &amp; Hardening</h4>
      <ul>
        <li>Bcrypt password hashing, hardened <code>SIWMS_SESSION</code> cookies, 30-min idle timeout &amp; UA binding</li>
        <li><strong>7 roles / 24 granular permissions</strong> enforced server-side on every page &amp; API</li>
        <li>CSRF tokens, 5-attempt login rate limiting (<code>HTTP 429</code>), CSP headers, CSV formula sanitization &amp; upload RCE blocking</li>
      </ul>
    </td>
    <td width="50%" valign="top">
      <h4>&#127981; End-to-End Warehouse &amp; MRP</h4>
      <ul>
        <li>Procurement POs (7.5% VAT), partial GRNs, strict QC reconciliation (<code>Acc + Dmg + Qrn = Insp</code>) &amp; smart Put-away</li>
        <li>Live <strong>2D SVG Floor Plan</strong>, <strong>fully labelled 3D Three.js Warehouse</strong> &amp; native PHP QR Code labels + scanner</li>
        <li>Versioned BOMs, live MRP shortage engine, FIFO order reservations, dispatch-only stock deduction &amp; 12 CSV reports</li>
      </ul>
    </td>
  </tr>
</table>

---

## Technology Stack & Stack Deviation Notice

> [!IMPORTANT]
> **Stack Deviation Disclosure:** Although an earlier project specification listed **React + Vite + Plain CSS + Python (FastAPI) + PostgreSQL 16**, **this repository is intentionally implemented with Native PHP 8.2/8.3+ (PDO), MySQL 8.0+ / MariaDB 10.4+ (InnoDB), HTML5, Tailwind CSS, and Vanilla ES6+ JavaScript** for direct Apache/XAMPP compatibility, zero-bundler local startup, and atomic SQL transaction control.

| Architectural Layer | Originally Approved Stack | Actual Implemented Stack (This Repository) |
|---|---|---|
| **Frontend** | React with JavaScript | **HTML5 + Vanilla JavaScript (ES6+)** with Fetch API, Chart.js, Lucide Icons, SVG (2D map), Three.js (3D model), `html5-qrcode`, GSAP |
| **Build Tool** | Vite | **No bundler required to run** (optional Node.js/npm Tailwind CLI via `package.json`) |
| **Styling** | Plain CSS | **Tailwind CSS** (`assets/css/input.css` → precompiled `assets/css/output.css`) blended with OKLCH steel-neutral design tokens (`assets/css/auth.css`, `assets/css/components.css`) |
| **Backend** | Python with FastAPI | **Native PHP 8.2 / 8.3+ (PDO)** REST JSON APIs (`api/`), PHP Sessions, bcrypt hashing, RBAC & CSRF |
| **Database** | PostgreSQL 16 | **MySQL 8.0+ / MariaDB 10.4+ (InnoDB)** — 38 integrated relational tables with FK & `CHECK` constraints |
| **Server / Runtime** | Uvicorn + Node dev server | **Apache HTTP Server (XAMPP / LAMP)** with hardened `.htaccess` & `mod_rewrite` |

---

## 1. All User Accounts, Authentication & RBAC

### 1.1 Complete Seeded User Directory (All 8 Accounts in `database/seed.sql`)

You can sign in at **`login.php`** using **either the Username or the Work Email**. All seven demonstration role accounts share the local development password **`Meridian@2026`** (bcrypt-hashed in MySQL).

| ID | Full Name | Role (`role_code`) | Department | Username | Work Email | Password |
|---:|---|---|---|---|---|---|
| `1` | Chukwuemeka Okafor [Demo] | **Administrator** (`ADMIN`) | Operations Management | `admin` | `admin@meridianindustrial.ng` | `Meridian@2026` |
| `2` | Amina Yusuf [Demo] | **Receiving & Quality Control Officer** (`RECEIVING_QC`) | Receiving & Quality Control | `qc_lead` | `qc@meridianindustrial.ng` | `Meridian@2026` |
| `3` | Babajide Adeyemi [Demo] | **Warehouse Operator** (`WAREHOUSE_OP`) | Warehouse Floor Operations | `operator` | `operator@meridianindustrial.ng` | `Meridian@2026` |
| `4` | Meridian System Admin | **Administrator** (`ADMIN`) | IT & Systems | `ghost` | `ghost@meridiansupplies.com` | *(Preserved bcrypt hash from original DB; reset anytime via Administration → Users)* |
| `5` | Tunde Adesina [Demo] | **Dispatch Rider** (`DISPATCH_RIDER`) | Dispatch & Fleet Logistics | `rider` | `rider@meridianindustrial.ng` | `Meridian@2026` |
| `6` | Funke Ogunleye [Demo] | **Procurement Officer** (`PROCUREMENT`) | Procurement & Supply Chain | `procurement` | `procurement@meridianindustrial.ng` | `Meridian@2026` |
| `7` | Engr. Segun Balogun [Demo] | **Production Supervisor** (`PROD_SUPERVISOR`) | Manufacturing & Assembly | `production` | `production@meridianindustrial.ng` | `Meridian@2026` |
| `8` | Kemi Olatunji [Demo] | **Inventory & Finance Auditor** (`AUDITOR`) | Internal Audit & Finance | `auditor` | `auditor@meridianindustrial.ng` | `Meridian@2026` |

### 1.2 Role Permission Scopes (7 Roles · 24 Permissions)

Administrators can also create **custom roles** (`+ Add Role`) and toggle any permission live inside **Administration → Roles & Permissions**.

| Role | Perms | Permitted Modules & Actions |
|---|---:|---|
| **Administrator** | `24 / 24` | Full access to all 14 modules: Users, Roles & Permissions, Audit Logs, Products, Suppliers, PO Approval, Warehouse Structure, Stock Adjustments, Receiving, QC, Put-away, Orders, Dispatch, Returns, Production/MRP, Reports & Alerts. |
| **Receiving & QC Officer** | `10 / 24` | Dashboard, Products (view), Inventory (view), Warehouse (view), Procurement (view), **Goods Receiving (GRN)**, **Quality Control Inspection**, **Returns & Quarantine**, Reports & Alerts. |
| **Warehouse Operator** | `12 / 24` | Dashboard, Products (view), Inventory (view & **Transfers**), Warehouse (view & **Put-away**), Orders (view, **Picking**, **Packing**, **Dispatch Confirm**), Production (view & **Material Issuance**), Alerts. |
| **Dispatch Rider** | `4 / 24` | Dashboard, Orders & Dispatch (view assigned orders, **Confirm Dispatch**, **Mark Delivered** proof of delivery), Alerts. *(Direct access to Administration or Procurement returns `HTTP 403 Access Denied`.)* |
| **Procurement Officer** | `9 / 24` | Dashboard, **Products (CRUD)**, Inventory (view), **Suppliers & POs (Create, Submit, Approve, Close, Cancel)**, Reports & Alerts. |
| **Production Supervisor** | `8 / 24` | Dashboard, Products (view), Inventory (view), Warehouse (view), **BOMs, Production Orders, MRP, Material Issuance & Completion**, Reports & Alerts. |
| **Inventory & Finance Auditor** | `9 / 24` | Strict **read-only** oversight across Dashboard, Products, Inventory & NGN Valuations, Warehouse 2D/3D Maps, Procurement, Orders, Production, **All 12 CSV Reports** & Alerts. |

### 1.3 How Authentication & Security Work End-to-End

<table>
  <tr>
    <td width="50%" valign="top">
      <h4>&#128273; Authentication Lifecycle (<code>api/auth.php</code> &amp; <code>includes/auth.php</code>)</h4>
      <ol>
        <li><strong>Brute-Force Protection:</strong> Max <strong>5 failed attempts per 15 minutes</strong> per IP + username/email. Excess attempts return <code>HTTP 429</code> + <code>Retry-After</code> and log <code>LOGIN_RATE_LIMITED</code>.</li>
        <li><strong>Credential Verification:</strong> Prepared PDO lookup matches <code>username</code> or <code>email</code> where <code>is_active = 1</code>, then verifies bcrypt hash via <code>password_verify()</code>.</li>
        <li><strong>Hardened Session:</strong> Calls <code>session_regenerate_id(true)</code>, issues a fresh 64-char CSRF token, binds a SHA-256 User-Agent hash, enforces <code>HttpOnly</code> + <code>SameSite=Lax</code> + strict cookie-only mode, rotates session IDs every 15 min, and expires idle sessions after 30 min.</li>
        <li><strong>Password Recovery:</strong> <code>auth/forgot-password.php</code> is rate-limited and stores a 1-hour SHA-256 reset token in <code>users.reset_token</code> without leaking whether an email exists.</li>
      </ol>
    </td>
    <td width="50%" valign="top">
      <h4>&#128737; Application Hardening (<code>includes/security.php</code> &amp; <code>.htaccess</code>)</h4>
      <ul>
        <li><strong>Server-Side RBAC:</strong> Every page calls <code>requirePermission()</code>; every API calls <code>requireApiPermission()</code>.</li>
        <li><strong>CSRF Guard:</strong> Every state-changing <code>POST</code> verifies <code>X-CSRF-Token</code> in constant time (<code>hash_equals</code>).</li>
        <li><strong>HTTP Security Headers:</strong> <code>Content-Security-Policy</code>, <code>X-Frame-Options: DENY</code>, <code>nosniff</code>, <code>Referrer-Policy</code>, <code>Permissions-Policy</code>, <code>Cache-Control: no-store</code>, and stripped <code>X-Powered-By</code>.</li>
        <li><strong>Filesystem &amp; Upload RCE Shield:</strong> Root <code>.htaccess</code> disables directory listing and blocks <code>.env</code>, <code>config/</code>, <code>includes/</code>, <code>database/</code>, <code>tests/</code>, and <code>*.sql</code>. <code>storage/.htaccess</code> disables PHP execution, and uploads validate MIME + binary signatures (<code>getimagesize</code> / <code>%PDF-</code>).</li>
        <li><strong>Safe Errors &amp; CSV Shield:</strong> Raw PDO errors are logged server-side only; CSV exports neutralize Excel formula injection (<code>=</code>, <code>+</code>, <code>-</code>, <code>@</code>).</li>
      </ul>
    </td>
  </tr>
</table>

---

## 2. The Operational Flow — Explained Simply

Every physical item moves through one traceable pipeline inside **atomic MySQL transactions (`dbTransaction()`)** so stock can **never go negative** and **every movement writes a permanent ledger row**:

```text
  [1] SUPPLIER & PO         -->  Create PO (auto 7.5% VAT) & get Approval
          |
          v
  [2] GOODS RECEIVING       -->  Receive full or partial delivery at REC-DOCK01 -> GRN created (held pending QC)
          |
          v
  [3] QUALITY CONTROL       -->  Inspect at QC-BENCH01: Accepted + Damaged + Quarantined = Inspected
          |                      (Damaged/Quarantined stock isolated in Returns & Quarantine Area)
          v
  [4] PUT-AWAY MANAGEMENT   -->  Move ONLY Accepted goods to smart-recommended storage bin (capacity checked)
          |
          v
  [5] INVENTORY & 2D/3D/QR  -->  Available stock tracked across Inventory Ledger, Transfers, 2D SVG, 3D Three.js & QR Labels
          |
          v
  [6] PRODUCTION & MRP      -->  Versioned BOM -> Production Order -> Live MRP Shortages -> Issue Parts -> Store Finished Goods in FG
          |
          v
  [7] CUSTOMER ORDER (FIFO) -->  Create Order -> Checks available stock & FIFO-reserves stock -> Auto-creates Picking Tasks
          |
          v
  [8] PICKING & PACKING     -->  Confirm picked quantities -> Pack crates at PACK-STN01 (stock still reserved, NOT deducted)
          |
          v
  [9] DISPATCH & DELIVERY   -->  Confirm Dispatch at DISP-DOCK01 (ONLY step that deducts stock!) -> Dispatch Rider marks Delivered
          |
          v
 [10] RETURNS & ANALYTICS   -->  Returns ALWAYS enter Quarantine first -> Live Alerts, 5 KPIs & 12 CSV Reports
```

### How Requests Flow Under the Hood

```text
  Browser (HTML5 + Tailwind CSS + Vanilla ES6 JS)
    --[ Fetch API + X-CSRF-Token ]--> PHP REST API (api/<module>/index.php)
                                        |-- requireApiPermission() + requireCsrfToken()
                                        |-- dbTransaction(PDO prepared statements)
                                        |-- logAudit() + syncLocationUtilisation()
                                        v
                                      MySQL / MariaDB InnoDB (SIWMS_database — 38 tables)
    <--[ { success, message, data } ]-- Live DOM / Chart.js / 2D SVG / 3D Three.js + SiwmsToast
```

---

## 3. Approved Central Warehouse Zones (10 Zones)

Meridian SIWMS operates **one central warehouse** (`Meridian Central Industrial Warehouse`, Ikeja, Lagos) with **10 approved descriptive zones**. Generic labels (`Z01`, `Z02`, `Z03`) are strictly prohibited across the entire application, database, maps, and QR labels.

| Code | Descriptive Zone Name | Category | Example Location Codes (`ZONE-AISLE-RACK-SHELF-BIN`) |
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

---

## 4. Complete Folder & File Guide

```text
MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/
├── index.php                  # Root router (authenticated -> dashboard.php, guest -> login.php)
├── login.php                  # Split-screen operator sign-in (username/email, CSRF, demo help)
├── logout.php                 # Destroys session, logs USER_LOGOUT audit record
├── dashboard.php              # Live Operations Dashboard (14 KPIs + 6 Chart.js charts + feeds)
├── .env / .env.example        # Local environment credentials (blocked over HTTP by .htaccess)
├── .htaccess                  # Apache security headers, Options -Indexes, internal dir blocks
├── .gitignore                 # Excludes .env, design.md, vendor/, node_modules/, runtime uploads
├── composer.json / package.json # Optional PHP/Tailwind tooling manifests
├── config/                    # app.php (constants, security bootstrap) & database.php (PDO + dbTransaction)
├── includes/                  # auth.php, permissions.php, security.php, functions.php, qrcode.php, sidebar/navbar/footer
├── auth/                      # _showcase.php (isometric canvas carousel), forgot-password.php, login.php redirect
├── modules/                   # All 14 operational web screens + clean compatibility redirects
├── api/                       # Modular REST JSON endpoints (auth + 13 module directories)
├── assets/                    # CSS (input/output/auth/components), Vanilla JS controllers, Plus Jakarta Sans fonts, SVGs
├── database/                  # Official schema.sql (38 InnoDB tables) & seed.sql (simulated Lagos dataset)
├── storage/                   # Upload directories (product-images, documents, qr-codes) + RCE-blocking .htaccess
└── tests/                     # run_tests.php (automated QA suite) + test-report/ (TEST_REPORT.md + 24 screenshots)
```

<details>
<summary><strong>Click to expand detailed file-by-file breakdown (all folders)</strong></summary>

#### `config/` & `includes/`
- `config/app.php` — App constants (`NGN`, `Africa/Lagos`, 10 approved zones), `display_errors=0`, loads `includes/security.php` & emits HTTP security headers, dynamic `appUrl()`.
- `config/database.php` — `.env` parser, strict PDO (`ATTR_EMULATE_PREPARES => false`), and `dbTransaction()` atomic commit/rollback helper.
- `includes/security.php` — CSP & security headers, IP/identifier brute-force rate limiter, CSV formula sanitizer, password policy validator, and safe API exception handler.
- `includes/auth.php` — Hardened `SIWMS_SESSION` lifecycle, 30-min idle timeout, 15-min ID rotation, UA binding, CSRF token helpers.
- `includes/permissions.php` — Server-side RBAC (`hasPermission`, `requirePermission`, `requireApiPermission`).
- `includes/functions.php` — Non-negative `adjustStockBalance()`, `assertLocationCapacity()`, `syncLocationUtilisation()`, `recordInventoryTransaction()`, `syncOperationalNotifications()`, MIME + magic-byte `handleSecureUpload()`, `logAudit()`.
- `includes/qrcode.php` — Native PHP ISO/IEC 18004 QR Code SVG encoder (uses `chillerlan/php-qrcode` if installed, otherwise works offline natively).
- `includes/sidebar.php`, `navbar.php`, `footer.php` — Shared floating rounded-`24px` collapsible sidebar, frameless breadcrumb topbar, and confirmation modal.

#### `modules/` & `api/`
| Module | Frontend Page | Backend API | Vanilla JS |
|---|---|---|---|
| **Authentication** | `login.php`, `logout.php`, `auth/forgot-password.php` | `api/auth.php` | `assets/js/auth.js` |
| **Dashboard** | `dashboard.php` | `api/dashboard/index.php` | `assets/js/dashboard.js` |
| **Products** | `modules/products/index.php` | `api/products/index.php` | `assets/js/products.js` |
| **Inventory & Transfers** | `modules/inventory/index.php` | `api/inventory/index.php` | `assets/js/inventory.js` |
| **Warehouse (2D, 3D, QR)** | `modules/warehouse/index.php` | `api/warehouse/index.php`, `api/warehouse/qr.php` | `assets/js/warehouse.js` |
| **Put-away Management** | `modules/warehouse/putaway.php` | `api/warehouse/putaway.php` | inline module script |
| **Procurement & Suppliers** | `modules/procurement/index.php` | `api/procurement/index.php` | `assets/js/procurement.js` |
| **Goods Receiving (GRN)** | `modules/receiving/index.php` | `api/receiving/index.php` | `assets/js/receiving.js` |
| **Quality Control** | `modules/quality-control/index.php` | `api/quality-control/index.php` | inline module script |
| **Orders, Picking, Packing & Dispatch** | `modules/orders/index.php` | `api/orders/index.php`, `api/dispatch/index.php` | `assets/js/orders.js` |
| **Returns & Quarantine** | `modules/returns/index.php` | `api/returns/index.php` | inline module script |
| **Production Planning & MRP** | `modules/production/index.php` | `api/production/index.php` | `assets/js/production.js` |
| **Reports & Analytics** | `modules/reports/index.php` | `api/reports/index.php` | `assets/js/reports.js` |
| **Notifications** | `modules/notifications/index.php` | `api/notifications/index.php` | inline module script |
| **Administration** | `modules/administration/index.php` | `api/administration/index.php` | inline module script |

</details>

---

## 5. Database Overview (One Database · 38 InnoDB Tables)

There is **one database (`SIWMS_database`)** split cleanly into two official SQL scripts:
1. **`database/schema.sql`** — Creates `SIWMS_database` and all **38 InnoDB tables** (empty structure).
2. **`database/seed.sql`** — Populates `SIWMS_database` with the realistic Nigerian simulated demonstration dataset.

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

## 6. Platform-by-Platform Setup Guides

Select your operating system below for complete copy-paste instructions.

<details open>
<summary><strong>Option 1: Windows Setup (XAMPP)</strong></summary>

1. **Install XAMPP:** Download XAMPP for Windows (PHP 8.2 / 8.3+) from [apachefriends.org](https://www.apachefriends.org) and install to `C:\xampp`.
2. **Clone into `htdocs`:**
   ```powershell
   cd C:\xampp\htdocs
   git clone <your-repo-url> MERIDIAN-INDUSTRIAL-SUPPLIES-LTD
   cd MERIDIAN-INDUSTRIAL-SUPPLIES-LTD
   ```
3. **Verify Apache Config (`C:\xampp\apache\conf\httpd.conf`):**
   - Uncomment `LoadModule rewrite_module modules/mod_rewrite.so`
   - Ensure `AllowOverride All` is set inside `<Directory "C:/xampp/htdocs">`
4. **Start Services:** Open **XAMPP Control Panel** → click **Start** on **Apache** and **MySQL**.
5. **Import `schema.sql` then `seed.sql`:**
   ```powershell
   cmd /c "C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -u root < C:\xampp\htdocs\MERIDIAN-INDUSTRIAL-SUPPLIES-LTD\database\schema.sql"
   cmd /c "C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -u root < C:\xampp\htdocs\MERIDIAN-INDUSTRIAL-SUPPLIES-LTD\database\seed.sql"
   ```
   *(Or import both in order via `http://localhost/phpmyadmin` → **Import** tab.)*
6. **Create `.env` (keep `SIWMS_DB_SOCKET=` empty on Windows):**
   ```powershell
   Copy-Item .env.example .env
   ```
7. **Test & Launch:**
   ```powershell
   C:\xampp\php\php.exe tests\run_tests.php
   ```
   Open **`http://localhost/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/`**.

</details>

<details>
<summary><strong>Option 2: macOS Setup (XAMPP or Homebrew)</strong></summary>

#### Path A — XAMPP for macOS (`/Applications/XAMPP`)
1. Install XAMPP for macOS into `/Applications/XAMPP` and clone into `/Applications/XAMPP/xamppfiles/htdocs/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD`.
2. Confirm `mod_rewrite` and `AllowOverride All` in `/Applications/XAMPP/xamppfiles/etc/httpd.conf`.
3. Make upload storage writable:
   ```bash
   mkdir -p storage/product-images storage/documents storage/qr-codes
   chmod -R 775 storage
   ```
4. Start Apache & MySQL via `/Applications/XAMPP/manager-osx.app` (or `sudo /Applications/XAMPP/xamppfiles/xampp start`).
5. Import the database and configure `.env`:
   ```bash
   /Applications/XAMPP/xamppfiles/bin/mysql -h 127.0.0.1 -u root < database/schema.sql
   /Applications/XAMPP/xamppfiles/bin/mysql -h 127.0.0.1 -u root < database/seed.sql
   cp .env.example .env
   ```
6. Run tests and launch:
   ```bash
   /Applications/XAMPP/xamppfiles/bin/php tests/run_tests.php
   ```
   Open **`http://localhost/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/`**.

#### Path B — macOS Homebrew (No XAMPP)
```bash
brew install php@8.3 mariadb
brew services start mariadb
mysql -h 127.0.0.1 -u root < database/schema.sql
mysql -h 127.0.0.1 -u root < database/seed.sql
cp .env.example .env
php -S 127.0.0.1:8000
```
Open **`http://127.0.0.1:8000/login.php`**.

</details>

<details>
<summary><strong>Option 3: Linux Setup (Ubuntu/Debian/Fedora Native LAMP or XAMPP)</strong></summary>

#### Path A — Native LAMP (Ubuntu / Debian)
```bash
sudo apt update
sudo apt install -y apache2 mariadb-server php php-mysql php-mbstring php-fileinfo php-json libapache2-mod-php git
sudo a2enmod rewrite headers
sudo systemctl enable --now apache2 mariadb

cd /var/www/html
sudo git clone <your-repo-url> MERIDIAN-INDUSTRIAL-SUPPLIES-LTD
cd MERIDIAN-INDUSTRIAL-SUPPLIES-LTD
sudo mkdir -p storage/product-images storage/documents storage/qr-codes
sudo chown -R www-data:www-data storage && sudo chmod -R 775 storage
```
Enable `.htaccess` by creating `/etc/apache2/conf-available/meridian-siwms.conf`:
```apache
<Directory /var/www/html/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD>
    AllowOverride All
    Require all granted
</Directory>
```
Then reload Apache, create a MySQL user, import SQL, configure `.env`, and test:
```bash
sudo a2enconf meridian-siwms && sudo systemctl reload apache2
sudo mysql -e "CREATE USER IF NOT EXISTS 'siwms_user'@'127.0.0.1' IDENTIFIED BY 'SiwmsLocalPass123!'; GRANT ALL PRIVILEGES ON SIWMS_database.* TO 'siwms_user'@'127.0.0.1'; FLUSH PRIVILEGES;"
sudo mysql < database/schema.sql
sudo mysql < database/seed.sql
sudo cp .env.example .env   # set SIWMS_DB_USER=siwms_user and SIWMS_DB_PASS=SiwmsLocalPass123!
php tests/run_tests.php
```

#### Path B — XAMPP for Linux (`/opt/lampp`)
```bash
sudo /opt/lampp/lampp start
/opt/lampp/bin/mysql -u root < /opt/lampp/htdocs/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/database/schema.sql
/opt/lampp/bin/mysql -u root < /opt/lampp/htdocs/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/database/seed.sql
/opt/lampp/bin/php /opt/lampp/htdocs/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/tests/run_tests.php
```

</details>

<details>
<summary><strong>Optional: Frontend & PHP Developer Tooling (npm / Composer)</strong></summary>

Neither Node.js nor Composer is required to run the app (`assets/css/output.css` is precompiled and `includes/qrcode.php` runs natively). If you want to rebuild Tailwind CSS or install optional Composer libraries:
```bash
npm install && npm run build:css
composer install
```

</details>

---

## 7. Post-Setup Verification Checklist

1. **`.env` Block:** Open `http://localhost/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/.env` → must return **`403 Forbidden`**.
2. **Admin Sign-In:** Sign in at `/login.php` with `admin` / `Meridian@2026` → confirm all **14 live KPIs** and **6 Chart.js charts** populate.
3. **2D SVG, Labelled 3D Three.js & QR:** Open **Warehouse Management** → inspect a bin on the 2D floor plan, orbit the labelled 3D warehouse, and inspect a QR label.
4. **RBAC Enforcement:** Sign out and log in as **Dispatch Rider** (`rider` / `Meridian@2026`) → confirm the sidebar shows only Dashboard, Orders & Dispatch, and Notifications, and directly opening `/modules/administration/index.php` returns **`403 Access Denied`**.

---

## 8. QA & Automated Test Suite

Run the built-in PHP QA test suite from the project root:
- **Windows:** `C:\xampp\php\php.exe tests\run_tests.php`
- **macOS (XAMPP):** `/Applications/XAMPP/xamppfiles/bin/php tests/run_tests.php`
- **Linux:** `php tests/run_tests.php`

| Suite | Result | Visual Report & Evidence |
|---|---|---|
| **PHP Syntax Lint (`php -l`)** | **56 / 56 PASS** | Zero syntax errors across all PHP files |
| **Automated CLI Suite (`tests/run_tests.php`)** | **20 / 20 PASS** | Domain rules, 38 tables, QR SVG, CSV injection, rate limiting, `.htaccess` RCE shield, negative stock & capacity guards |
| **Live Browser Visual QA (`1440×900`)** | **24 / 24 PASS** | Full documented walkthrough with 24 screenshots in **[tests/test-report/TEST_REPORT.md](tests/test-report/TEST_REPORT.md)** |

---

## 9. Troubleshooting Common Issues

| Symptom | Cause | Fix |
|---|---|---|
| **404 or directory listing at `/`** | `mod_rewrite` disabled or `AllowOverride None` | Enable `mod_rewrite`, set `AllowOverride All`, restart Apache. |
| **`.env` downloads in browser** | `.htaccess` ignored | Confirm `AllowOverride All` in Apache `httpd.conf` and restart Apache. |
| **MySQL `ERROR 2002` / connection refused** | MySQL stopped or wrong socket/host in `.env` | Start MySQL; set `SIWMS_DB_HOST=127.0.0.1` and leave `SIWMS_DB_SOCKET=` empty for TCP. |
| **Apache port 80 conflict (Windows)** | IIS/another service holds port 80 | Change `Listen 80` → `Listen 8080` in `httpd.conf` and open `http://localhost:8080/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/`. |
| **Upload fails (`storage/` permission)** | Apache cannot write to `storage/` | Run `chmod -R 775 storage` (`chown -R www-data:www-data storage` on Linux). |
| **Camera QR scanner blocked** | Browsers require `localhost` or `HTTPS` for camera | Open via `http://localhost/...` or use the Manual Location Lookup input. |
| **`HTTP 429` on login** | Brute-force limiter triggered (5 bad attempts / 15 min) | Wait for `Retry-After` or clear temp rate-limit files during local testing. |

---

## 10. Glossary of All Abbreviations, Acronyms & Code Prefixes

<details open>
<summary><strong>A. Warehouse, Inventory & Manufacturing Terms</strong></summary>

| Term | Full Name | Meaning in Meridian SIWMS |
|---|---|---|
| **SIWMS** | Smart Inventory & Warehouse Management System | Full integrated warehouse, procurement, manufacturing & distribution platform. |
| **SKU** | Stock Keeping Unit | Unique product code (e.g., `MIS-RAW-001`). Duplicates are rejected. |
| **UOM** | Unit of Measurement | `PCS` (Pieces), `KG` (Kilograms), `LTR` (Litres), `SET` (Sets), `UNIT` (Units), `BOX` (Boxes), `MTR` (Metres). |
| **PO / SO** | Purchase Order / Sales (Customer) Order | Inbound supplier buying order vs. outbound customer fulfilment order. |
| **GRN** | Goods Receipt Note | Inbound delivery intake document (supports partial PO deliveries). |
| **QC / QA** | Quality Control / Quality Assurance | Inspection reconciliation (`Accepted + Damaged + Quarantined = Inspected`) & automated testing. |
| **FIFO** | First-In, First-Out | Allocates oldest or earliest-expiring stock first when reserving customer orders. |
| **BOM / MRP** | Bill of Materials / Material Requirements Planning | Versioned manufacturing recipe & live component shortage calculator. |
| **WIP / FG / MRO** | Work in Progress / Finished Goods / Maintenance Supplies | Manufacturing product categories tracked in the catalogue. |
| **RMA / QRN** | Return Merchandise Authorization / Quarantine Record Number | Customer return and restricted quarantine hold tracking references. |
| **KPI / NGN / VAT** | Key Performance Indicator / Nigerian Naira (`₦`) / Value Added Tax (`7.5%`) | Executive analytics metrics and Nigerian currency/tax conventions. |

</details>

<details>
<summary><strong>B. Zone Codes, Location Coordinates & Reference Prefixes</strong></summary>

- **Zones:** `REC` (Receiving & Unloading), `QC` (Quality Inspection), `RAW` (Raw Materials), `COMP` (Components & Parts), `FG` (Finished Goods), `PROD` (Production Supply), `PICK` (Order Picking), `PACK` (Packing & Labelling), `DISP` (Dispatch & Loading), `RET` (Returns & Quarantine).
- **Location Segments:** `A` (Aisle), `R` (Rack), `S` (Shelf), `B` (Bin), plus bay prefixes `DOCK`, `BENCH`, `STN` (Station), `LINE`, `HOLD`, `DMG` (Damaged).
- **Document Prefixes:** `SUP-` (Supplier), `CUS-` (Customer), `PO-` (Purchase Order), `GRN-` (Goods Receipt), `QC-` (Inspection), `BTH-` (Batch), `TXN-` (Ledger Transaction), `TRF-` (Stock Transfer), `SO-` (Customer Order), `RES-` (FIFO Reservation), `PCK-` (Picking Task), `PKG-` (Packing Record), `DSP-` (Dispatch), `RMA-` (Return), `QRN-` (Quarantine), `BOM-` (Bill of Materials), `PRD-` (Production Order), `OUT-` (Production Output).

</details>

<details>
<summary><strong>C. Technical & Security Acronyms</strong></summary>

- **API / REST / JSON:** Backend PHP HTTP endpoints returning `{ "success", "message", "data" }`.
- **PDO / InnoDB / ACID:** Prepared SQL statements + atomic database transactions preventing negative stock or partial writes.
- **RBAC / CSRF / BCRYPT / CSP / MIME / RCE:** Role-Based Access Control, Cross-Site Request Forgery token verification, one-way password hashing, Content-Security-Policy header, binary upload content validation, and Remote Code Execution prevention.
- **QR / SVG / CSV / OKLCH / HIG / XAMPP / LAMP:** Vector QR codes & 2D floor plans, spreadsheet exports, perceptually uniform CSS colours, Apple Human Interface Guidelines ergonomics, and local Apache/PHP/MySQL server stacks.

</details>
