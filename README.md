# ShopSphere — Multi-Role E-Commerce Website

A full-stack, multi-role **E-Commerce Website** built from scratch using **HTML5, CSS3, JavaScript, PHP (PDO), and MySQL**, designed to run locally on **XAMPP** with **phpMyAdmin**.

---

## Overview

ShopSphere implements a complete four-role marketplace architecture with separate, role-guarded portals for **Customers**, **Sellers**, **Fulfillment Staff**, and **Platform Administrators**, backed by a normalized 10-table MySQL database containing **54 sample products** across **8 categories**.

---

## Key Features

- **54 Pre-Seeded Products across 8 Categories:** Electronics, Fashion & Apparel, Home & Kitchen, Books & Stationery, Beauty & Personal Care, Sports & Fitness, Toys & Gaming, and Groceries & Gourmet — complete with local SVG product artwork.
- **Role-Based Authentication & Security:**
  - Dedicated login tabs per role (`user`, `seller`, `staff`, `admin`)
  - `password_hash()` / `password_verify()` authentication
  - Session regeneration, CSRF token verification on all state-changing forms and AJAX endpoints, and PDO prepared statements throughout
  - Environment-based database credentials via `.env` (never hardcoded in committed files)
- **Transactional Checkout & Inventory Integrity:**
  - `PDO` database transactions with `SELECT ... FOR UPDATE` row locking
  - Automatic stock validation, deduction, order item creation, staff auto-assignment, and cart clearing

---

## Four User Roles & Modules

### 1. Admin Panel (`/admin/`)
- Platform-wide statistics (gross revenue, orders, active queue, products, customers, sellers, staff, low-stock alerts)
- Manage customers (activate/block)
- Manage sellers (approve, set pending, or suspend stores)
- Manage staff (create staff accounts, activate/deactivate)
- Full Category CRUD and Product CRUD across all sellers
- Order management (assign staff, update order and payment statuses)
- Inventory management with low-stock filtering and restock updates

### 2. Seller Panel (`/seller/`)
- Seller registration and login
- Seller dashboard with store revenue, units sold, order count, and low-stock alerts
- Add, edit, and delete seller's own products
- Update stock quantities and reorder levels
- View customer orders containing the seller's products and update item fulfillment statuses

### 3. Staff Panel (`/staff/`)
- Staff dashboard showing assigned orders and open fulfillment queue
- View assigned orders and shipping details
- Update order processing lifecycle (`confirmed` -> `processing` -> `packed` -> `shipped` -> `delivered`)
- Read-only warehouse inventory and bin location view

### 4. Customer / User Panel (`/`, `/user/`)
- Browse featured products on the homepage and search/filter all 54+ products by keyword, category, price range, and sort order
- Product detail pages with SKU, seller info, ratings, stock badges, and related items
- AJAX-enabled shopping cart (`api/cart.php` and `cart.php`) with live navbar badge updates
- Multi-method checkout (`card`, `upi`, `netbanking`, `cod`)
- Customer dashboard, itemized order history, and profile/password management

---

## Technologies Used

- **Frontend:** HTML5, CSS3 (Responsive Flexbox/Grid), Vanilla JavaScript (Fetch API)
- **Backend:** PHP 8+ (PDO MySQL, Sessions, CSRF Protection)
- **Database:** MySQL / MariaDB (`ecommerce_db`)
- **Database Tooling:** phpMyAdmin (via XAMPP)
- **Version Control:** Git & GitHub

---

## Project Structure

```text
ecommerce-website/
├── admin/                  # Admin panel (dashboard, users, sellers, staff, categories, products, orders, inventory)
├── api/                    # AJAX JSON endpoints (cart.php)
├── assets/
│   ├── css/style.css       # Responsive design system
│   ├── js/main.js          # Cart AJAX, form validation, mobile menu, toasts
│   └── images/products/    # 54 local SVG product visuals
├── config/
│   ├── env.php             # Lightweight .env loader
│   ├── database.php        # PDO connection using environment variables
│   └── site.php            # Centralized developer branding & support contact config
├── database/
│   ├── ecommerce.sql       # Complete 10-table schema + 54 products + sample orders
│   └── queries_test.sql    # SQL verification & reconciliation queries
├── includes/               # Auth guards, CSRF, shared helpers, header, footer, panel nav
├── seller/                 # Seller portal (dashboard, products, inventory, orders)
├── staff/                  # Staff portal (dashboard, orders, inventory)
├── tests/                  # Automated SQL integrity, static/JS checks, and PHP E2E suite
├── user/                   # Customer portal (dashboard, orders, profile)
├── .env.example            # Environment variable template
├── .gitignore
├── index.php               # Storefront homepage
├── products.php            # Filterable product catalog
├── product-details.php     # Product details & add to cart
├── cart.php                # Shopping cart
├── checkout.php            # Transactional checkout
├── login.php               # Multi-role login
├── register.php            # Customer & Seller registration
├── setup.php               # One-time local demo password initializer
└── logout.php              # Session termination
```

