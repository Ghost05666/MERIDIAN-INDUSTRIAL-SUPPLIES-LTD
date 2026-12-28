<div align="center">

<br />

<img src="../../assets/images/brand-mark.svg" alt="Meridian SIWMS" width="52" height="52" />

<h1>Quality Assurance &amp; Visual Test Report</h1>

<p>
  <strong>Meridian SIWMS</strong> &middot; Smart Inventory &amp; Warehouse Management System<br />
  <sub>Meridian Industrial Supplies Ltd. &middot; Tested 2026-12-28</sub>
</p>

<p>
  <img src="https://img.shields.io/badge/Result-100%2F100%20Passing-484AE0?style=flat-square" alt="100/100 Passing" />
  <img src="https://img.shields.io/badge/Runtime-PHP%208.2.4%20%C2%B7%20MariaDB%2010.4.28-1D1D1F?style=flat-square" alt="PHP 8.2.4 and MariaDB 10.4.28" />
  <img src="https://img.shields.io/badge/Viewport-Chrome%201440%C3%97900%20%402x-1D1D1F?style=flat-square" alt="Chrome 1440x900 @2x" />
  <img src="https://img.shields.io/badge/Console%20Errors-0-1D1D1F?style=flat-square" alt="0 Console Errors" />
</p>

<br />

<p>
  <a href="#executive-summary">Summary</a> &nbsp;&middot;&nbsp;
  <a href="#automated-test-suite">Automated Suite</a> &nbsp;&middot;&nbsp;
  <a href="#visual-and-functional-qa">Visual QA</a> &nbsp;&middot;&nbsp;
  <a href="#authentication-and-telemetry">Auth &amp; Telemetry</a> &nbsp;&middot;&nbsp;
  <a href="#inbound-and-inventory">Inbound</a> &nbsp;&middot;&nbsp;
  <a href="#warehouse-and-fulfilment">Warehouse</a> &nbsp;&middot;&nbsp;
  <a href="#manufacturing-and-analytics">MRP &amp; Reports</a> &nbsp;&middot;&nbsp;
  <a href="#administration-and-rbac">RBAC</a> &nbsp;&middot;&nbsp;
  <a href="../../README.md">README</a>
</p>

</div>

<br />

---

## Executive Summary

All **100 verification checks** across static syntax linting, automated security & database testing, and live browser QA passed with **0 failures** and **0 unexpected console errors** on **macOS XAMPP** (`Apache` · `PHP 8.2.4` · `MariaDB 10.4.28 InnoDB`).

<table>
  <tr>
    <td width="25%" align="center">
      <sub>TOTAL VERIFIED</sub><br />
      <strong>100 / 100</strong><br />
      <sub>100% Pass Rate</sub>
    </td>
    <td width="25%" align="center">
      <sub>PHP SYNTAX LINT</sub><br />
      <strong>56 / 56</strong><br />
      <sub>Zero Syntax Errors</sub>
    </td>
    <td width="25%" align="center">
      <sub>AUTOMATED CLI &amp; DB</sub><br />
      <strong>20 / 20</strong><br />
      <sub>Domain · Security · MySQL</sub>
    </td>
    <td width="25%" align="center">
      <sub>BROWSER VISUAL QA</sub><br />
      <strong>24 / 24</strong><br />
      <sub>Chrome 1440&times;900 (@2x)</sub>
    </td>
  </tr>
</table>

<br />

| Suite | Passed | Failed | Skipped | Scope & Coverage |
|---|---:|---:|---:|---|
| **PHP Syntax Lint (`php -l`)** | **56** | 0 | 0 | Every `.php` file across root, `config/`, `includes/`, `auth/`, `modules/`, `api/`, and `tests/` |
| **Automated CLI Suite (`tests/run_tests.php`)** | **20** | 0 | 0 | 7 Domain & Schema + 7 Security Hardening + 6 Live MySQL Integration checks |
| **Live Browser Visual & Functional QA** | **24** | 0 | 0 | All 14 operational modules, 2D SVG, 3D Three.js, QR Scanner, and RBAC; **0 unexpected console errors** |
| **Total Verified Checks** | **100** | **0** | **0** | **100% PASS** |

