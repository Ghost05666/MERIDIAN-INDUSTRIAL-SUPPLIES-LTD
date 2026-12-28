<div align="center">

<br />

<img src="assets/images/brand-mark.svg" alt="Meridian SIWMS" width="60" height="60" />

<h1>Meridian SIWMS</h1>

<p>
  <strong>Smart Inventory &amp; Warehouse Management System</strong><br />
  <sub>Meridian Industrial Supplies Ltd. &middot; Ikeja, Lagos, Nigeria</sub>
</p>

<p>
  One unified relational platform for procurement, quality control, warehousing, manufacturing (MRP), and distribution — accounted in Nigerian Naira (<code>NGN</code> / <code>₦</code>).
</p>

<p>
  <img src="https://img.shields.io/badge/PHP-8.2%20%2F%208.3%2B-1D1D1F?style=flat-square&logo=php&logoColor=white" alt="PHP 8.2 / 8.3+" />
  <img src="https://img.shields.io/badge/MySQL%20%2F%20MariaDB-38%20InnoDB%20Tables-1D1D1F?style=flat-square&logo=mysql&logoColor=white" alt="MySQL / MariaDB 38 InnoDB Tables" />
  <img src="https://img.shields.io/badge/Frontend-Tailwind%20%2B%20Vanilla%20ES6-1D1D1F?style=flat-square" alt="Tailwind CSS and Vanilla ES6" />
  <img src="https://img.shields.io/badge/Visualisation-2D%20SVG%20%2B%203D%20Three.js-1D1D1F?style=flat-square&logo=threedotjs&logoColor=white" alt="2D SVG and 3D Three.js" />
  <a href="tests/test-report/TEST_REPORT.md"><img src="https://img.shields.io/badge/QA%20Verified-100%2F100%20Passing-484AE0?style=flat-square" alt="QA Verified 100/100 Passing" /></a>
</p>

<br />

<p>
  <a href="#overview">Overview</a> &nbsp;&middot;&nbsp;
  <a href="#quick-start">Quick Start</a> &nbsp;&middot;&nbsp;
  <a href="#accounts-and-access">Accounts</a> &nbsp;&middot;&nbsp;
  <a href="#operational-flow">Operations</a> &nbsp;&middot;&nbsp;
  <a href="#warehouse-zones">Warehouse</a> &nbsp;&middot;&nbsp;
  <a href="#architecture-and-stack">Architecture</a> &nbsp;&middot;&nbsp;
  <a href="#quality-assurance">Testing</a> &nbsp;&middot;&nbsp;
  <a href="#glossary">Glossary</a>
</p>

<br />

<img src="tests/test-report/screenshots/04_dashboard_kpis.png" alt="Meridian SIWMS Operations Dashboard" width="100%" />

<sub><em>Operations Dashboard — 14 live KPIs, real-time NGN valuation, zone utilisation, and atomic ledger feeds.</em></sub>

</div>

<br />

> [!NOTE]
> **Simulated Demonstration Data** — All suppliers, customers, 15 industrial products, 30 bin locations, stock balances, orders, BOMs, and demo operator accounts in `database/seed.sql` are clearly marked simulated records for local testing, training, and academic demonstration.

<br />

---

## Overview

Built for long warehouse shifts with calm precision, **Meridian SIWMS** connects every physical movement on the floor to a single, non-negative InnoDB inventory ledger.

<table>
  <tr>
    <td width="33.3%" valign="top">
      <strong>Security &amp; Access Control</strong><br /><br />
      Bcrypt password hashing, hardened <code>SIWMS_SESSION</code> cookies, 30-minute idle timeout, User-Agent binding, and <strong>7 roles / 24 permissions</strong> enforced server-side on every screen and API.<br /><br />
      Protected by constant-time CSRF tokens, 5-attempt login rate limiting (<code>HTTP 429</code>), CSP headers, CSV formula sanitization, and upload RCE blocking.
    </td>
    <td width="33.3%" valign="top">
      <strong>Inbound, Floor &amp; Spatial Maps</strong><br /><br />
      Procurement POs with automatic 7.5% VAT, partial GRN intake, strict QC reconciliation (<code>Acc + Dmg + Qrn = Insp</code>), and capacity-checked smart put-away.<br /><br />
      Inspect live MySQL stock across an interactive <strong>2D SVG Floor Plan</strong>, a <strong>labelled 3D Three.js Warehouse</strong>, and native PHP QR Code labels with scanner support.
    </td>
    <td width="33.3%" valign="top">
      <strong>MRP, Fulfilment &amp; Analytics</strong><br /><br />
      Versioned Bills of Materials, live MRP shortage calculation, FIFO customer order reservations, and strict dispatch-only stock deduction.<br /><br />
      Returns always isolate in Quarantine first, backed by automated operational alerts, 5 core executive KPIs, and 12 sanitized CSV reports.
    </td>
  </tr>
