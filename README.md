# Vision Plus — Optical Shop Management & Billing System

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?style=flat-square&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.0%20%2F%20MariaDB%2010.4%2B-4479A1?style=flat-square&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=flat-square&logo=bootstrap&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-4.4-FF6384?style=flat-square&logo=chartdotjs&logoColor=white)

A complete, production-ready **Optical Shop Management, Billing, Prescription & Transaction Software** built with **PHP 8+ (PDO)**, **MySQL/MariaDB**, **Bootstrap 5**, **JavaScript (ES6)**, and **Chart.js** for **VISION Plus Optics**.

Designed with a modern multi-theme UI (**Light Indigo**, **Midnight Dark**, **Ocean Blue**, **Emerald Mint**), clean extensionless URLs (`/dashboard`, `/login`, `/modules/orders/index`), modal-based View/Edit/Delete actions, and full relational financial ledgers.

---

## Overview

**Vision Plus** replaces legacy optical billing interfaces with a fast, responsive, role-based web application that preserves real-world optical retail workflows:

- **Multi-stage advance payments** (First Advance, Secondary Advance, Additional Advance, Balance Payment) with Cash / Card / GPay / UPI / Bank Transfer breakdowns.
- **Optical prescription tracking** (RE/LE SPH, CYL, AXIS, ADD, PD, Lens & Frame details) linked to each order.
- **Pending delivery & daily transaction reporting** with exact ledger calculations (`Total Paid = Sum of completed payments`, `Balance = Order Total - Total Paid - Adjustments`).
- **One-click WhatsApp customer communication** (`https://wa.me/...`) with configurable country code and prefilled message templates.

---

## Core Modules & Functionality

### 1. Executive Dashboard (`/dashboard`)
- **10 Live KPI Cards**: Total Customers, Today's Orders, Today's Sales, Pending Orders, Pending Deliveries, Outstanding Balance, Today's Advance, Today's Balance Collection, Monthly Revenue, Total Branches.
- **7 Interactive Chart.js Visualizations**: Daily Sales (Area Line), Monthly Revenue (Bar), Order Status (Horizontal Bar), Payment Method Breakdown (Doughnut), Order Type Distribution (Polar Area), Branch Performance (Bar), Top Salespersons (Horizontal Bar).
- **Operational Widgets**: Recent Orders, Pending Deliveries & Balances, Today's Payments, Recent Customers, and Important Alerts (Overdue Deliveries, Low Stock, Monthly Birthdays).

### 2. Orders & Prescriptions (`/modules/orders/index`)
- Multi-item order creation with automatic order numbering (`VP-ORD-YYMM-XXXX`).
- Optional optical prescription fields (RE/LE `SPH`, `CYL`, `AXIS`, `ADD`, `PD`, lens & frame details).
- Automatic stock deduction on order creation and stock restoration on cancellation.
- Modal-based View & Edit actions and printable Order Receipts.

### 3. Unified Transactions (`/modules/transactions/index`)
- Filter tabs for **All**, **Advance**, **Pending**, **Partial**, **Completed**, and **Reversed** transactions.
- Transactional payment recording with idempotency protection (prevents duplicate submissions).
- Authorized payment reversal workflow creating audit reversal entries (never deleting financial history).
- Modal **Pay**, **View**, and **Reverse** actions.

### 4. Delivery Management (`/modules/deliveries/index`)
- Filter by **Pending**, **Ready**, **Overdue**, and **Delivered**.
- Displays outstanding balance before confirming full or partial delivery.
- Optional balance payment collection during delivery + WhatsApp "Order Ready" shortcut + printable Delivery Receipt.

### 5. Customers & Ledger (`/modules/customers/index`)
- Full Customer Master with search, archive, communication/follow-up notes, order history, payment ledger, outstanding balance, printable Customer Statement, and WhatsApp shortcut.

### 6. Reports Center (`/modules/reports/index`)
- **Pending Delivery Report**: Full Cash/Card/GPay breakdown for First Advance, Secondary Advance, and Balance payments.
- **Daily Order Report**: Daily orders with value, advances, balance, salesperson, and delivery status.
- **Second Advance Report**: Secondary & additional advance collections by Cash/Card/GPay.
- **Delivery Report**: Delivered orders with balance paid on delivery and remaining balance.
- **Overall Financial Summary**: Total orders, order value, Cash/Card/GPay totals, advances received, balance collected, and balance yet to realise.
- **Additional Reports**: Customer Outstanding, Branch Sales, Salesperson Performance, Monthly Sales, Product Sales, Expense Summary, and Stock Report — all with CSV export and print support.

