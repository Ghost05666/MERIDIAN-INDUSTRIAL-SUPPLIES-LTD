# Meridian SIWMS

**Smart Inventory and Warehouse Management System**

Build smarter warehouse operations with integrated inventory tracking, 6-tier location addressing, barcode scanning, ESP32 hardware, and centralised Warehouse WH1 management.

[Overview](#overview) · [Features](#features) · [Architecture](#architecture) · [Warehouse Structure](#warehouse-structure) · [Technology](#technology) · [Installation & Setup Guide](#installation--setup-guide) · [Inventory Traceability](#inventory-traceability) · [Project Structure](#project-structure) · [Project Status](#project-status)

---

## Overview

Meridian SIWMS is a warehouse management solution developed for **Meridian Industrial Supplies Ltd.**

The platform centralises Warehouse `WH1` operations, improves inventory accuracy, and provides visibility into stock balances, receiving/inspection holds, and storage locations across all ten approved operational zones (`Z01`–`Z10`).

### Project Objectives

- Centralise inventory balances and warehouse records in MySQL/MariaDB.
- Maintain strict accountability and traceability across stock movements.
- Support product identification and floor workflows through barcode-scanning hardware.
- Monitor Warehouse `WH1` zone utilisation (`Z01`–`Z10`) and stock status breakdowns.
- Enforce server-side session authentication and environment-based configuration.

---

## Features

- **Operator Authentication & Session Guards (`auth/` + `api/auth.php`):** Split-screen sign-in and password reset flow backed by `SIWMS_database.users` (`password_verify` bcrypt hashing) and hardened `SIWMS_SESSION` cookies.
- **Warehouse WH1 Dashboard (`dashboard/index.php`):** Live KPI metrics, operator shift directory, zone coverage heatmap (`Z01`–`Z10`), zone bar chart, 6-tier bin code validator, and filterable `inventory_balances` table.
- **Bottom-Right Notification System (`assets/js/notifications.js`):** GSAP-animated `SiwmsToast` stack (`SiwmsToast.show / info / success / warning / error`) used across authentication, validation, and operational inspections.
- **Structured Warehouse Hierarchy (`Z01`–`Z10`):** Enforces valid WH1 zone codes, location types (`Staging`, `Inspection`, `Storage`, `Picking`, `Packing`, `Dispatch`, `Quarantine`), and non-negative stock constraints.
- **Hardware Layer (`hardware/esp32/`):** ESP32 microcontroller sketch and C++ client modules for physical floor barcode scanning.

---

## Architecture

```text
                 MERIDIAN SIWMS
                        |
          +-------------+-------------+
          |                           |
   Web Application             Hardware Layer
          |                           |
 HTML5 / CSS3 / JS                  ESP32
    PHP 8.2 (PDO)                    C++
          |                           |
          +-------------+-------------+
                        |
            MariaDB / MySQL (InnoDB)
                SIWMS_database
```

---

## Warehouse Structure

The system operates using one centralised warehouse identified as `WH1`.

### Approved Warehouse Zones

| Code | Zone | Purpose |
|---|---|---|
| `Z01` | Receiving | Incoming goods staging |
| `Z02` | Inspection | Quality inspection |
| `Z03` | Raw Materials Storage | Raw industrial stock |
| `Z04` | Components Storage | Components and assemblies |
| `Z05` | Finished Goods Storage | Completed goods |
| `Z06` | Production Supply | Production materials and WIP |
| `Z07` | Picking | Order picking lanes |
| `Z08` | Packing | Order consolidation and packing |
| `Z09` | Dispatch | Outgoing dispatch bays |
| `Z10` | Returns and Quarantine | Returned and restricted stock |

### Location Hierarchy

```text
Warehouse (WH1)
 └── Zone (Z01–Z10)
      └── Aisle (A01+)
           └── Rack (R01+)
                └── Shelf (S01+)
                     └── Bin (B01+)
```

**Location code example:**

```text
WH1-Z03-A02-R04-S02-B05
```

---

## Technology

| Technology | Purpose |
|---|---|
| HTML5 / CSS3 | Responsive split-screen auth & operations dashboard UI |
| JavaScript (ES6) | Client validation, filtering, `SiwmsToast` notifications, interactive charts |
| GSAP 3.12 | Smooth toast entrance/reflow animations (`prefers-reduced-motion` aware) |
| PHP 8.2+ (PDO) | Server-side session auth, JSON APIs, and `SIWMS_database` queries |
| MariaDB 10.4+ / MySQL 8+ | Relational InnoDB storage with `CHECK` & foreign key constraints |
| C++ / ESP32 | Embedded barcode-scanner hardware client |
| Apache (`mod_rewrite`) | Root routing to `auth/login.php` and `.env` HTTP protection |

---

## Installation & Setup Guide

Follow these steps carefully to run Meridian SIWMS locally (tested with XAMPP on Linux `/opt/lampp` and compatible with Windows/macOS XAMPP or standalone Apache + PHP + MariaDB/MySQL).

### Prerequisites

Ensure the following are installed before starting:

- **Apache HTTP Server** with `mod_rewrite` enabled and `.htaccess` overrides permitted (`AllowOverride All`)
- **PHP 8.1 or 8.2+** with the **`pdo_mysql`** extension enabled
- **MariaDB 10.4+** or **MySQL 8.0+** (with `CHECK` constraint support)
- **Git**
- *(Optional, for floor scanner)* **Arduino IDE** or **PlatformIO** with ESP32 board support

---

### Step 1: Clone the Repository into Your Web Root

Place the project inside your Apache document root under the folder name `MERIDIAN-INDUSTRIAL-SUPPLIES-LTD` (note that `.htaccess` sets `RewriteBase /MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/`).

**Linux (XAMPP):**

```bash
cd /opt/lampp/htdocs
git clone https://github.com/Ghost05666/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD.git
cd MERIDIAN-INDUSTRIAL-SUPPLIES-LTD
```

**Windows (XAMPP):**

```powershell
cd C:\xampp\htdocs
git clone https://github.com/Ghost05666/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD.git
cd MERIDIAN-INDUSTRIAL-SUPPLIES-LTD
```

> **Note:** If you host the site under a different folder name or a dedicated Apache VirtualHost root (`/`), update `RewriteBase` in `.htaccess` accordingly.

---

### Step 2: Start Apache & MySQL and Verify `.htaccess` Support

1. Start **Apache** and **MySQL/MariaDB** from your XAMPP Control Panel or terminal:
   - **Linux:** `sudo /opt/lampp/lampp start`
   - **Windows:** Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Confirm Apache's `httpd.conf` allows `.htaccess` overrides for your document root (`AllowOverride All`) and loads `mod_rewrite`:
   - `LoadModule rewrite_module modules/mod_rewrite.so` must be uncommented.
   - Inside `<Directory "/opt/lampp/htdocs">` (or `C:/xampp/htdocs`), ensure `AllowOverride All` is set.
   - Restart Apache if you edited `httpd.conf`.

---

### Step 3: Import the Database (`database/SIWMS_database.sql`)

The repository includes a complete phpMyAdmin export of the database at **`database/SIWMS_database.sql`** (20 InnoDB tables, foreign keys, `CHECK` constraints, `roles`, `zones` `Z01`–`Z10`, `locations`, `products`, `inventory_balances`, sample purchase/customer orders, and user accounts).

Choose **either** Option A (phpMyAdmin GUI) or Option B (MySQL CLI).

#### Option A: Import via phpMyAdmin (Browser GUI)

1. Open **`http://localhost/phpmyadmin/`** in your browser.
2. Click the **Import** tab at the top of phpMyAdmin (no need to create the database manually — `SIWMS_database.sql` includes `CREATE DATABASE IF NOT EXISTS SIWMS_database` and `USE SIWMS_database`).
3. Click **Choose File** and select:
   `MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/database/SIWMS_database.sql`
4. Keep **Format** set to `SQL` and click **Import** (or **Go**) at the bottom.
5. Verify in the left sidebar that `SIWMS_database` now appears with **20 tables** (`audit_log`, `customer_orders`, `customer_order_lines`, `inspections`, `inspection_outcomes`, `inventory_balances`, `inventory_transactions`, `locations`, `pick_activities`, `products`, `purchase_orders`, `purchase_order_lines`, `receipts`, `receipt_lines`, `returns`, `return_lines`, `roles`, `shipments`, `users`, `zones`).

#### Option B: Import via Terminal (`mysql` CLI)

**Linux (XAMPP):**

```bash
/opt/lampp/bin/mysql -u root < /opt/lampp/htdocs/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/database/SIWMS_database.sql
```

**Windows (XAMPP):**

```powershell
C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\MERIDIAN-INDUSTRIAL-SUPPLIES-LTD\database\SIWMS_database.sql
```

*(Add `-p` if your local MySQL `root` user requires a password.)*

Verify the import succeeded:

```bash
/opt/lampp/bin/mysql -u root SIWMS_database -e "SHOW TABLES; SELECT zone_code, zone_name FROM zones ORDER BY zone_code;"
```

You should see `20` tables and `10` rows (`Z01` through `Z10`).

---

### Step 4: Create & Configure the `.env` File

`config/database.php` automatically loads environment variables from `.env` (or `.env.local`) in the project root. `.env` is ignored by Git and blocked over HTTP by `.htaccess`.

1. Generate a secure 64-character hex application key using PHP:

   **Linux (XAMPP):**
   ```bash
   /opt/lampp/bin/php -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"
   ```

   **Windows (XAMPP):**
   ```powershell
   C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32)) . PHP_EOL;"
   ```

2. Create a file named `.env` in the root folder (`MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/.env`) with the following variables, substituting your own database credentials and generated keys:

```dotenv
# Application Environment
SIWMS_APP_ENV=local
SIWMS_APP_KEY=<paste-your-64-char-hex-key-here>

# Database Connection (SIWMS_database)
SIWMS_DB_HOST=127.0.0.1
SIWMS_DB_PORT=3306
SIWMS_DB_NAME=SIWMS_database
SIWMS_DB_USER=root
SIWMS_DB_PASS=
SIWMS_DB_CHARSET=utf8mb4
# Linux XAMPP socket (leave empty on Windows or if connecting over TCP 127.0.0.1)
SIWMS_DB_SOCKET=/opt/lampp/var/mysql/mysql.sock

# Hardware & Optional OAuth Placeholders
SIWMS_HARDWARE_API_KEY=<generate-a-random-hex-key-for-esp32>
SIWMS_OAUTH_GOOGLE_CLIENT_ID=
SIWMS_OAUTH_GOOGLE_CLIENT_SECRET=
SIWMS_OAUTH_MICROSOFT_CLIENT_ID=
SIWMS_OAUTH_MICROSOFT_CLIENT_SECRET=
```

> **Windows Note:** Leave `SIWMS_DB_SOCKET=` empty on Windows so PDO connects via TCP (`127.0.0.1:3306`).

3. Verify PHP can connect to `SIWMS_database`:

```bash
/opt/lampp/bin/php -r "require 'config/database.php'; var_dump(getDbConnection()->query('SELECT DATABASE()')->fetchColumn());"
```

Expected output: `string(14) "SIWMS_database"`

---

### Step 5: Set Operator Account Passwords

`database/SIWMS_database.sql` seeds three role tiers in `roles` (`1`: `Administrator`, `2`: `Receiving and QC`, `3`: `Warehouse Operator`). The demo placeholder accounts (`admin_demo`, `qc_demo`, `operator_demo`) carry `REPLACE_WITH_SECURE_PASSWORD_HASH` until you set passwords for them or add your own operator account.

To set a password for an existing account (for example `admin_demo`) or create a new user:

1. Generate a bcrypt password hash via PHP CLI:

   ```bash
   /opt/lampp/bin/php -r "echo password_hash('ChangeMe123!', PASSWORD_BCRYPT) . PHP_EOL;"
   ```

2. Update or insert the user in `SIWMS_database`:

   ```sql
   -- Example: activate login for admin_demo with the generated bcrypt hash
   UPDATE users
   SET password_hash = '$2y$10$REPLACE_WITH_OUTPUT_FROM_PHP_PASSWORD_HASH'
   WHERE username = 'admin_demo';
   ```

   Or create a new operator row:

   ```sql
   INSERT INTO users (role_id, username, full_name, password_hash, is_active)
   VALUES (1, 'operator@meridiansupplies.com', 'WH1 Operator', '$2y$10$REPLACE_WITH_OUTPUT_FROM_PHP_PASSWORD_HASH', 1);
   ```

---

### Step 6: Launch and Verify in the Browser

1. Open **`http://localhost/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/`** in your browser.
   - `.htaccess` redirects `/` (and legacy `/index.php`) automatically to `http://localhost/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/auth/login.php`.
2. Verify `.env` protection by visiting `http://localhost/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/.env` — Apache should return **`403 Forbidden`**.
3. Sign in at **`auth/login.php`** using an active operator account from Step 5.
4. Upon authentication, you are redirected to **`dashboard/index.php`**, displaying live `SIWMS_database` metrics, WH1 zone coverage (`Z01`–`Z10`), and inventory balances.
5. Click **Verify bin** or any row's **Inspect** button to verify the bottom-right `SiwmsToast` notification system.

---

### Step 7: ESP32 Hardware Setup (Optional)

1. Open `hardware/esp32/esp32.ino` in Arduino IDE (or PlatformIO).
2. Copy/configure credentials in `hardware/esp32/config.h` (or gitignored `hardware/esp32/secrets.h`) with your Wi-Fi SSID, server IP (`http://<host-ip>/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/api/hardware.php`), and `SIWMS_HARDWARE_API_KEY`.
3. Connect your ESP32 board and barcode scanner, compile, and flash the firmware.

---

### Troubleshooting Common Setup Issues

| Symptom | Cause | Fix |
|---|---|---|
| Visiting `/` shows **404** or directory listing | `mod_rewrite` disabled or `AllowOverride` set to `None` | Enable `mod_rewrite` in `httpd.conf`, set `AllowOverride All` for `htdocs`, and restart Apache. |
| Redirect points to wrong path | Folder renamed or hosted at VirtualHost root `/` | Update `RewriteBase /MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/` in `.htaccess` to match your URL base path. |
| Database connection failed (`PDOException`) | MySQL stopped, wrong credentials, or bad socket path | Ensure MySQL is running, check `.env` `SIWMS_DB_USER` / `SIWMS_DB_PASS`, and set `SIWMS_DB_SOCKET=` empty on Windows. |
| Login shows *"Invalid credentials"* | Account uses `REPLACE_WITH_SECURE_PASSWORD_HASH` | Generate a bcrypt hash with PHP (`password_hash`) and update `users.password_hash` per Step 5. |

---

## Inventory Traceability

Every stock movement maintains paired updates across `inventory_balances` and `inventory_transactions` inside database transactions (`dbTransaction()` in `config/database.php`):

- Product ID & SKU
- Non-negative quantity (`CHECK (quantity >= 0)`)
- Source & destination locations (`WH1` hierarchy)
- Stock status (`Available`, `Awaiting Inspection`, `Quarantined`, `Returned`, `Damaged`, `Rejected`, `Awaiting Disposal`)
- Transaction type (`Receipt`, `Put-away`, `Transfer`, `Pick`, `Dispatch`, `Return`, `Adjustment`)
- Responsible operator (`performed_by` foreign key to `users`)
- UTC timestamp & reason reference

---

## Project Structure

```text
MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/
│
├── api/
│   ├── auth.php                 # Operator login, forgot-password, and logout API
│   ├── hardware.php
│   ├── inventory.php
│   ├── orders.php
│   ├── receiving.php
│   ├── reports.php
│   ├── returns.php
│   └── warehouse.php
│
├── assets/
│   ├── css/
│   │   ├── auth.css             # Split-screen authentication & carousel styles
│   │   ├── components.css       # Shared Plus Jakarta Sans @font-face & SiwmsToast
│   │   ├── dashboard.css        # WH1 operations dashboard styles
│   │   ├── landing.css
│   │   ├── main.css
│   │   └── responsive.css
│   ├── fonts/
│   │   └── plus-jakarta-sans-*.woff2
│   ├── images/
│   │   ├── brand-mark.svg       # Shared 3D cube emblem
│   │   └── favicon.svg          # Transparent #7072F3 3D cube SVG favicon
│   └── js/
│       ├── api.js
│       ├── auth.js              # Form validation, password toggle, carousel & login fetch
│       ├── dashboard.js         # Dashboard filters, charts, pager & bin validator
│       ├── main.js
│       ├── navigation.js
│       └── notifications.js     # GSAP bottom-right SiwmsToast notification manager
│
├── auth/
│   ├── _showcase.php            # 3-slide warehouse capability carousel partial
│   ├── forgot-password.php
│   └── login.php
│
├── config/
│   ├── app.php
│   └── database.php             # .env loader, PDO connection & dbTransaction()
│
├── dashboard/
│   ├── index.php                # Authenticated Warehouse WH1 operations dashboard
│   ├── inventory-summary.php
│   └── warehouse-overview.php
│
├── database/
│   ├── SIWMS_database.sql       # Complete exported phpMyAdmin database (schema + seed data)
│   ├── schema.sql
│   └── seeds.sql
│
├── hardware/
│   └── esp32/
│       ├── api_client.cpp
│       ├── api_client.h
│       ├── barcode_scanner.cpp
│       ├── barcode_scanner.h
│       ├── config.h
│       └── esp32.ino
│
├── includes/
│   ├── auth.php                 # Session lifecycle & requireAuth() guard
│   ├── footer.php
│   ├── functions.php
│   ├── header.php
│   └── sidebar.php
│
├── modules/
│   ├── dispatch/index.php
│   ├── inventory/{index,products,stock-levels,transactions}.php
│   ├── packing/index.php
│   ├── picking/index.php
│   ├── receiving/{index,inspection,purchase-orders}.php
│   ├── reports/index.php
│   ├── returns/index.php
│   └── warehouse/{floor-plan,index,locations,qr-codes,transfers}.php
│
├── services/
│   ├── HardwareService.php
│   ├── InventoryService.php
│   ├── LocationService.php
│   └── TransactionService.php
│
├── .gitignore
├── .htaccess                    # Root redirect to auth/login.php & .env HTTP deny
├── LICENSE
└── README.md
```

---

## Project Status

**Active Development** — Meridian SIWMS is developed as a university capstone project for academic and demonstration purposes under Meridian Industrial Supplies Ltd. Operational datasets are simulated.
