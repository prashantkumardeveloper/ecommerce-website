<div align="center">

# ShopSphere – Multi-Role E-Commerce Website

**A full-stack, role-based e-commerce marketplace engineered with HTML5, CSS3, JavaScript, PHP (PDO), and MySQL.**

[![Live Demo](https://img.shields.io/badge/Vercel-Live_Demo-000000?style=for-the-badge&logo=vercel&logoColor=white)](https://shopsphere-one-phi.vercel.app)
[![GitHub](https://img.shields.io/badge/GitHub-Repository-181717?style=for-the-badge&logo=github&logoColor=white)](https://github.com/prashantkumardeveloper/ecommerce-website)
[![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=for-the-badge&logo=html5&logoColor=white)](https://developer.mozilla.org/en-US/docs/Web/HTML)
[![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=for-the-badge&logo=css3&logoColor=white)](https://developer.mozilla.org/en-US/docs/Web/CSS)
[![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)
[![PHP](https://img.shields.io/badge/PHP_8+-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![phpMyAdmin](https://img.shields.io/badge/phpMyAdmin-6C78AF?style=for-the-badge&logo=phpmyadmin&logoColor=white)](https://www.phpmyadmin.net/)
[![XAMPP](https://img.shields.io/badge/XAMPP-FB7A24?style=for-the-badge&logo=xampp&logoColor=white)](https://www.apachefriends.org/)

[Live Demo](https://shopsphere-one-phi.vercel.app) &bull;
[Repository](https://github.com/prashantkumardeveloper/ecommerce-website) &bull;
[Overview](#project-overview) &bull;
[Four Modules](#four-role-modules) &bull;
[Architecture](#project-architecture) &bull;
[Database](#database-overview) &bull;
[Setup](#installation--setup-instructions) &bull;
[Screenshots](#screenshots) &bull;
[Developer & Support](#developer--support)

</div>

---

## Live Demo

Experience ShopSphere live:

**[Open ShopSphere Website](https://shopsphere-one-phi.vercel.app)** (`https://shopsphere-one-phi.vercel.app`)

---

## Project Overview

**ShopSphere** is a modular, production-structured multi-role e-commerce web application built from scratch for local **XAMPP** and **MySQL/MariaDB** environments. It separates marketplace operations into four dedicated, session-guarded portals—**Admin**, **Seller**, **Staff**, and **Customer (User)**—backed by a normalized 10-table relational database pre-seeded with **54 products across 8 categories** and **6 sample orders**.

### Why ShopSphere?
- **End-to-End Marketplace Workflow:** Covers product discovery, AJAX cart management, atomic checkout with inventory locking, seller fulfillment, staff order processing, and platform-wide administration.
- **Security-First PHP Backend:** Uses PDO prepared statements, `password_hash()` / `password_verify()`, session regeneration, CSRF validation on every POST/AJAX action, and `.env`-driven database configuration with zero hardcoded database passwords.
- **Centralized Branding & Contact Config:** Public developer and support details are managed in [`config/site.php`](config/site.php) so the homepage support section and footer stay consistent across deployments.

---

## Key Features

- **54 Pre-Seeded Products & 8 Categories:** Electronics, Fashion & Apparel, Home & Kitchen, Books & Stationery, Beauty & Personal Care, Sports & Fitness, Toys & Gaming, and Groceries & Gourmet—paired with 54 local SVG product visuals under `assets/images/products/`.
- **Live Search, Filtering & Sorting:** Filter by keyword/SKU, category, minimum/maximum price, rating, price order, or newest arrivals with server-side pagination (`12` items per page).
- **AJAX Shopping Cart & Atomic Checkout:**
  - Instant cart additions/updates via [`api/cart.php`](api/cart.php) with live navbar badge updates and toast feedback.
  - Transactional checkout in [`checkout.php`](checkout.php) using `SELECT ... FOR UPDATE` row locking to validate stock, deduct inventory, create `orders` + `order_items`, auto-assign active staff, and clear the cart atomically.
- **Responsive Dark & Light Hybrid UI:** Modern storefront with dark hero and dark **Contact & Support** branding (`#0f172a` / `#1e3a8a`), mobile-friendly navigation, and structured role dashboards.

---

## Four Role Modules

| Module | Entry Route | Core Responsibilities |
| --- | --- | --- |
| **Admin** | [`admin/dashboard.php`](admin/dashboard.php) | Platform KPIs, Customer/Seller/Staff management, Category & Product CRUD, Staff assignment, Order/Payment status control, Inventory & low-stock management |
| **Seller** | [`seller/dashboard.php`](seller/dashboard.php) | Seller signup/login, Store revenue & unit analytics, Own-product CRUD, Stock & reorder threshold updates, Customer order item fulfillment |
| **Staff** | [`staff/dashboard.php`](staff/dashboard.php) | Assigned order queue, Shipping address inspection, Order lifecycle updates (`confirmed` &rarr; `processing` &rarr; `packed` &rarr; `shipped` &rarr; `delivered`), Read-only warehouse inventory view |
| **User (Customer)** | [`index.php`](index.php) / [`user/dashboard.php`](user/dashboard.php) | Registration & login, Catalog browsing & filtering, Product details, AJAX Cart, Multi-method Checkout (`card`, `upi`, `netbanking`, `cod`), Order history, Profile & password management |

<details>
<summary><strong>Detailed Breakdown of All Four Portals</strong></summary>

### 1. Admin Panel (`admin/`)
- **Dashboard (`admin/dashboard.php`):** Gross revenue, total orders, active queue, product count, user/seller/staff counts, and low-stock alerts.
- **Account Governance (`admin/users.php`, `admin/sellers.php`, `admin/staff.php`):** Activate/block customers, approve/suspend sellers, and create or toggle fulfillment staff accounts.
- **Catalog & Operations (`admin/categories.php`, `admin/products.php`, `admin/orders.php`, `admin/inventory.php`):** Full CRUD on categories and products, staff assignment on orders, payment/order status updates, and warehouse stock restocking.

### 2. Seller Panel (`seller/`)
- **Store Analytics (`seller/dashboard.php`):** Track store revenue, total customer orders, units sold, product count, and low-stock items.
- **Product & Stock Control (`seller/products.php`, `seller/inventory.php`):** Manage only products owned by the authenticated seller (`seller_id` scoped).
- **Order Fulfillment (`seller/orders.php`):** Inspect customer order items and update per-item fulfillment status (`pending`, `processing`, `shipped`, `delivered`, `cancelled`).

### 3. Staff Panel (`staff/`)
- **Fulfillment Queue (`staff/dashboard.php`, `staff/orders.php`):** Process orders assigned to the logged-in staff member and synchronize item statuses automatically.
- **Warehouse View (`staff/inventory.php`):** Inspect SKUs, warehouse bin locations, stock quantities, and reorder thresholds.

### 4. Customer / User Panel (`/` & `user/`)
- **Storefront (`index.php`, `products.php`, `product-details.php`):** Hero section, category cards, featured top-rated grid, full search/filter catalog, and detailed product pages.
- **Cart & Checkout (`cart.php`, `checkout.php`, `api/cart.php`):** Real-time quantity validation against live inventory and transactional checkout.
- **Customer Portal (`user/dashboard.php`, `user/orders.php`, `user/profile.php`):** Order stats, itemized order receipts, shipping details, and profile/password updates.

</details>

---

## Project Architecture

```text
ecommerce-website/
├── admin/                      # Admin console (dashboard, users, sellers, staff, categories, products, orders, inventory)
├── api/
│   └── cart.php                # JSON AJAX endpoint for cart add/update/remove actions
├── assets/
│   ├── css/style.css           # Responsive storefront, dark hero/support theme & dashboard styles
│   ├── js/main.js              # Mobile nav, Fetch API cart updates, toast alerts & form validation
│   └── images/products/        # 54 local SVG product visuals
├── config/
│   ├── env.php                 # Zero-dependency .env parser
│   ├── database.php            # PDO MySQL connector using environment variables
│   └── site.php                # Centralized developer branding & support contact config
├── database/
│   ├── ecommerce.sql           # 10-table MySQL schema, FKs, CHECKs, 54 products & 6 sample orders
│   └── queries_test.sql        # SQL integrity, low-stock & revenue reconciliation queries
├── includes/
│   ├── auth.php                # Session hardening, CSRF tokens, role guards & login verification
│   ├── functions.php           # Escaping, dynamic base_url(), cart totals & UI formatting helpers
│   ├── header.php              # Responsive header with search, live cart badge & role link
│   ├── footer.php              # Branded footer powered by config/site.php
│   └── panel_nav.php           # Shared sidebar navigation for Admin, Seller & Staff panels
├── seller/                     # Seller portal (dashboard, products, inventory, orders)
├── staff/                      # Staff portal (dashboard, orders, inventory)
├── tests/
│   ├── sql_integrity_test.py   # SQLite FK/CHECK & transactional checkout verification
│   ├── static_and_js_test.py   # PHP role-guard/CSRF/secret audit & Node JS syntax check
│   └── php_e2e_test.php        # Executable PHP + MySQL CLI end-to-end test suite
├── user/                       # Customer portal (dashboard, orders, profile)
├── .env.example                # Local environment template (no secrets)
├── .gitignore                  # Excludes .env, logs, IDE files & vendor/node_modules
├── index.php                   # Homepage (Hero, Categories, Featured Products, Contact & Support)
├── products.php                # Searchable & filterable 54+ product catalog
├── product-details.php         # Product details, stock badge & related items
├── cart.php                    # Shopping cart management
├── checkout.php                # Transactional checkout
├── login.php                   # Role-tabbed login (Customer, Seller, Staff, Admin)
├── register.php                # Customer & Seller registration
├── setup.php                   # One-time local demo account password initializer
├── logout.php                  # Secure session termination
└── README.md                   # Project documentation
```

---

## Database Overview

The database schema in [`database/ecommerce.sql`](database/ecommerce.sql) targets **MySQL 8.0+ / MariaDB 10.4+** (`ecommerce_db`, `utf8mb4_unicode_ci`) with **10 relational tables**, foreign keys, unique indexes, and `CHECK` constraints:

| Table | Purpose | Key Relationships |
| --- | --- | --- |
| `admins` | Platform administrator accounts | Referenced by Admin auth |
| `sellers` | Seller profiles & store metadata | `1:N` &rarr; `products`, `order_items` |
| `staff` | Fulfillment staff & departments | `1:N` &rarr; `orders.assigned_staff_id` |
| `users` | Customer accounts & shipping info | `1:N` &rarr; `cart`, `orders` |
| `categories` | 8 marketplace product categories | `1:N` &rarr; `products` |
| `products` | 54 pre-seeded products with SKUs & pricing | `N:1` &rarr; `sellers`, `categories` |
| `inventory` | Stock, reserved qty, reorder level & bin location | `1:1` &rarr; `products` |
| `cart` | Persistent per-user shopping cart items | `N:1` &rarr; `users`, `products` |
| `orders` | Order totals, shipping & lifecycle state | `N:1` &rarr; `users`, `staff` |
| `order_items` | Line-item snapshots & per-seller item status | `N:1` &rarr; `orders`, `products`, `sellers` |

Run [`database/queries_test.sql`](database/queries_test.sql) in **phpMyAdmin** to audit catalog counts, detect low-stock items, reconcile `orders.subtotal` against `order_items.line_total`, and inspect seller/staff workloads.

---

## Installation & Setup Instructions

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) (Apache, PHP 8.0+, MySQL/MariaDB, phpMyAdmin)
- Git

### 1. Clone into `htdocs`
```bash
cd C:\xampp\htdocs
git clone https://github.com/prashantkumardeveloper/ecommerce-website.git
cd ecommerce-website
```

### 2. Configure Environment Variables
Copy `.env.example` to `.env` (`.env` is gitignored and never committed):
```bash
copy .env.example .env
```
Default XAMPP settings in `.env`:
```env
APP_NAME=ShopSphere
APP_ENV=local

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=ecommerce_db
DB_USER=root
DB_PASS=
```

### 3. Import the MySQL Database
1. Start **Apache** and **MySQL** in the **XAMPP Control Panel**.
2. Open **phpMyAdmin** at `http://localhost/phpmyadmin`.
3. Open the **Import** tab, select [`database/ecommerce.sql`](database/ecommerce.sql), and click **Import**.

### 4. Initialize Local Demo Passwords & Run
1. Visit `http://localhost/ecommerce-website/setup.php` once in your browser to hash and activate the seeded demo accounts (`admin@shopsphere.local`, `seller.apex@shopsphere.local`, `staff.fulfillment@shopsphere.local`, `user.ananya@shopsphere.local`) using `password_hash()`.
2. Open the storefront at `http://localhost/ecommerce-website/`.

### 5. Verification Tests
```bash
# SQL schema, 54-product seed, FK/CHECK & transaction simulation
python tests/sql_integrity_test.py

# PHP role-guard/CSRF/secret audit & JS syntax check
python tests/static_and_js_test.py

# Live PHP + MySQL E2E test (run inside XAMPP PHP CLI after DB import)
php tests/php_e2e_test.php
```

---

## Screenshots

> **Status:** No browser screenshots are currently committed in this repository (`docs/screenshots/` has not been populated yet). Once you run ShopSphere locally in XAMPP, capture screenshots of the rendered pages and save them under `docs/screenshots/` using the filenames below.

| View | Expected Relative Path | Description |
| --- | --- | --- |
| **Homepage & Hero** | `docs/screenshots/homepage.png` | Dark hero banner, 4 role portal cards, categories, featured products & Contact & Support section |
| **Product Catalog** | `docs/screenshots/catalog.png` | 54+ product grid with search, category filter, price range, sorting & pagination |
| **Cart & Checkout** | `docs/screenshots/cart-checkout.png` | Live cart table, subtotal/tax/shipping breakdown & transactional checkout form |
| **Admin Dashboard** | `docs/screenshots/admin-dashboard.png` | Platform KPIs, user/seller/staff governance, product CRUD & order management |
| **Seller Portal** | `docs/screenshots/seller-panel.png` | Store analytics, own-product management, stock updates & customer order fulfillment |
| **Staff Fulfillment** | `docs/screenshots/staff-panel.png` | Assigned order queue, status updates & read-only warehouse inventory |

After adding your `.png` files under `docs/screenshots/`, you can embed them directly with standard relative Markdown image tags:
```markdown
![ShopSphere Homepage](docs/screenshots/homepage.png)
```

---

## Developer & Support

<div align="left">

**Designed & Developed by Prashant Kumar**

- **Support Email:** [developer.prashant.kumar@gmail.com](mailto:developer.prashant.kumar@gmail.com)
- **Support Mobile:** [+91 8102985206](tel:+918102985206)
- **WhatsApp:** [https://wa.me/918102985206](https://wa.me/918102985206)
- **GitHub Profile:** [https://github.com/prashantkumardeveloper](https://github.com/prashantkumardeveloper)
- **Project Repository:** [https://github.com/prashantkumardeveloper/ecommerce-website](https://github.com/prashantkumardeveloper/ecommerce-website)

</div>