<br />

---

## Automated Test Suite

Executed directly against the live local database via:

```bash
/Applications/XAMPP/xamppfiles/bin/php tests/run_tests.php
```

### Domain & Static Architecture (7 / 7)

| ID | Test Case | Verified Outcome | Status |
|---|---|---|---|
| `AUTO-01` | Approved warehouse zone count | Exactly 10 descriptive zones configured in `SIWMS_APPROVED_ZONES` | **PASS** |
| `AUTO-02` | Zone naming compliance | Semantic codes (`REC`, `QC`, `RAW`, `COMP`, `FG`, `PROD`, `PICK`, `PACK`, `DISP`, `RET`); zero `Z01`–`Z10` | **PASS** |
| `AUTO-03` | Default currency configuration | Currency constant equals `NGN` (`₦`) | **PASS** |
| `AUTO-04` | Native PHP QR Code generator | `SiwmsQrCode::renderSvg('RAW-A01-R02-S03-B04')` emits valid scannable `<svg>` markup | **PASS** |
| `AUTO-05` | Relational schema completeness | `database/schema.sql` defines all 38 required InnoDB tables | **PASS** |
| `AUTO-06` | Seed data naming compliance | `database/seed.sql` contains zero legacy `Z01`–`Z10` codes | **PASS** |
| `AUTO-07` | Seed data descriptive zone names | Seeds `Receiving & Unloading Area` through `Returns & Quarantine Area` | **PASS** |

### Security Hardening (7 / 7)

| ID | Test Case | Verified Outcome | Status |
|---|---|---|---|
| `SEC-01` | CSV formula injection neutralization | `sanitizeCsvCell('=CMD|"/C calc"!A0')` prefixes leading `=` with `'` | **PASS** |
| `SEC-02` | CSV normal cell preservation | `sanitizeCsvCell('Steel Sheet')` remains unchanged | **PASS** |
| `SEC-03` | Password strength validation | Rejects short/weak passwords; accepts `Meridian@2026` | **PASS** |
| `SEC-04` | Brute-force rate limiter block | Blocks bucket (`allowed === false`) after maximum failed attempts | **PASS** |
| `SEC-05` | Rate limiter reset | Clears cleanly (`allowed === true`) after `clearRateLimit()` | **PASS** |
| `SEC-06` | Root `.htaccess` hardening | `Options -Indexes` enabled; blocks `config/`, `includes/`, `database/`, `tests/`, `.env` | **PASS** |
| `SEC-07` | Upload RCE protection (`storage/.htaccess`) | Disables PHP engine (`php_flag engine off`) and denies script extensions | **PASS** |

### Live MySQL Integration & Business Rules (6 / 6)

| ID | Test Case | Verified Outcome | Status |
|---|---|---|---|
| `DB-01` | All 38 tables live in `SIWMS_database` | `SHOW TABLES` returns 38 InnoDB tables | **PASS** |
| `DB-02` | Approved zones seeded | `SELECT COUNT(*) FROM zones` equals `10` | **PASS** |
| `DB-03` | Industrial product catalogue seeded | `SELECT COUNT(*) FROM products` equals `15` | **PASS** |
| `DB-04` | Negative stock prevention | Deducting `-999999` units inside a transaction throws `RuntimeException` and rolls back | **PASS** |
| `DB-05` | Location capacity violation prevention | Storing `999999` units throws `Capacity exceeded` and rolls back | **PASS** |
| `DB-06` | Bcrypt authentication verification | `password_verify('Meridian@2026', $hash)` returns `true` for `admin` | **PASS** |

<br />

---

## Visual and Functional QA

All **24 screenshots** were captured live in Chrome (`1440×900`, `@2x`) against `http://localhost/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/` and archived in [`screenshots/`](screenshots/). Click any image to inspect at full resolution.