### 7. Branch Tracker, Inventory, Expenses & Marketing
- **Branch Tracker** (`/modules/branches/tracker`): Daily, Monthly, and Financial Year target tracking with progress bars and branch ranking.
- **Inventory** (`/modules/inventory/index`): Quick purchase entries, manual stock adjustments, low-stock alerts, and stock movement history.
- **Expenses** (`/modules/expenses/index`): Expense recording with category filtering and secure receipt upload (JPG/PNG/PDF).
- **Marketing** (`/modules/marketing/index`): Payment reminder list, follow-up reminders, monthly customer birthdays, WhatsApp templates, and campaign logs.
- **Import / Export** (`/modules/import_export/index`): One-click CSV export for Customers, Orders, Transactions, Products, Expenses, plus CSV import for Customers & Products with sample templates.

### 8. Master Module, Settings & Security
- **Masters**: Customer, Product, Brand, Supplier, Branch, Salesperson, Order Type (`SPECS`, `SUNGLASS`, `CONTACT LENS`, `FRAME ONLY`, `LENS ONLY`), Payment Method, Expense Category, WhatsApp Templates.
- **Security**: `password_hash()` / `password_verify()`, CSRF tokens, PDO prepared statements, session timeout, login attempt lockout, role-based access control (6 roles), and full audit/activity logs.

---

## Screenshots

### Split-Screen Login
![Login Page](docs/screenshots/login.jpg)

### Dashboard & KPIs
![Dashboard Overview](docs/screenshots/dashboard.jpg)

### Analytics & Charts
![Dashboard Charts](docs/screenshots/dashboard-charts.jpg)

> Add screenshots for the remaining modules in `docs/screenshots/` (`orders.png`, `transactions.png`, `deliveries.png`, `customers.png`, `reports.png`, `master.png`) to display them below:
> - `docs/screenshots/orders.png` — Orders & Prescription Management
> - `docs/screenshots/transactions.png` — Unified Transactions (All / Advance / Pending / Partial / Completed)
> - `docs/screenshots/deliveries.png` — Delivery Management
> - `docs/screenshots/customers.png` — Customers & Ledger
> - `docs/screenshots/reports.png` — Pending Delivery & Financial Reports
> - `docs/screenshots/master.png` — Master Module & Settings

---

## Tech Stack

- **Backend**: PHP 8.1+ (PDO, Sessions, Fileinfo)
- **Database**: MySQL 8.0+ / MariaDB 10.4+ (`InnoDB`, `utf8mb4`)
- **Frontend**: HTML5, CSS3 (Custom Properties for 4 Themes), Bootstrap 5.3, Bootstrap Icons, JavaScript (ES6), Chart.js 4.4
- **Server**: Apache (`mod_rewrite` for clean extensionless URLs) — XAMPP / LAMP / Shared Hosting

---

## How to Install & Run

### 1. Clone or Copy the Project
```bash
git clone https://github.com/najeebahmad07/optical-shop-management-system-php-mysql.git
```
Place the folder in your web root (for XAMPP on Windows: `c:\xampp\htdocs\visionoptics`).

### 2. Start Apache & MySQL
Open **XAMPP Control Panel** and start **Apache** and **MySQL**.
*(Ensure `mod_rewrite` is enabled in Apache for extensionless URLs like `/dashboard` and `/login`.)*

### 3. Import the Database
Import the schema (`database/install.sql`) into MySQL:
```bash
mysql -u root < database/install.sql
```
*(Optional)* Load Tamil Nadu / Chennai sample data for testing:
```bash
mysql -u root < database/seed_dev.sql
```

### 4. Configure Application Settings
Copy `config/config.example.php` to `config/config.php` (if not already present) and verify your database credentials and `app_url`:
```php
'app_url' => 'http://localhost/visionoptics',
'db' => [
    'host' => '127.0.0.1',
    'port' => '3306',
    'name' => 'visiondesk_db',
    'user' => 'root',
    'pass' => '',
],
```

### 5. Run the Application
Open your browser and visit:
```
http://localhost/visionoptics/login
```

- **Default Username**: `admin`
- **Default Password**: `Admin@123`
*(Change your password immediately after first login via **My Profile & Password**.)*

---

## Suggested GitHub Repository Names (SEO-Friendly)

Choose one of these names so developers and optical shop owners searching GitHub find your repository easily:

1. `optical-shop-management-system-php-mysql` *(Best for search ranking)*
2. `vision-plus-optical-billing-erp`
3. `optical-store-pos-prescription-php`
4. `eyewear-shop-management-system`

## Recommended GitHub Topics

Copy and paste these into your GitHub repository **About -> Topics** section:

```
php8, mysql, bootstrap5, optical-shop-management, optical-billing-software, eyewear-pos, prescription-management, retail-erp, chartjs, invoice-generator, inventory-management, whatsapp-integration, xampp, pdo-mysql
```
