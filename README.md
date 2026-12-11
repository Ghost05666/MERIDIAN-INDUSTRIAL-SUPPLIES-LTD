# Meridian SIWMS

**Smart Inventory and Warehouse Management System**

Build smarter warehouse operations with integrated inventory tracking, barcode scanning, ESP32 hardware, and centralised warehouse management.

[Overview](#overview) · [Features](#features) · [Architecture](#architecture) · [Warehouse Structure](#warehouse-structure) · [Technology](#technology) · [Installation](#installation) · [Documentation](#documentation)

---

## Overview

Meridian SIWMS is a warehouse management solution developed for **Meridian Industrial Supplies Ltd.**

The platform is designed to centralise warehouse operations, improve inventory accuracy, and provide complete visibility into stock movements and storage locations.

By combining web-based management tools with embedded hardware, Meridian SIWMS provides an integrated approach to inventory identification, warehouse monitoring, and operational control.

### Project objectives

- Centralise inventory and warehouse records.
- Improve stock movement traceability.
- Automate product identification through barcode scanning.
- Monitor warehouse storage capacity and utilisation.
- Improve inventory accountability.
- Provide operational dashboards and reporting.

## Features

### Inventory Management

Manage products, stock balances, inventory availability, and stock classifications from a centralised platform.

### Barcode Integration

Use barcode-scanning hardware to identify products and support warehouse inventory operations.

### Warehouse Management

Organise inventory through a structured warehouse hierarchy with registered storage locations.

### Stock Traceability

Maintain transaction records for inventory movements, including quantities, locations, transaction types, timestamps, and responsible users.

### Warehouse Dashboard

Access operational summaries, inventory reports, low-stock alerts, and warehouse utilisation information.

### Hardware Integration

Integrate ESP32 microcontrollers and barcode-scanning hardware to support physical warehouse operations.

## Architecture

Meridian SIWMS combines a web application with embedded hardware components.

```text
             MERIDIAN SIWMS
                    |
        +-----------+-----------+
        |                       |
   Web Application         Hardware Layer
        |                       |
   HTML / CSS / JS          ESP32
        |                       |
       PHP                  C++
        |                       |
        +-----------+-----------+
                    |
             Data Management
```

## Warehouse Structure

The system operates using one centralised warehouse identified as `WH1`.

### Approved warehouse zones

| Code | Zone | Description |
|---|---|---|
| Z01 | Receiving | Incoming goods |
| Z02 | Inspection | Quality inspection |
| Z03 | Raw Materials Storage | Raw materials |
| Z04 | Components Storage | Components |
| Z05 | Finished Goods Storage | Finished products |
| Z06 | Production Supply | Production materials and WIP |
| Z07 | Picking | Order picking |
| Z08 | Packing | Order consolidation |
| Z09 | Dispatch | Outgoing goods |
| Z10 | Returns and Quarantine | Returned and restricted goods |

### Location hierarchy

```text
Warehouse
 └── Zone
      └── Aisle
           └── Rack
                └── Shelf
                     └── Bin
```

**Location code example:**

```text
WH1-Z03-A02-R04-S02-B05
```

Each registered location has a unique code used across stock records, transaction history, QR labels, and warehouse visualisation.

## Technology

Meridian SIWMS uses the following technologies:

| Technology | Purpose |
|---|---|
| HTML5 | Application structure |
| CSS3 | Interface styling |
| JavaScript | Frontend functionality |
| PHP | Server-side processing and dashboard |
| C++ | Embedded firmware |
| ESP32 | Microcontroller integration |
| Barcode Scanner | Product identification |
| Git | Version control |
| GitHub | Source code management |

## Installation

### Prerequisites

Ensure the following tools are available:

- PHP
- A compatible web server (Apache or equivalent)
- A supported database server
- C++ development environment
- ESP32 development support
- Git

### Clone the repository

```bash
git clone https://github.com/Ghost05666/MERIDIAN-INDUSTRIAL-SUPPLIES-LTD.git
```

Navigate into the project directory:

```bash
cd Meridian-SIWMS
```

### Application setup

Configure the PHP application and database connection according to the project's environment configuration.

Place the application in your web server's document root and start the required services.

### ESP32 setup

1. Connect the ESP32 to your development computer.
2. Open the embedded firmware project.
3. Configure the required hardware connections.
4. Compile and upload the firmware.
5. Test communication with the warehouse application.

*Detailed configuration instructions will be added as the project develops.*

## Inventory Traceability

Every stock movement should maintain a corresponding transaction record.

Transaction records include:

- Product ID
- Quantity
- Source location
- Destination location
- Stock status
- Transaction type
- User responsible
- Date and time
- Reference document

Inventory balances and transaction records must be updated together to maintain data integrity.

## Project Structure

```text
MERIDIAN-INDUSTRIAL-SUPPLIES-LTD/
│
├── api/
│   ├── auth.php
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
│   │   ├── auth.css
│   │   ├── components.css
│   │   ├── dashboard.css
│   │   ├── main.css
│   │   └── responsive.css
│   ├── icons/
│   ├── images/
│   │   └── meridian-logo.svg
│   └── js/
│       ├── api.js
│       ├── auth.js
│       ├── main.js
│       ├── navigation.js
│       └── notifications.js
│
├── auth/
│   ├── _showcase.php
│   ├── forgot-password.php
│   └── login.php
│
├── config/
│   ├── app.php
│   └── database.php
│
├── dashboard/
│   ├── index.php
│   ├── inventory-summary.php
│   └── warehouse-overview.php
│
├── database/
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
│   ├── auth.php
│   ├── footer.php
│   ├── functions.php
│   ├── header.php
│   └── sidebar.php
│
├── modules/
│   ├── dispatch/
│   │   └── index.php
│   ├── inventory/
│   │   ├── index.php
│   │   ├── products.php
│   │   ├── stock-levels.php
│   │   └── transactions.php
│   ├── packing/
│   │   └── index.php
│   ├── picking/
│   │   └── index.php
│   ├── receiving/
│   │   ├── index.php
│   │   ├── inspection.php
│   │   └── purchase-orders.php
│   ├── reports/
│   │   └── index.php
│   ├── returns/
│   │   └── index.php
│   └── warehouse/
│       ├── floor-plan.php
│       ├── index.php
│       ├── locations.php
│       ├── qr-codes.php
│       └── transfers.php
│
├── services/
│   ├── HardwareService.php
│   ├── InventoryService.php
│   ├── LocationService.php
│   └── TransactionService.php
│
├── .gitignore
├── index.php
├── LICENSE
└── README.md
```

## Project Status

**Development in Progress**

Meridian SIWMS is being developed as a university capstone project. All operational data used within the prototype is simulated.

## Contributors

Developed by a multidisciplinary team of:

- Industrial Engineers
- Civil Engineer
- Database Engineer
- Software Engineer

## Licence

This project is developed for academic and demonstration purposes under Meridian Industrial Supplies Ltd.