<details>
<summary><strong>Quick Index — All 24 Verified Browser Checks</strong></summary>

<br />

| ID | Screen / Verification | Route / Action | Console Errors | Status |
|---|---|---|---:|---|
| `UI-01` | `.env` Direct Access Blocked | `/.env` (`HTTP 403`) | 0 | **PASS** |
| `UI-02` | Split-Screen Login Page | `/login.php` | 0 | **PASS** |
| `UI-03` | Invalid Credentials Toast | `admin` / `WrongPassword123` (`HTTP 401`) | 0 | **PASS** |
| `UI-04` | Operations Dashboard (14 KPIs) | `/dashboard.php` | 0 | **PASS** |
| `UI-05` | Dashboard Charts, Alerts & Ledger | `/dashboard.php` (scrolled) | 0 | **PASS** |
| `UI-06` | Product Catalogue & Detail Modal | `/modules/products/index.php` | 0 | **PASS** |
| `UI-07` | Procurement & Suppliers | `/modules/procurement/index.php` | 0 | **PASS** |
| `UI-08` | Goods Receiving (GRN) | `/modules/receiving/index.php` | 0 | **PASS** |
| `UI-09` | Quality Control Inspection | `/modules/quality-control/index.php` | 0 | **PASS** |
| `UI-10` | Put-away Management | `/modules/warehouse/putaway.php` | 0 | **PASS** |
| `UI-11` | Inventory Overview | `/modules/inventory/index.php` | 0 | **PASS** |
| `UI-12` | Interactive 2D SVG Floor Plan | `/modules/warehouse/index.php` (2D) | 0 | **PASS** |
| `UI-13` | Interactive 3D Warehouse (Three.js) | `/modules/warehouse/index.php` (3D) | 0 | **PASS** |
| `UI-14` | QR Code Labels & Location Inspector | `/modules/warehouse/index.php` (QR) | 0 | **PASS** |
| `UI-15` | Customer Orders & FIFO Reservations | `/modules/orders/index.php` (Orders) | 0 | **PASS** |
| `UI-16` | Packing & Dispatch Confirmation | `/modules/orders/index.php` (Dispatch) | 0 | **PASS** |
| `UI-17` | Returns & Quarantine Management | `/modules/returns/index.php` | 0 | **PASS** |
| `UI-18` | Production Planning & Orders | `/modules/production/index.php` (Orders) | 0 | **PASS** |
| `UI-19` | Live MRP Shortages | `/modules/production/index.php` (MRP) | 0 | **PASS** |
| `UI-20` | Notifications & Operational Alerts | `/modules/notifications/index.php` | 0 | **PASS** |
| `UI-21` | Reports & Analytics (5 KPIs · 12 CSVs) | `/modules/reports/index.php` | 0 | **PASS** |
| `UI-22` | Administration (Users & 7 Roles) | `/modules/administration/index.php` | 0 | **PASS** |
| `UI-23` | RBAC Sidebar Filtering (`rider`) | `/logout.php` → `/dashboard.php` | 0 | **PASS** |
| `UI-24` | Server-Side RBAC Enforcement (`403`) | `/modules/administration/index.php` (`rider`) | 0 | **PASS** |

</details>

<br />

### Authentication and Telemetry