---

## Installation Instructions (XAMPP & MySQL)

1. **Install XAMPP:** Download and install XAMPP (with Apache, PHP 8+, and MySQL/MariaDB).
2. **Place Project in `htdocs`:**
   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/prashantkumardeveloper/ecommerce-website.git
   ```
3. **Configure Environment Variables:**
   - Copy `.env.example` to `.env` inside `ecommerce-website/`:
     ```bash
     copy .env.example .env
     ```
   - Update `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` in `.env` to match your local MySQL settings (on default XAMPP, `DB_USER=root` and `DB_PASS=` is empty).
4. **Start Services:** Open the **XAMPP Control Panel** and start **Apache** and **MySQL**.

---

## Database Setup Instructions (phpMyAdmin / MySQL)

1. Open **phpMyAdmin** at `http://localhost/phpmyadmin`.
2. Click the **Import** tab.
3. Choose [`database/ecommerce.sql`](database/ecommerce.sql) and click **Import** (or **Go**).
   - This creates the `ecommerce_db` database with all 10 tables (`admins`, `sellers`, `staff`, `users`, `categories`, `products`, `inventory`, `cart`, `orders`, `order_items`), foreign keys, check constraints, 54 sample products, and 6 sample orders.
4. **Initialize Demo Account Passwords:**
   - Open `http://localhost/ecommerce-website/setup.php` in your browser.
   - Enter a local password (minimum 8 characters) to hash and activate the seeded demo accounts (`admin@shopsphere.local`, `seller.apex@shopsphere.local`, `staff.fulfillment@shopsphere.local`, `user.ananya@shopsphere.local`).
   - Once initialized, `setup.php` automatically locks against re-initialization. You can also register new Customer or Seller accounts anytime at `register.php`.

---

## Verification & Testing

- **SQL Schema & Integrity Test (Python + SQLite FK engine):**
  ```bash
  python tests/sql_integrity_test.py
  ```
- **Static Security & JS Syntax Check:**
  ```bash
  python tests/static_and_js_test.py
  ```
- **PHP + MySQL End-to-End CLI Suite (inside XAMPP environment):**
  ```bash
  php tests/php_e2e_test.php
  ```
- **SQL Verification Queries:** Run [`database/queries_test.sql`](database/queries_test.sql) in phpMyAdmin to inspect product counts, inventory reconciliation, order totals, and role workloads.

---

## Screenshots

Add screenshots from your local XAMPP browser session into `docs/screenshots/` using the filenames below to display them here:

| View | Preview Path |
| --- | --- |
| Homepage & Hero | `docs/screenshots/homepage.png` |
| Product Catalog (54+ Products) | `docs/screenshots/catalog.png` |
| Shopping Cart & Checkout | `docs/screenshots/cart-checkout.png` |
| Admin Dashboard | `docs/screenshots/admin-dashboard.png` |
| Seller Portal | `docs/screenshots/seller-panel.png` |
| Staff Fulfillment Queue | `docs/screenshots/staff-panel.png` |

---

## Developer & Support

- **Developer:** [Prashant Kumar](https://github.com/prashantkumardeveloper)
- **Support Email:** [developer.prashant.kumar@gmail.com](mailto:developer.prashant.kumar@gmail.com)
- **Support Mobile:** [+91 8102985206](tel:+918102985206)
- **WhatsApp:** [https://wa.me/918102985206](https://wa.me/918102985206)

All public developer and support contact settings are centralized in [`config/site.php`](config/site.php).