</table>

<br />

<table>
  <tr>
    <td width="50%" valign="top" align="center">
      <img src="tests/test-report/screenshots/13_warehouse_3d_labelled.png" alt="Interactive 3D Warehouse in Three.js" width="100%" />
      <sub><strong>3D Warehouse (Three.js)</strong> &mdash; Orbitable, fully labelled zones &amp; racks</sub>
    </td>
    <td width="50%" valign="top" align="center">
      <img src="tests/test-report/screenshots/12_warehouse_2d_floorplan.png" alt="Interactive 2D SVG Floor Plan" width="100%" />
      <sub><strong>2D Floor Plan (SVG)</strong> &mdash; Live bin capacity &amp; movement drawer</sub>
    </td>
  </tr>
</table>

<br />

---

## Quick Start

Zero build step required. Start Apache and MySQL, import the two SQL files in order, copy `.env.example`, and open the app.

### 1. Choose Your Platform

<details open>
<summary><strong>Windows — XAMPP</strong></summary>

<br />

1. **Install XAMPP** (PHP 8.2 / 8.3+) from [apachefriends.org](https://www.apachefriends.org) to `C:\xampp`.
2. **Clone into `htdocs`:**
   ```powershell
   cd C:\xampp\htdocs
   git clone <your-repo-url> MERIDIAN-INDUSTRIAL-SUPPLIES-LTD
   cd MERIDIAN-INDUSTRIAL-SUPPLIES-LTD
   ```
3. **Verify Apache (`C:\xampp\apache\conf\httpd.conf`):**
   - Uncomment `LoadModule rewrite_module modules/mod_rewrite.so`
   - Ensure `AllowOverride All` is enabled inside `<Directory "C:/xampp/htdocs">`
4. **Start Services:** Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
5. **Import `schema.sql`, then `seed.sql`:**
   ```powershell
   cmd /c "C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -u root < C:\xampp\htdocs\MERIDIAN-INDUSTRIAL-SUPPLIES-LTD\database\schema.sql"
   cmd /c "C:\xampp\mysql\bin\mysql.exe -h 127.0.0.1 -u root < C:\xampp\htdocs\MERIDIAN-INDUSTRIAL-SUPPLIES-LTD\database\seed.sql"
   ```
   *(Or import both files in order via `http://localhost/phpmyadmin` → **Import**.)*
6. **Configure `.env`** *(leave `SIWMS_DB_SOCKET=` empty on Windows)*:
   ```powershell
   Copy-Item .env.example .env
   ```
7. **Verify & Open:**
   ```powershell
   C:\xampp\php\php.exe tests\run_tests.php
   ```
   Launch **`http://localhost/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/`**.

</details>

<details>
<summary><strong>macOS — XAMPP or Homebrew</strong></summary>

<br />

**Option A — XAMPP (`/Applications/XAMPP`)**

1. Clone the repository into `/Applications/XAMPP/xamppfiles/htdocs/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD`.
2. Confirm `mod_rewrite` and `AllowOverride All` in `/Applications/XAMPP/xamppfiles/etc/httpd.conf`.
3. Ensure upload storage directories exist and are writable:
   ```bash
   mkdir -p storage/product-images storage/documents storage/qr-codes
   chmod -R 775 storage
   ```
4. Start Apache and MySQL via `/Applications/XAMPP/manager-osx.app` (or `sudo /Applications/XAMPP/xamppfiles/xampp start`).
5. Import the database, create `.env`, and run tests:
   ```bash
   /Applications/XAMPP/xamppfiles/bin/mysql -h 127.0.0.1 -u root < database/schema.sql
   /Applications/XAMPP/xamppfiles/bin/mysql -h 127.0.0.1 -u root < database/seed.sql
   cp .env.example .env
   /Applications/XAMPP/xamppfiles/bin/php tests/run_tests.php
   ```
   Launch **`http://localhost/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/`**.

**Option B — Homebrew (No XAMPP)**

```bash
brew install php@8.3 mariadb
brew services start mariadb
mysql -h 127.0.0.1 -u root < database/schema.sql
mysql -h 127.0.0.1 -u root < database/seed.sql
cp .env.example .env
php -S 127.0.0.1:8000
```
Launch **`http://127.0.0.1:8000/login.php`**.

</details>

<details>
<summary><strong>Linux — Native LAMP (Ubuntu / Debian / Fedora) or XAMPP</strong></summary>

<br />

**Option A — Native LAMP (Ubuntu / Debian)**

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

Enable `.htaccess` in `/etc/apache2/conf-available/meridian-siwms.conf`:
```apache
<Directory /var/www/html/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD>
    AllowOverride All
    Require all granted
</Directory>
```

Reload Apache, provision MySQL, import the SQL files, configure `.env`, and verify:
```bash
sudo a2enconf meridian-siwms && sudo systemctl reload apache2
sudo mysql -e "CREATE USER IF NOT EXISTS 'siwms_user'@'127.0.0.1' IDENTIFIED BY 'SiwmsLocalPass123!'; GRANT ALL PRIVILEGES ON SIWMS_database.* TO 'siwms_user'@'127.0.0.1'; FLUSH PRIVILEGES;"
sudo mysql < database/schema.sql
sudo mysql < database/seed.sql
sudo cp .env.example .env   # set SIWMS_DB_USER=siwms_user and SIWMS_DB_PASS=SiwmsLocalPass123!
php tests/run_tests.php
```

**Option B — XAMPP for Linux (`/opt/lampp`)**

```bash
sudo /opt/lampp/lampp start
/opt/lampp/bin/mysql -u root < /opt/lampp/htdocs/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/database/schema.sql
/opt/lampp/bin/mysql -u root < /opt/lampp/htdocs/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/database/seed.sql
/opt/lampp/bin/php /opt/lampp/htdocs/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/tests/run_tests.php
```

</details>

<details>
<summary><strong>Optional Developer Tooling (Tailwind CLI &amp; Composer)</strong></summary>

<br />

Neither Node.js nor Composer is needed to run Meridian SIWMS — `assets/css/output.css` is precompiled and `includes/qrcode.php` generates ISO/IEC 18004 QR SVGs natively. To rebuild CSS or install optional PHP packages:

```bash
npm install && npm run build:css
composer install
```

</details>

### 2. Post-Setup Verification

| Check | Action | Expected Result |
|---|---|---|
| **Environment Shield** | Open `/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/.env` | Returns **`403 Forbidden`** |
| **Admin Telemetry** | Sign in at `/login.php` with `admin` / `Meridian@2026` | All **14 KPIs** and **6 Chart.js charts** populate |
| **Spatial Warehouse** | Open **Warehouse Management** | 2D SVG floor plan, labelled 3D Three.js model, and QR labels load cleanly |
| **RBAC Enforcement** | Sign in as `rider` / `Meridian@2026` and visit `/modules/administration/index.php` | Sidebar shows 3 permitted modules; admin route returns **`403 Access Denied`** |

<br />

---

## Accounts and Access

Sign in at **`login.php`** with either a **Username** or **Work Email**. All seven demonstration role accounts use the local development password **`Meridian@2026`** (stored as bcrypt hashes in MySQL).

### Seeded User Directory (8 Accounts)

| ID | Full Name | Role | Department | Username | Work Email | Password |
|---:|---|---|---|---|---|---|
| `1` | Chukwuemeka Okafor [Demo] | **Administrator** (`ADMIN`) | Operations Management | `admin` | `admin@meridianindustrial.ng` | `Meridian@2026` |
| `2` | Amina Yusuf [Demo] | **Receiving & QC Officer** (`RECEIVING_QC`) | Receiving & Quality Control | `qc_lead` | `qc@meridianindustrial.ng` | `Meridian@2026` |
| `3` | Babajide Adeyemi [Demo] | **Warehouse Operator** (`WAREHOUSE_OP`) | Warehouse Floor Operations | `operator` | `operator@meridianindustrial.ng` | `Meridian@2026` |
| `4` | Meridian System Admin | **Administrator** (`ADMIN`) | IT & Systems | `ghost` | `ghost@meridiansupplies.com` | *Preserved bcrypt hash*<sup>1</sup> |
| `5` | Tunde Adesina [Demo] | **Dispatch Rider** (`DISPATCH_RIDER`) | Dispatch & Fleet Logistics | `rider` | `rider@meridianindustrial.ng` | `Meridian@2026` |
| `6` | Funke Ogunleye [Demo] | **Procurement Officer** (`PROCUREMENT`) | Procurement & Supply Chain | `procurement` | `procurement@meridianindustrial.ng` | `Meridian@2026` |
| `7` | Engr. Segun Balogun [Demo] | **Production Supervisor** (`PROD_SUPERVISOR`) | Manufacturing & Assembly | `production` | `production@meridianindustrial.ng` | `Meridian@2026` |
| `8` | Kemi Olatunji [Demo] | **Inventory & Finance Auditor** (`AUDITOR`) | Internal Audit & Finance | `auditor` | `auditor@meridianindustrial.ng` | `Meridian@2026` |

<sub><sup>1</sup> Resettable anytime by an Administrator via <strong>Administration → Users</strong>.</sub>

<br />

<details>
<summary><strong>Role Permission Matrix (7 Roles · 24 Granular Permissions)</strong></summary>

<br />

Administrators can also create custom roles (`+ Add Role`) and toggle any permission live inside **Administration → Roles & Permissions**.

| Role | Scope | Permitted Modules & Actions |
|---|---:|---|
| **Administrator** | `24 / 24` | Full access to all 14 modules: Users, Roles & Permissions, Audit Logs, Products, Suppliers, PO Approval, Warehouse Structure, Stock Adjustments, Receiving, QC, Put-away, Orders, Dispatch, Returns, Production/MRP, Reports & Alerts. |
| **Receiving & QC Officer** | `10 / 24` | Dashboard, Products (view), Inventory (view), Warehouse (view), Procurement (view), **Goods Receiving (GRN)**, **Quality Control Inspection**, **Returns & Quarantine**, Reports & Alerts. |
| **Warehouse Operator** | `12 / 24` | Dashboard, Products (view), Inventory (view & **Transfers**), Warehouse (view & **Put-away**), Orders (view, **Picking**, **Packing**, **Dispatch Confirm**), Production (view & **Material Issuance**), Alerts. |
| **Dispatch Rider** | `4 / 24` | Dashboard, Orders & Dispatch (view assigned orders, **Confirm Dispatch**, **Mark Delivered** proof of delivery), Alerts. Direct access to restricted modules returns `HTTP 403`. |
| **Procurement Officer** | `9 / 24` | Dashboard, **Products (CRUD)**, Inventory (view), **Suppliers & POs (Create, Submit, Approve, Close, Cancel)**, Reports & Alerts. |
| **Production Supervisor** | `8 / 24` | Dashboard, Products (view), Inventory (view), Warehouse (view), **BOMs, Production Orders, MRP, Material Issuance & Completion**, Reports & Alerts. |
| **Inventory & Finance Auditor** | `9 / 24` | Strict **read-only** oversight across Dashboard, Products, Inventory & NGN Valuations, Warehouse 2D/3D Maps, Procurement, Orders, Production, **All 12 CSV Reports** & Alerts. |

</details>

<details>
<summary><strong>Authentication Lifecycle &amp; Application Hardening</strong></summary>

<br />

<table>
  <tr>
    <td width="50%" valign="top">
      <strong>Authentication Lifecycle</strong><br />
      <sub><code>api/auth.php</code> &middot; <code>includes/auth.php</code></sub><br /><br />
      <ol>
        <li><strong>Brute-Force Protection:</strong> Maximum <strong>5 failed attempts per 15 minutes</strong> per IP + username/email. Excess attempts return <code>HTTP 429</code> with <code>Retry-After</code> and log <code>LOGIN_RATE_LIMITED</code>.</li>
        <li><strong>Credential Verification:</strong> Prepared PDO lookup matches <code>username</code> or <code>email</code> where <code>is_active = 1</code>, then checks bcrypt via <code>password_verify()</code>.</li>
        <li><strong>Hardened Session:</strong> Calls <code>session_regenerate_id(true)</code>, issues a 64-char CSRF token, binds a SHA-256 User-Agent hash, enforces <code>HttpOnly</code> + <code>SameSite=Lax</code> + strict cookie-only mode, rotates IDs every 15 min, and expires idle sessions after 30 min.</li>
        <li><strong>Password Recovery:</strong> <code>auth/forgot-password.php</code> is rate-limited and stores a 1-hour SHA-256 token in <code>users.reset_token</code> without revealing whether an email exists.</li>
      </ol>
    </td>
    <td width="50%" valign="top">
      <strong>Application Hardening</strong><br />
      <sub><code>includes/security.php</code> &middot; <code>.htaccess</code></sub><br /><br />
      <ul>
        <li><strong>Server-Side RBAC:</strong> Every page calls <code>requirePermission()</code>; every API calls <code>requireApiPermission()</code>.</li>
        <li><strong>CSRF Guard:</strong> Every state-changing <code>POST</code> verifies <code>X-CSRF-Token</code> in constant time (<code>hash_equals</code>).</li>
        <li><strong>Security Headers:</strong> <code>Content-Security-Policy</code>, <code>X-Frame-Options: DENY</code>, <code>nosniff</code>, <code>Referrer-Policy</code>, <code>Permissions-Policy</code>, <code>Cache-Control: no-store</code>, and stripped <code>X-Powered-By</code>.</li>
        <li><strong>Filesystem &amp; RCE Shield:</strong> Root <code>.htaccess</code> disables directory listing and blocks <code>.env</code>, <code>config/</code>, <code>includes/</code>, <code>database/</code>, <code>tests/</code>, and <code>*.sql</code>. <code>storage/.htaccess</code> disables PHP execution; uploads verify MIME + magic bytes (<code>getimagesize</code> / <code>%PDF-</code>).</li>
        <li><strong>Safe Errors &amp; CSV Shield:</strong> Raw PDO errors are logged server-side only; CSV exports neutralize formula injection (<code>=</code>, <code>+</code>, <code>-</code>, <code>@</code>).</li>
      </ul>
    </td>
  </tr>
</table>

</details>

<br />

---

## Operational Flow

Every physical movement executes inside an **atomic MySQL transaction (`dbTransaction()`)** so stock can **never go negative** and **every delta writes a permanent ledger row**.

| Step | Stage | Primary Zone | Operational Rule |
|---:|---|---|---|
| **01** | **Supplier & Purchase Order** | — | Create PO with automatic **7.5% VAT** calculation and obtain approval. |
| **02** | **Goods Receiving (GRN)** | `REC-DOCK01` | Log full or partial supplier deliveries; stock is held pending inspection. |
| **03** | **Quality Control** | `QC-BENCH01` | Strict reconciliation: `Accepted + Damaged + Quarantined = Inspected`. Non-conforming goods isolate in Quarantine. |
| **04** | **Put-away Management** | `RAW` / `COMP` / `FG` | Only **Accepted** stock moves to capacity-checked, smart-recommended storage bins. |
| **05** | **Inventory, Maps & QR** | All Storage | Track live balances across Ledger, Transfers, 2D SVG Floor Plan, 3D Three.js Warehouse & QR labels. |
| **06** | **Production & MRP** | `PROD` → `FG` | Versioned BOM → Production Order → Live MRP Shortages → Material Issuance → Finished Goods output. |
| **07** | **Customer Order (FIFO)** | `PICK` | Verify available stock, reserve oldest / earliest-expiring lots via **FIFO**, and auto-generate Picking Tasks. |
| **08** | **Picking & Packing** | `PACK-STN01` | Confirm picked items and pack crates. Stock remains **reserved** (not yet deducted). |
| **09** | **Dispatch & Delivery** | `DISP-DOCK01` | **Confirm Dispatch** is the **only step that deducts stock**. Dispatch Rider records proof of delivery. |
| **10** | **Returns & Analytics** | `RET-HOLD01` | Returns always enter **Quarantine** first, feeding live alerts, 5 core KPIs, and 12 CSV reports. |

<details>
<summary><strong>Request Lifecycle Under the Hood</strong></summary>

```text
Browser (HTML5 + Tailwind CSS + Vanilla ES6 JS)
  ──[ Fetch API + X-CSRF-Token ]──▶ PHP REST API (api/<module>/index.php)
                                      ├── requireApiPermission() + requireCsrfToken()
                                      ├── dbTransaction() with prepared PDO statements
                                      └── logAudit() + syncLocationUtilisation()
                                            │
                                            ▼
                                    MySQL / MariaDB InnoDB (SIWMS_database · 38 tables)
  ◀──[ { success, message, data } ]── Live DOM · Chart.js · 2D SVG · 3D Three.js · SiwmsToast
```

</details>

<br />

---

## Warehouse Zones

Meridian SIWMS models **one central facility** — *Meridian Central Industrial Warehouse* (Ikeja, Lagos) — divided into **10 approved descriptive zones**. Generic labels (`Z01`, `Z02`, `Z03`) are strictly prohibited across the database, UI, maps, and QR labels.

| Code | Approved Zone Name | Category | Example Locations (`ZONE-AISLE-RACK-SHELF-BIN`) |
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

<br />

---

## Architecture and Stack

> [!IMPORTANT]
> **Stack Deviation Disclosure** — Although an earlier specification listed **React + Vite + Plain CSS + Python (FastAPI) + PostgreSQL 16**, this repository is intentionally implemented with **Native PHP 8.2/8.3+ (PDO), MySQL 8.0+ / MariaDB 10.4+ (InnoDB), HTML5, Tailwind CSS, and Vanilla ES6+ JavaScript** for direct Apache/XAMPP compatibility, zero-bundler startup, and atomic SQL transaction control.

| Layer | Originally Specified | Implemented in This Repository |
|---|---|---|
| **Frontend** | React (JavaScript) | **HTML5 + Vanilla ES6+ JavaScript** — Fetch API, Chart.js, Lucide Icons, 2D SVG, Three.js (3D), `html5-qrcode`, GSAP |
| **Build Tool** | Vite | **No bundler required** (optional Tailwind CLI via `package.json`) |
| **Styling** | Plain CSS | **Tailwind CSS** (`assets/css/input.css` → precompiled `assets/css/output.css`) + OKLCH steel-neutral tokens (`auth.css`, `components.css`) |
| **Backend** | Python (FastAPI) | **Native PHP 8.2 / 8.3+ (PDO)** REST JSON APIs (`api/`), PHP Sessions, bcrypt, RBAC & CSRF |
| **Database** | PostgreSQL 16 | **MySQL 8.0+ / MariaDB 10.4+ (InnoDB)** — 38 relational tables with foreign keys & `CHECK` constraints |
| **Runtime** | Uvicorn + Node dev server | **Apache HTTP Server (XAMPP / LAMP)** with hardened `.htaccess` & `mod_rewrite` |

### Unified Relational Database (`SIWMS_database` · 38 Tables)

Two clean SQL scripts manage the entire database:
1. **`database/schema.sql`** — Creates `SIWMS_database` and all **38 InnoDB tables**.
2. **`database/seed.sql`** — Loads the simulated Lagos operational dataset.

<details>
<summary><strong>Inspect All 38 Tables by Domain</strong></summary>

<br />

| Domain | Tables |
|---|---|
| **Auth & RBAC (4)** | `users`, `roles`, `permissions`, `role_permissions` |
| **Warehouse Structure (3)** | `warehouses`, `zones`, `locations` |
| **Catalogue & Suppliers (5)** | `product_categories`, `units_of_measurement`, `products`, `suppliers`, `product_suppliers` |
| **Procurement & QC (6)** | `purchase_orders`, `purchase_order_items`, `goods_receipts`, `goods_receipt_items`, `inspections`, `inspection_items` |
| **Inventory & Ledger (5)** | `batches`, `stock_balances`, `inventory_transactions`, `stock_reservations`, `stock_transfers` |
| **Orders, Dispatch & Returns (8)** | `customers`, `customer_orders`, `customer_order_items`, `picking_tasks`, `packing_records`, `dispatches`, `returns`, `quarantine_records` |
| **Manufacturing & MRP (5)** | `bills_of_materials`, `bom_items`, `production_orders`, `production_materials`, `production_outputs` |
| **Monitoring & Audit (2)** | `notifications`, `audit_logs` |

</details>

<br />

---

## Project Structure

```text
MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/
├── index.php                    # Root router (authenticated -> dashboard.php, guest -> login.php)
├── login.php                    # Split-screen operator sign-in (username/email, CSRF, demo help)
├── logout.php                   # Session teardown & USER_LOGOUT audit log
├── dashboard.php                # Live Operations Dashboard (14 KPIs, 6 Chart.js charts, feeds)
├── .env / .env.example          # Local environment credentials (HTTP-blocked via .htaccess)
├── .htaccess                    # Security headers, Options -Indexes, internal directory blocks
├── config/                      # app.php (constants, security bootstrap) & database.php (PDO + dbTransaction)
├── includes/                    # auth, permissions, security, functions, native QR encoder, shared chrome
├── auth/                        # _showcase.php (isometric canvas carousel) & forgot-password.php
├── modules/                     # All 14 operational web interfaces
├── api/                         # Modular REST JSON endpoints (auth + 13 module directories)
├── assets/                      # Precompiled CSS, OKLCH tokens, Vanilla JS controllers, fonts, SVGs
├── database/                    # schema.sql (38 InnoDB tables) & seed.sql (simulated dataset)
├── storage/                     # Upload storage (product-images, documents, qr-codes) + RCE-blocking .htaccess
└── tests/                       # run_tests.php (CLI suite) & test-report/ (TEST_REPORT.md + 24 screenshots)
```

<details>
<summary><strong>File-by-File Core &amp; Module Map</strong></summary>

<br />

**Core Configuration & Shared Libraries (`config/` & `includes/`)**

| File | Responsibility |
|---|---|
| `config/app.php` | App constants (`NGN`, `Africa/Lagos`, 10 approved zones), `display_errors=0`, HTTP security headers, dynamic `appUrl()`. |
| `config/database.php` | `.env` loader, strict PDO (`ATTR_EMULATE_PREPARES => false`), and atomic `dbTransaction()` helper. |
| `includes/security.php` | CSP & HTTP headers, IP/identifier rate limiter, CSV formula sanitizer, password policy validator, safe exception handler. |
| `includes/auth.php` | Hardened `SIWMS_SESSION` lifecycle, 30-min idle timeout, 15-min ID rotation, UA binding, CSRF helpers. |
| `includes/permissions.php` | Server-side RBAC (`hasPermission`, `requirePermission`, `requireApiPermission`). |
| `includes/functions.php` | Non-negative `adjustStockBalance()`, `assertLocationCapacity()`, `syncLocationUtilisation()`, `recordInventoryTransaction()`, `syncOperationalNotifications()`, MIME + magic-byte `handleSecureUpload()`, `logAudit()`. |
| `includes/qrcode.php` | Native PHP ISO/IEC 18004 QR Code SVG encoder (uses `chillerlan/php-qrcode` if present; runs offline natively). |
| `includes/sidebar.php`, `navbar.php`, `footer.php` | Floating rounded-`24px` collapsible sidebar, frameless breadcrumb header, and confirmation modal. |

**Modules, REST APIs & Controllers (`modules/`, `api/`, `assets/js/`)**

| Module | Frontend Screen | REST API Endpoint | Controller |
|---|---|---|---|
| **Authentication** | `login.php`, `logout.php`, `auth/forgot-password.php` | `api/auth.php` | `assets/js/auth.js` |
| **Dashboard** | `dashboard.php` | `api/dashboard/index.php` | `assets/js/dashboard.js` |
| **Products** | `modules/products/index.php` | `api/products/index.php` | `assets/js/products.js` |
| **Inventory & Transfers** | `modules/inventory/index.php` | `api/inventory/index.php` | `assets/js/inventory.js` |
| **Warehouse (2D, 3D, QR)** | `modules/warehouse/index.php` | `api/warehouse/index.php`, `api/warehouse/qr.php` | `assets/js/warehouse.js` |
| **Put-away Management** | `modules/warehouse/putaway.php` | `api/warehouse/putaway.php` | Inline module script |
| **Procurement & Suppliers** | `modules/procurement/index.php` | `api/procurement/index.php` | `assets/js/procurement.js` |
| **Goods Receiving (GRN)** | `modules/receiving/index.php` | `api/receiving/index.php` | `assets/js/receiving.js` |
| **Quality Control** | `modules/quality-control/index.php` | `api/quality-control/index.php` | Inline module script |
| **Orders, Picking, Packing & Dispatch** | `modules/orders/index.php` | `api/orders/index.php`, `api/dispatch/index.php` | `assets/js/orders.js` |
| **Returns & Quarantine** | `modules/returns/index.php` | `api/returns/index.php` | Inline module script |
| **Production Planning & MRP** | `modules/production/index.php` | `api/production/index.php` | `assets/js/production.js` |
| **Reports & Analytics** | `modules/reports/index.php` | `api/reports/index.php` | `assets/js/reports.js` |
| **Notifications** | `modules/notifications/index.php` | `api/notifications/index.php` | Inline module script |
| **Administration** | `modules/administration/index.php` | `api/administration/index.php` | Inline module script |

</details>

<br />

---

## Quality Assurance

Run the automated PHP test suite from the repository root:

```bash
# macOS (XAMPP)
/Applications/XAMPP/xamppfiles/bin/php tests/run_tests.php

# Windows (XAMPP)
C:\xampp\php\php.exe tests\run_tests.php

# Linux
php tests/run_tests.php
```

| Verification Suite | Status | Coverage & Evidence |
|---|---|---|
| **PHP Syntax Lint (`php -l`)** | **56 / 56 PASS** | Zero syntax errors across every PHP file in the codebase |
| **Automated CLI Suite (`tests/run_tests.php`)** | **20 / 20 PASS** | Domain rules, 38 tables, QR SVG, CSV injection, rate limiting, `.htaccess` RCE shield, negative stock & capacity guards |
| **Live Browser Visual QA (`1440×900`)** | **24 / 24 PASS** | Full documented walkthrough with 24 screenshots in **[tests/test-report/TEST_REPORT.md](tests/test-report/TEST_REPORT.md)** |

<br />

---

## Troubleshooting

<details>
<summary><strong>Common Setup &amp; Runtime Fixes</strong></summary>

<br />

| Symptom | Likely Cause | Resolution |
|---|---|---|
| **404 or directory listing at `/`** | `mod_rewrite` disabled or `AllowOverride None` | Enable `mod_rewrite`, set `AllowOverride All`, and restart Apache. |
| **`.env` downloads in the browser** | `.htaccess` is being ignored | Confirm `AllowOverride All` in Apache's `httpd.conf` and restart Apache. |
| **MySQL `ERROR 2002` / connection refused** | MySQL is stopped or `.env` host/socket mismatches | Start MySQL; set `SIWMS_DB_HOST=127.0.0.1` and leave `SIWMS_DB_SOCKET=` empty for TCP. |
| **Apache port 80 conflict (Windows)** | IIS or another service occupies port 80 | Change `Listen 80` → `Listen 8080` in `httpd.conf` and visit `http://localhost:8080/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/`. |
| **Upload fails (`storage/` permission)** | Apache cannot write to `storage/` | Run `chmod -R 775 storage` (`chown -R www-data:www-data storage` on Linux). |
| **Camera QR scanner blocked** | Browsers require `localhost` or `HTTPS` for camera access | Open via `http://localhost/...` or use the Manual Location Lookup input. |
| **`HTTP 429` on sign-in** | Brute-force limiter triggered (5 failed attempts / 15 min) | Wait for `Retry-After` or clear temp rate-limit files during local testing. |

</details>

<br />

---

## Glossary

<details>
<summary><strong>Warehouse, Inventory &amp; Manufacturing Terms</strong></summary>

<br />

| Term | Full Name | Role in Meridian SIWMS |
|---|---|---|
| **SIWMS** | Smart Inventory & Warehouse Management System | Unified warehouse, procurement, manufacturing, and distribution platform. |
| **SKU** | Stock Keeping Unit | Unique product identifier (e.g., `MIS-RAW-001`). Duplicates are rejected. |
| **UOM** | Unit of Measurement | `PCS` (Pieces), `KG` (Kilograms), `LTR` (Litres), `SET` (Sets), `UNIT` (Units), `BOX` (Boxes), `MTR` (Metres). |
| **PO / SO** | Purchase Order / Sales (Customer) Order | Inbound supplier procurement order vs. outbound customer fulfilment order. |
| **GRN** | Goods Receipt Note | Inbound delivery intake record supporting partial PO deliveries. |
| **QC / QA** | Quality Control / Quality Assurance | Inspection reconciliation (`Accepted + Damaged + Quarantined = Inspected`) & automated testing. |
| **FIFO** | First-In, First-Out | Allocates oldest or earliest-expiring stock first when reserving customer orders. |
| **BOM / MRP** | Bill of Materials / Material Requirements Planning | Versioned manufacturing recipe & live component shortage engine. |
| **WIP / FG / MRO** | Work in Progress / Finished Goods / Maintenance Supplies | Manufacturing product categories tracked in the catalogue. |
| **RMA / QRN** | Return Merchandise Authorization / Quarantine Record Number | Customer return and restricted quarantine hold tracking references. |
| **KPI / NGN / VAT** | Key Performance Indicator / Nigerian Naira (`₦`) / Value Added Tax (`7.5%`) | Executive analytics metrics and Nigerian currency/tax conventions. |

</details>

<details>
<summary><strong>Zone Codes, Coordinates &amp; Document Prefixes</strong></summary>

<br />

- **Zones:** `REC` (Receiving & Unloading), `QC` (Quality Inspection), `RAW` (Raw Materials), `COMP` (Components & Parts), `FG` (Finished Goods), `PROD` (Production Supply), `PICK` (Order Picking), `PACK` (Packing & Labelling), `DISP` (Dispatch & Loading), `RET` (Returns & Quarantine).
- **Location Segments:** `A` (Aisle), `R` (Rack), `S` (Shelf), `B` (Bin), plus bay prefixes `DOCK`, `BENCH`, `STN` (Station), `LINE`, `HOLD`, `DMG` (Damaged).
- **Document Prefixes:** `SUP-` (Supplier), `CUS-` (Customer), `PO-` (Purchase Order), `GRN-` (Goods Receipt), `QC-` (Inspection), `BTH-` (Batch), `TXN-` (Ledger Transaction), `TRF-` (Stock Transfer), `SO-` (Customer Order), `RES-` (FIFO Reservation), `PCK-` (Picking Task), `PKG-` (Packing Record), `DSP-` (Dispatch), `RMA-` (Return), `QRN-` (Quarantine), `BOM-` (Bill of Materials), `PRD-` (Production Order), `OUT-` (Production Output).

</details>

<details>
<summary><strong>Technical &amp; Security Acronyms</strong></summary>

<br />

- **API / REST / JSON:** Backend PHP HTTP endpoints returning `{ "success", "message", "data" }`.
- **PDO / InnoDB / ACID:** Prepared SQL statements + atomic database transactions preventing negative stock or partial writes.
- **RBAC / CSRF / BCRYPT / CSP / MIME / RCE:** Role-Based Access Control, Cross-Site Request Forgery token verification, one-way password hashing, Content-Security-Policy header, binary upload content validation, and Remote Code Execution prevention.
- **QR / SVG / CSV / OKLCH / HIG / XAMPP / LAMP:** Vector QR codes & 2D floor plans, spreadsheet exports, perceptually uniform CSS colours, Apple Human Interface Guidelines ergonomics, and local Apache/PHP/MySQL server stacks.

</details>

<br />

---

<div align="center">
  <sub>Meridian Industrial Supplies Ltd. &middot; <a href="tests/test-report/TEST_REPORT.md">QA Test Report</a> &middot; <a href="LICENSE">License</a></sub>
</div>