<table>
  <tr>
    <td width="50%" valign="top">
      <img src="screenshots/01_env_403_blocked.png" alt="UI-01 .env 403 Forbidden" width="100%" /><br /><br />
      <strong><code>UI-01</code> &mdash; <code>.env</code> Direct Access Blocked (403)</strong> &middot; <code>PASS</code><br />
      <sub><code>http://localhost/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/.env</code></sub><br /><br />
      Apache returned <strong>HTTP 403 Forbidden</strong> ("Access forbidden!"), preventing environment credentials from ever leaking over HTTP.
    </td>
    <td width="50%" valign="top">
      <img src="screenshots/02_login_page.png" alt="UI-02 Split-Screen Login Page" width="100%" /><br /><br />
      <strong><code>UI-02</code> &mdash; Split-Screen Login Page</strong> &middot; <code>PASS</code><br />
      <sub><code>/login.php</code></sub><br /><br />
      Split-screen authentication shell rendered cleanly with the Meridian SIWMS brand mark, CSRF token, interactive isometric showcase panel, and demo credentials disclosure; 0 console errors.
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <img src="screenshots/03_login_invalid_error.png" alt="UI-03 Invalid Credentials Toast" width="100%" /><br /><br />
      <strong><code>UI-03</code> &mdash; Invalid Credentials Rejection</strong> &middot; <code>PASS</code><br />
      <sub>Submitted <code>admin</code> / <code>WrongPassword123</code></sub><br /><br />
      API returned expected <strong>HTTP 401 Unauthorized</strong> and surfaced the dark bottom-right <code>SiwmsToast</code>: <em>"Validation error — Invalid credentials. Please check your password."</em>
    </td>
    <td width="50%" valign="top">
      <img src="screenshots/04_dashboard_kpis.png" alt="UI-04 Operations Dashboard 14 KPIs" width="100%" /><br /><br />
      <strong><code>UI-04</code> &mdash; Operations Dashboard (14 Live KPIs)</strong> &middot; <code>PASS</code><br />
      <sub><code>/dashboard.php</code> &middot; Signed in as <code>admin</code></sub><br /><br />
      All 14 MySQL KPIs populated with zero <code>--</code> placeholders: <strong>15</strong> products, <strong>2,488</strong> qty, <strong>₦183,973,500.00</strong> valuation, <strong>2,213</strong> available, <strong>133</strong> reserved, <strong>1</strong> low-stock, <strong>1</strong> out-of-stock, <strong>1</strong> pending QC, <strong>1</strong> pending put-away, <strong>3</strong> active POs, <strong>1</strong> production order, <strong>1</strong> pending dispatch, <strong>138</strong> quarantined, <strong>27.7%</strong> capacity; 0 console errors.
    </td>
  </tr>
</table>

<br />

<table>
  <tr>
    <td width="100%" valign="top">
      <img src="screenshots/05_dashboard_charts_ledger.png" alt="UI-05 Dashboard Charts, Alerts, Tasks and Ledger" width="100%" /><br /><br />
      <strong><code>UI-05</code> &mdash; Dashboard Charts, Alerts, Tasks &amp; Recent Transactions</strong> &middot; <code>PASS</code><br />
      <sub><code>/dashboard.php</code> (scrolled view)</sub><br /><br />
      All 6 Chart.js visualisations rendered alongside Active Alerts &amp; Notifications, Pending Operational Tasks, Audit Feed, and the immutable Recent Inventory Transactions ledger; 0 console errors.
    </td>
  </tr>
</table>

<br />

### Inbound and Inventory

<table>
  <tr>
    <td width="50%" valign="top">
      <img src="screenshots/06_products_detail_modal.png" alt="UI-06 Products Detail Modal" width="100%" /><br /><br />
      <strong><code>UI-06</code> &mdash; Product Catalogue &amp; Detail Modal</strong> &middot; <code>PASS</code><br />
      <sub><code>/modules/products/index.php</code></sub><br /><br />
      All 15 industrial products loaded in NGN. Opening <strong>Details</strong> on <code>Viton High-Temp Hydraulic Seal Kit</code> (<code>MIS-MRO-001</code>) displayed live valuation (<code>₦318,000.00</code>), location (<code>RET-HOLD01</code>), and transaction history; 0 console errors.
    </td>
    <td width="50%" valign="top">
      <img src="screenshots/07_procurement_pos.png" alt="UI-07 Procurement and Suppliers" width="100%" /><br /><br />
      <strong><code>UI-07</code> &mdash; Procurement &amp; Suppliers</strong> &middot; <code>PASS</code><br />
      <sub><code>/modules/procurement/index.php</code></sub><br /><br />
      Purchase Orders (<code>PO-2026-0001</code> through <code>PO-2026-0003</code>) loaded with supplier details, NGN totals (incl. 7.5% VAT), status badges, and role-appropriate approval/cancel controls; 0 console errors.
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <img src="screenshots/08_goods_receiving.png" alt="UI-08 Goods Receiving GRN" width="100%" /><br /><br />
      <strong><code>UI-08</code> &mdash; Goods Receiving (GRN)</strong> &middot; <code>PASS</code><br />
      <sub><code>/modules/receiving/index.php</code></sub><br /><br />
      Approved/Partially Received PO selector, receiving dock bay dropdown (<code>REC-DOCK01</code>/<code>02</code>), partial delivery entry table, and GRN history (<code>GRN-2026-0001</code>, <code>GRN-2026-0002</code>) rendered cleanly; 0 console errors.
    </td>
    <td width="50%" valign="top">
      <img src="screenshots/09_quality_control.png" alt="UI-09 Quality Control Inspection" width="100%" /><br /><br />
      <strong><code>UI-09</code> &mdash; Quality Control &amp; Reconciliation</strong> &middot; <code>PASS</code><br />
      <sub><code>/modules/quality-control/index.php</code></sub><br /><br />
      Uninspected GRN lots, live reconciliation validator (<code>Accepted + Damaged + Quarantined = Inspected</code>), evidence upload field, and inspection history (<code>QC-2026-0001</code>) loaded cleanly; 0 console errors.
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <img src="screenshots/10_putaway_management.png" alt="UI-10 Put-away Management" width="100%" /><br /><br />
      <strong><code>UI-10</code> &mdash; Put-away Management</strong> &middot; <code>PASS</code><br />
      <sub><code>/modules/warehouse/putaway.php</code></sub><br /><br />
      Accepted QC lots awaiting put-away loaded with smart-recommended storage bins, free capacity indicators, and recent put-away ledger history; 0 console errors.
    </td>
    <td width="50%" valign="top">
      <img src="screenshots/11_inventory_overview.png" alt="UI-11 Inventory Overview" width="100%" /><br /><br />
      <strong><code>UI-11</code> &mdash; Inventory Management Overview</strong> &middot; <code>PASS</code><br />
      <sub><code>/modules/inventory/index.php</code></sub><br /><br />
      Live stock balance rows loaded across zones with On Hand, Reserved, Available, Damaged/Quarantined, NGN value, status badges, and Transfer/Adjustment triggers; 0 console errors.
    </td>
  </tr>
</table>

<br />

### Warehouse and Fulfilment

<table>
  <tr>
    <td width="50%" valign="top">
      <img src="screenshots/12_warehouse_2d_floorplan.png" alt="UI-12 Warehouse 2D SVG Floor Plan" width="100%" /><br /><br />
      <strong><code>UI-12</code> &mdash; Interactive 2D SVG Floor Plan</strong> &middot; <code>PASS</code><br />
      <sub><code>/modules/warehouse/index.php</code> &middot; 2D Floor Plan tab</sub><br /><br />
      All 10 approved descriptive zones rendered with colour-coded bins (zero <code>Z01</code>–<code>Z10</code>). Clicking a bin in <strong>Raw Materials Storage</strong> populated the live Zone &amp; Location Inspector; 0 console errors.
    </td>
    <td width="50%" valign="top">
      <img src="screenshots/13_warehouse_3d_labelled.png" alt="UI-13 Warehouse 3D Three.js Labelled" width="100%" /><br /><br />
      <strong><code>UI-13</code> &mdash; 3D Warehouse (Three.js, Labelled)</strong> &middot; <code>PASS</code><br />
      <sub><code>/modules/warehouse/index.php</code> &middot; 3D Warehouse tab</sub><br /><br />
      WebGL Three.js scene rendered all 10 zones, perimeter outlines, capacity-scaled 3D racks, and crisp floating billboard labels for <strong>every zone and every storage bin</strong>, with label toggles and legend; 0 console errors.
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <img src="screenshots/14_warehouse_qr_scanner.png" alt="UI-14 Warehouse QR Labels and Scanner" width="100%" /><br /><br />
      <strong><code>UI-14</code> &mdash; QR Code Labels &amp; Location Inspector</strong> &middot; <code>PASS</code><br />
      <sub><code>/modules/warehouse/index.php</code> &middot; QR Labels &amp; Scanner tab</sub><br /><br />
      Native PHP QR SVG cards rendered for every bin. Clicking <strong>Inspect</strong> on <code>REC-DOCK01</code> queried live MySQL stock (<code>Cold-Rolled Carbon Steel Sheet (2mm)</code>, <code>120 / 600</code> = <code>20.0%</code>) and movements; 0 console errors.
    </td>
    <td width="50%" valign="top">
      <img src="screenshots/15_orders_dispatch.png" alt="UI-15 Customer Orders and FIFO Reservations" width="100%" /><br /><br />
      <strong><code>UI-15</code> &mdash; Customer Orders &amp; FIFO Reservations</strong> &middot; <code>PASS</code><br />
      <sub><code>/modules/orders/index.php</code> &middot; Customer Orders tab</sub><br /><br />
      Customer orders (<code>SO-2026-0001</code> through <code>SO-2026-0003</code>) rendered with line items, NGN totals, status badges, and Cancel &amp; Release controls; 0 console errors.
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <img src="screenshots/16_packing_dispatch_tab.png" alt="UI-16 Packing and Dispatch Confirmation" width="100%" /><br /><br />
      <strong><code>UI-16</code> &mdash; Packing &amp; Dispatch Confirmation</strong> &middot; <code>PASS</code><br />
      <sub><code>/modules/orders/index.php</code> &middot; Packing &amp; Dispatch tab</sub><br /><br />
      Packing form, Confirm Dispatch form, and Dispatch History (<code>DSP-2026-0001</code> with <strong>Mark Delivered</strong> action, <code>DSP-2026-0002</code>) rendered cleanly; 0 console errors.
    </td>
    <td width="50%" valign="top">
      <img src="screenshots/17_returns_quarantine.png" alt="UI-17 Returns and Quarantine" width="100%" /><br /><br />
      <strong><code>UI-17</code> &mdash; Returns &amp; Quarantine Management</strong> &middot; <code>PASS</code><br />
      <sub><code>/modules/returns/index.php</code></sub><br /><br />
      Active Quarantine Holds (<code>QRN-2026-0001</code>, <code>QRN-2026-0002</code>) with Release / Mark Damaged actions and Customer Returns History (<code>RMA-2026-0001</code>) loaded cleanly; 0 console errors.
    </td>
  </tr>
</table>

<br />

### Manufacturing and Analytics

<table>
  <tr>
    <td width="50%" valign="top">
      <img src="screenshots/18_production_orders.png" alt="UI-18 Production Planning and Orders" width="100%" /><br /><br />
      <strong><code>UI-18</code> &mdash; Production Planning &amp; Orders</strong> &middot; <code>PASS</code><br />
      <sub><code>/modules/production/index.php</code> &middot; Production Orders tab</sub><br /><br />
      Production orders (<code>PRD-2026-0001</code>, <code>PRD-2026-0002</code>) rendered with BOM versions, component issuance rows, wastage inputs, and Complete Production controls; 0 console errors.
    </td>
    <td width="50%" valign="top">
      <img src="screenshots/19_production_mrp.png" alt="UI-19 Production MRP Shortages" width="100%" /><br /><br />
      <strong><code>UI-19</code> &mdash; Live MRP Shortages</strong> &middot; <code>PASS</code><br />
      <sub><code>/modules/production/index.php</code> &middot; MRP Shortages tab</sub><br /><br />
      Live MRP engine rendered Gross Requirements, Available Stock, Reserved Stock, Scheduled PO Receipts, Net Requirements, and Shortages (flagging <code>MIS-CMP-003</code> Low Stock with net requirement of <code>2</code>); 0 console errors.
    </td>
  </tr>
  <tr>
    <td width="50%" valign="top">
      <img src="screenshots/20_notifications_alerts.png" alt="UI-20 Notifications and Alerts" width="100%" /><br /><br />
      <strong><code>UI-20</code> &mdash; Notifications &amp; Operational Alerts</strong> &middot; <code>PASS</code><br />
      <sub><code>/modules/notifications/index.php</code></sub><br /><br />
      All 11 live operational alerts rendered across severity levels (<code>danger</code>, <code>warning</code>, <code>info</code>) with individual Acknowledge and Acknowledge All controls; 0 console errors.
    </td>
    <td width="50%" valign="top">
      <img src="screenshots/21_reports_analytics.png" alt="UI-21 Reports and Analytics" width="100%" /><br /><br />
      <strong><code>UI-21</code> &mdash; Reports &amp; Analytics</strong> &middot; <code>PASS</code><br />
      <sub><code>/modules/reports/index.php</code></sub><br /><br />
      All 5 KPIs populated (<strong>100.0%</strong> Accuracy, <strong>27.7%</strong> Utilisation, <strong>33.3%</strong> Fulfilment, <strong>6.7%</strong> Stockout, <strong>0.02x</strong> Turnover) alongside the 12-report selector, Chart.js graph, data table, and Export CSV button; 0 console errors.
    </td>
  </tr>
</table>

<br />

### Administration and RBAC

<table>
  <tr>
    <td width="100%" valign="top">
      <img src="screenshots/22_administration_users.png" alt="UI-22 Administration Users and 7 Roles" width="100%" /><br /><br />
      <strong><code>UI-22</code> &mdash; Administration (Users, 7 Roles &amp; Custom Role Creation)</strong> &middot; <code>PASS</code><br />
      <sub><code>/modules/administration/index.php</code></sub><br /><br />
      All 8 user accounts across all 7 operational roles (including <strong>Dispatch Rider</strong>, <strong>Procurement Officer</strong>, <strong>Production Supervisor</strong>, and <strong>Inventory &amp; Finance Auditor</strong>) rendered with <strong>Add Role</strong> and <strong>Add User</strong> controls; 0 console errors.
    </td>
  </tr>
</table>

<br />

<table>
  <tr>
    <td width="50%" valign="top">
      <img src="screenshots/23_dispatch_rider_dashboard.png" alt="UI-23 Dispatch Rider Sidebar Filtering" width="100%" /><br /><br />
      <strong><code>UI-23</code> &mdash; RBAC Sidebar Filtering (Dispatch Rider)</strong> &middot; <code>PASS</code><br />
      <sub>Signed out via <code>/logout.php</code> &rarr; signed in as <code>rider</code> (<code>Tunde Adesina [Demo]</code>)</sub><br /><br />
      Navigation sidebar dynamically restricted to <strong>Dashboard</strong>, <strong>Orders &amp; Dispatch</strong>, and <strong>Notifications</strong> only — Administration, Products, Procurement, Quality Control, Production, and Reports are hidden; 0 console errors.
    </td>
    <td width="50%" valign="top">
      <img src="screenshots/24_rbac_access_denied.png" alt="UI-24 Server-Side RBAC 403 Access Denied" width="100%" /><br /><br />
      <strong><code>UI-24</code> &mdash; Server-Side RBAC Enforcement (403)</strong> &middot; <code>PASS</code><br />
      <sub>Direct access to <code>/modules/administration/index.php</code> as <code>rider</code></sub><br /><br />
      PHP server-side <code>requirePermission('admin.manage')</code> returned <strong>HTTP 403 Forbidden</strong> and rendered the <strong>Access Denied</strong> screen (<em>"Your role (Dispatch Rider) does not have permission to access this module."</em>).
    </td>
  </tr>
</table>

<br />

---

<div align="center">
  <sub>Meridian Industrial Supplies Ltd. &middot; <a href="../../README.md">Project README</a> &middot; <a href="screenshots/">Raw Screenshots (24)</a> &middot; <a href="../../LICENSE">License</a></sub>
</div>
