-- ============================================================================
-- ShopSphere Multi-Role E-Commerce Database Schema & Seed Data
-- Compatible with MySQL 8.0+ / MariaDB 10.4+ (XAMPP / phpMyAdmin)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `ecommerce_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ecommerce_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `cart`;
DROP TABLE IF EXISTS `inventory`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `staff`;
DROP TABLE IF EXISTS `sellers`;
DROP TABLE IF EXISTS `admins`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Admins Table
CREATE TABLE `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role_title` VARCHAR(80) NOT NULL DEFAULT 'Super Admin',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Sellers Table
CREATE TABLE `sellers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `store_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `tax_id` VARCHAR(60) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('pending', 'active', 'suspended') NOT NULL DEFAULT 'pending',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_sellers_email` (`email`),
  UNIQUE KEY `uq_sellers_store` (`store_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Staff Table
CREATE TABLE `staff` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `department` VARCHAR(100) NOT NULL DEFAULT 'Order Fulfillment',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_staff_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Users (Customers) Table
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `city` VARCHAR(100) DEFAULT NULL,
  `state` VARCHAR(100) DEFAULT NULL,
  `postal_code` VARCHAR(20) DEFAULT NULL,
  `status` ENUM('active', 'blocked') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Categories Table
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(140) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `icon` VARCHAR(60) DEFAULT 'tag',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Products Table
CREATE TABLE `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `seller_id` INT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `sku` VARCHAR(50) NOT NULL,
  `name` VARCHAR(200) NOT NULL,
  `slug` VARCHAR(220) NOT NULL,
  `description` TEXT NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `discount_price` DECIMAL(10,2) DEFAULT NULL,
  `rating` DECIMAL(3,2) NOT NULL DEFAULT 4.50,
  `review_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `image_url` VARCHAR(255) NOT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_sku` (`sku`),
  UNIQUE KEY `uq_products_slug` (`slug`),
  KEY `idx_products_seller` (`seller_id`),
  KEY `idx_products_category` (`category_id`),
  KEY `idx_products_status` (`status`),
  CONSTRAINT `fk_products_seller` FOREIGN KEY (`seller_id`) REFERENCES `sellers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_products_price` CHECK (`price` >= 0),
  CONSTRAINT `chk_products_discount` CHECK (`discount_price` IS NULL OR (`discount_price` >= 0 AND `discount_price` <= `price`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Inventory Table
CREATE TABLE `inventory` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `stock_quantity` INT NOT NULL DEFAULT 0,
  `reserved_quantity` INT NOT NULL DEFAULT 0,
  `reorder_level` INT NOT NULL DEFAULT 10,
  `warehouse_location` VARCHAR(80) NOT NULL DEFAULT 'WH-MAIN',
  `last_restocked_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_inventory_product` (`product_id`),
  CONSTRAINT `fk_inventory_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_inventory_stock` CHECK (`stock_quantity` >= 0),
  CONSTRAINT `chk_inventory_reserved` CHECK (`reserved_quantity` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Cart Table
CREATE TABLE `cart` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_cart_user_product` (`user_id`, `product_id`),
  KEY `idx_cart_product` (`product_id`),
  CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_cart_qty` CHECK (`quantity` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Orders Table
CREATE TABLE `orders` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_number` VARCHAR(40) NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `assigned_staff_id` INT UNSIGNED DEFAULT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `tax_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `shipping_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `payment_method` ENUM('card', 'upi', 'cod', 'netbanking') NOT NULL DEFAULT 'card',
  `payment_status` ENUM('pending', 'paid', 'refunded') NOT NULL DEFAULT 'pending',
  `order_status` ENUM('pending', 'confirmed', 'processing', 'packed', 'shipped', 'delivered', 'cancelled') NOT NULL DEFAULT 'pending',
  `shipping_name` VARCHAR(120) NOT NULL,
  `shipping_phone` VARCHAR(30) NOT NULL,
  `shipping_address` VARCHAR(255) NOT NULL,
  `shipping_city` VARCHAR(100) NOT NULL,
  `shipping_state` VARCHAR(100) NOT NULL,
  `shipping_postal` VARCHAR(20) NOT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_number` (`order_number`),
  KEY `idx_orders_user` (`user_id`),
  KEY `idx_orders_staff` (`assigned_staff_id`),
  KEY `idx_orders_status` (`order_status`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_orders_staff` FOREIGN KEY (`assigned_staff_id`) REFERENCES `staff` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_orders_total` CHECK (`total_amount` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Order Items Table
CREATE TABLE `order_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `seller_id` INT UNSIGNED NOT NULL,
  `product_name` VARCHAR(200) NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `quantity` INT UNSIGNED NOT NULL,
  `line_total` DECIMAL(10,2) NOT NULL,
  `item_status` ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') NOT NULL DEFAULT 'pending',
  PRIMARY KEY (`id`),
  KEY `idx_order_items_order` (`order_id`),
  KEY `idx_order_items_product` (`product_id`),
  KEY `idx_order_items_seller` (`seller_id`),
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_order_items_seller` FOREIGN KEY (`seller_id`) REFERENCES `sellers` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_order_items_qty` CHECK (`quantity` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Seed Accounts (Initialize passwords locally via setup.php after DB import)
-- ============================================================================
INSERT INTO `admins` (`id`, `full_name`, `email`, `password_hash`, `role_title`, `status`) VALUES
(1, 'Prashant Kumar', 'admin@shopsphere.local', '__SETUP_REQUIRED__', 'Platform Administrator', 'active');

INSERT INTO `sellers` (`id`, `full_name`, `store_name`, `email`, `phone`, `password_hash`, `tax_id`, `address`, `status`) VALUES
(1, 'Aarav Mehta', 'Apex Electronics Hub', 'seller.apex@shopsphere.local', '+91-9810011001', '__SETUP_REQUIRED__', 'TAX-APEX-001', 'Tech Park Sector 18, Gurugram', 'active'),
(2, 'Neha Kapoor', 'Urban Thread Studio', 'seller.urban@shopsphere.local', '+91-9810011002', '__SETUP_REQUIRED__', 'TAX-URBN-002', 'Design District, Bengaluru', 'active'),
(3, 'Rohan Verma', 'HomeCraft Essentials', 'seller.home@shopsphere.local', '+91-9810011003', '__SETUP_REQUIRED__', 'TAX-HOME-003', 'Industrial Area Phase 2, Pune', 'active');

INSERT INTO `staff` (`id`, `full_name`, `email`, `phone`, `password_hash`, `department`, `status`) VALUES
(1, 'Karan Singh', 'staff.fulfillment@shopsphere.local', '+91-9820022001', '__SETUP_REQUIRED__', 'Order Fulfillment', 'active'),
(2, 'Priya Nair', 'staff.packaging@shopsphere.local', '+91-9820022002', '__SETUP_REQUIRED__', 'Packaging & Quality Check', 'active'),
(3, 'Vikram Joshi', 'staff.logistics@shopsphere.local', '+91-9820022003', '__SETUP_REQUIRED__', 'Dispatch & Logistics', 'active');

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password_hash`, `address`, `city`, `state`, `postal_code`, `status`) VALUES
(1, 'Ananya Sharma', 'user.ananya@shopsphere.local', '+91-9830033001', '__SETUP_REQUIRED__', '42 Park Avenue, Indiranagar', 'Bengaluru', 'Karnataka', '560038', 'active'),
(2, 'Rahul Gupta', 'user.rahul@shopsphere.local', '+91-9830033002', '__SETUP_REQUIRED__', '18 Lake View Road, Salt Lake', 'Kolkata', 'West Bengal', '700091', 'active'),
(3, 'Sneha Patel', 'user.sneha@shopsphere.local', '+91-9830033003', '__SETUP_REQUIRED__', '75 Riverfront Enclave', 'Ahmedabad', 'Gujarat', '380009', 'active'),
(4, 'Devansh Rao', 'user.devansh@shopsphere.local', '+91-9830033004', '__SETUP_REQUIRED__', '109 Green Park Extension', 'New Delhi', 'Delhi', '110016', 'active');

-- Categories (8)
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `icon`, `status`) VALUES
(1, 'Electronics', 'electronics', 'Smartphones, audio gear, accessories, and everyday tech.', 'laptop', 'active'),
(2, 'Fashion & Apparel', 'fashion-apparel', 'Contemporary clothing, footwear, and everyday style essentials.', 'shirt', 'active'),
(3, 'Home & Kitchen', 'home-kitchen', 'Appliances, cookware, lighting, and modern home decor.', 'home', 'active'),
(4, 'Books & Stationery', 'books-stationery', 'Technical guides, fiction bestsellers, and desk organization.', 'book', 'active'),
(5, 'Beauty & Personal Care', 'beauty-personal-care', 'Skincare, grooming kits, and daily wellness essentials.', 'sparkles', 'active'),
(6, 'Sports & Fitness', 'sports-fitness', 'Training gear, yoga mats, hydration, and outdoor equipment.', 'dumbbell', 'active'),
(7, 'Toys & Gaming', 'toys-gaming', 'Board games, mechanical peripherals, and creative building sets.', 'gamepad', 'active'),
(8, 'Groceries & Gourmet', 'groceries-gourmet', 'Artisanal coffee, organic pantry staples, and healthy snacks.', 'coffee', 'active');

-- Products (54 Sample Products)
INSERT INTO `products` (`id`, `seller_id`, `category_id`, `sku`, `name`, `slug`, `description`, `price`, `discount_price`, `rating`, `review_count`, `image_url`, `status`) VALUES
(1, 1, 1, 'ELC-1001', 'AeroSound ANC Wireless Headphones', 'aerosound-anc-headphones', 'Active noise-cancelling over-ear Bluetooth 5.3 headphones with 40-hour battery life and USB-C fast charging.', 149.99, 119.99, 4.80, 342, 'assets/images/products/aerosound-anc-headphones.svg', 'active'),
(2, 1, 1, 'ELC-1002', 'NovaType 75% Mechanical Keyboard', 'novatype-mechanical-keyboard', 'Hot-swappable tactile mechanical keyboard with aluminum frame, PBT keycaps, and customizable RGB backlight.', 109.00, 89.00, 4.70, 218, 'assets/images/products/novatype-mechanical-keyboard.svg', 'active'),
(3, 1, 1, 'ELC-1003', 'VoltCore 20000mAh PD Power Bank', 'voltcore-pd-power-bank', 'High-capacity 65W USB-C Power Delivery portable charger for laptops, tablets, and smartphones.', 54.99, 44.99, 4.60, 489, 'assets/images/products/voltcore-pd-power-bank.svg', 'active'),
(4, 1, 1, 'ELC-1004', 'PixelView 27-Inch QHD IPS Monitor', 'pixelview-qhd-monitor', 'Frameless 2560x1440 IPS display with 100Hz refresh rate, 99% sRGB coverage, and ergonomic tilt stand.', 279.00, 249.00, 4.80, 127, 'assets/images/products/pixelview-qhd-monitor.svg', 'active'),
(5, 1, 1, 'ELC-1005', 'GlidePro Ergonomic Vertical Mouse', 'glidepro-vertical-mouse', 'Wireless ergonomic mouse with 4000 DPI optical sensor, silent clicks, and multi-device switching.', 39.99, NULL, 4.50, 164, 'assets/images/products/glidepro-vertical-mouse.svg', 'active'),
(6, 1, 1, 'ELC-1006', 'ClearCast 1080p Studio Webcam', 'clearcast-studio-webcam', 'Full HD 60fps webcam with dual noise-reducing microphones, auto light correction, and privacy shutter.', 69.99, 59.99, 4.40, 95, 'assets/images/products/clearcast-studio-webcam.svg', 'active'),
(7, 1, 1, 'ELC-1007', 'LinkDock 8-in-1 USB-C Hub', 'linkdock-usbc-hub', 'Aluminum multiport adapter featuring 4K HDMI, 100W PD pass-through, Gigabit Ethernet, and SD card reader.', 49.99, 39.99, 4.70, 310, 'assets/images/products/linkdock-usbc-hub.svg', 'active'),
(8, 1, 1, 'ELC-1008', 'PulseFit AMOLED Smart Watch', 'pulsefit-amoled-watch', '1.43-inch AMOLED fitness smartwatch with heart rate tracking, GPS, SpO2 monitoring, and 14-day battery.', 129.99, 99.99, 4.60, 275, 'assets/images/products/pulsefit-amoled-watch.svg', 'active'),
(9, 2, 2, 'FSH-2001', 'Classic Organic Cotton Crewneck Tee', 'organic-cotton-crewneck-tee', 'Breathable 220 GSM combed organic cotton t-shirt with reinforced collar and tailored everyday fit.', 24.99, 19.99, 4.60, 412, 'assets/images/products/organic-cotton-crewneck-tee.svg', 'active'),
(10, 2, 2, 'FSH-2002', 'UrbanFlex Slim Tapered Chinos', 'urbanflex-slim-chinos', 'Stretch cotton-twill chino trousers designed for all-day office and weekend comfort.', 54.00, 44.00, 4.50, 189, 'assets/images/products/urbanflex-slim-chinos.svg', 'active'),
(11, 2, 2, 'FSH-2003', 'Summit All-Weather Windbreaker', 'summit-weather-windbreaker', 'Lightweight water-repellent hooded jacket with breathable mesh lining and zippered travel pockets.', 79.99, 64.99, 4.70, 143, 'assets/images/products/summit-weather-windbreaker.svg', 'active'),
(12, 2, 2, 'FSH-2004', 'StrideLite Knit Running Sneakers', 'stridelite-knit-sneakers', 'Ultra-lightweight engineered knit sneakers with responsive EVA midsole cushioning.', 89.99, 74.99, 4.80, 256, 'assets/images/products/stridelite-knit-sneakers.svg', 'active'),
(13, 2, 2, 'FSH-2005', 'Merino Blend Everyday Crew Socks (5-Pack)', 'merino-crew-socks-pack', 'Moisture-wicking cushioned crew socks crafted from fine merino wool blend for year-round comfort.', 29.99, NULL, 4.70, 318, 'assets/images/products/merino-crew-socks-pack.svg', 'active'),
(14, 2, 2, 'FSH-2006', 'Heritage Full-Grain Leather Belt', 'heritage-leather-belt', 'Hand-finished full-grain leather dress and casual belt with solid brushed nickel buckle.', 38.00, 32.00, 4.60, 112, 'assets/images/products/heritage-leather-belt.svg', 'active'),
(15, 2, 2, 'FSH-2007', 'Metro Commuter Water-Resistant Backpack', 'metro-commuter-backpack', '22L minimalist backpack with padded 16-inch laptop sleeve, luggage pass-through, and hidden pocket.', 68.00, 55.00, 4.90, 384, 'assets/images/products/metro-commuter-backpack.svg', 'active'),
(16, 3, 3, 'HMK-3001', 'ChefCraft 10-Inch Cast Iron Skillet', 'chefcraft-cast-iron-skillet', 'Pre-seasoned heavy-duty cast iron frying pan ideal for searing, baking, and stovetop-to-oven cooking.', 42.99, 34.99, 4.90, 520, 'assets/images/products/chefcraft-cast-iron-skillet.svg', 'active'),
(17, 3, 3, 'HMK-3002', 'BrewMaster Gooseneck Electric Kettle', 'brewmaster-gooseneck-kettle', '1200W stainless steel pour-over kettle with precision temperature control and keep-warm timer.', 64.99, 54.99, 4.80, 231, 'assets/images/products/brewmaster-gooseneck-kettle.svg', 'active'),
(18, 3, 3, 'HMK-3003', 'LumaDesk LED Architect Task Lamp', 'lumadesk-architect-lamp', 'Dimmable clamp desk lamp with 5 color temperature modes, high CRI lighting, and aluminum arm.', 46.00, 38.00, 4.70, 174, 'assets/images/products/lumadesk-architect-lamp.svg', 'active'),
(19, 3, 3, 'HMK-3004', 'PureAir True HEPA Room Purifier', 'pureair-hepa-purifier', '3-stage H13 True HEPA air purifier covering up to 400 sq ft with whisper-quiet sleep mode.', 139.00, 115.00, 4.70, 298, 'assets/images/products/pureair-hepa-purifier.svg', 'active'),
(20, 3, 3, 'HMK-3005', 'BambooStack 6-Piece Pantry Jar Set', 'bamboostack-pantry-jars', 'Airtight borosilicate glass food storage canisters with natural bamboo lids and chalkboard labels.', 36.99, NULL, 4.60, 205, 'assets/images/products/bamboostack-pantry-jars.svg', 'active'),
(21, 3, 3, 'HMK-3006', 'CloudWeave Waffle Bath Towel Bundle', 'cloudweave-bath-towels', '4-piece ultra-absorbent 100% Turkish cotton waffle-weave bath and hand towel set.', 52.00, 42.00, 4.50, 146, 'assets/images/products/cloudweave-bath-towels.svg', 'active'),
(22, 3, 3, 'HMK-3007', 'SlicePro 3-Piece Damascus Knife Set', 'slicepro-knife-set', 'High-carbon stainless steel chef, santoku, and paring knives with ergonomic pakkawood handles.', 89.00, 74.00, 4.80, 167, 'assets/images/products/slicepro-knife-set.svg', 'active'),
(23, 3, 3, 'HMK-3008', 'BreezeMax Quiet Oscillating Desk Fan', 'breezemax-desk-fan', 'Brushless DC tabletop circulator fan with 4 speeds, 90-degree oscillation, and USB-C power.', 34.99, 29.99, 4.40, 119, 'assets/images/products/breezemax-desk-fan.svg', 'active'),
(24, 3, 4, 'BKS-4001', 'Clean Architecture & System Design Guide', 'clean-architecture-guide', 'Comprehensive hardcover reference on scalable backend systems, database indexing, and modular patterns.', 39.99, 32.99, 4.90, 412, 'assets/images/products/clean-architecture-guide.svg', 'active'),
(25, 3, 4, 'BKS-4002', 'Mastering Modern SQL & Query Tuning', 'mastering-modern-sql', 'Practical hands-on handbook covering relational modeling, transactions, joins, and query optimization.', 34.99, 28.99, 4.80, 287, 'assets/images/products/mastering-modern-sql.svg', 'active'),
(26, 3, 4, 'BKS-4003', 'DotGrid Hardcover Dotted Journal A5', 'dotgrid-dotted-journal', '192-page 120gsm fountain-pen friendly ivory paper notebook with lay-flat binding and pen loop.', 16.99, NULL, 4.70, 355, 'assets/images/products/dotgrid-dotted-journal.svg', 'active'),
(27, 3, 4, 'BKS-4004', 'FineLine Brass Fountain Pen (Medium)', 'fineline-brass-pen', 'Weighted solid brass fountain pen with smooth German iridium nib and refillable ink converter.', 44.00, 36.00, 4.60, 98, 'assets/images/products/fineline-brass-pen.svg', 'active'),
(28, 3, 4, 'BKS-4005', 'DeskZen Walnut Monitor Riser Stand', 'deskzen-walnut-riser', 'Handcrafted solid walnut desk shelf with under-tray storage for keyboards, notebooks, and hubs.', 59.00, 49.00, 4.80, 164, 'assets/images/products/deskzen-walnut-riser.svg', 'active'),
(29, 3, 4, 'BKS-4006', 'Full-Stack Web Engineering Workbook', 'fullstack-engineering-workbook', 'Step-by-step project workbook covering HTML5, CSS Grid, PHP, REST APIs, and MySQL normalization.', 29.99, 24.99, 4.70, 190, 'assets/images/products/fullstack-engineering-workbook.svg', 'active'),
(30, 2, 5, 'BTY-5001', 'HydraGlow Vitamin C Facial Serum', 'hydraglow-vitamin-c-serum', '20% stabilized Vitamin C brightening serum with hyaluronic acid and ferulic acid (30ml).', 28.99, 22.99, 4.70, 468, 'assets/images/products/hydraglow-vitamin-c-serum.svg', 'active'),
(31, 2, 5, 'BTY-5002', 'BarrierCalm Ceramide Daily Moisturizer', 'barriercalm-ceramide-moisturizer', 'Fragrance-free restorative facial cream formulated with 5 essential ceramides and squalane.', 24.99, NULL, 4.80, 312, 'assets/images/products/barriercalm-ceramide-moisturizer.svg', 'active'),
(32, 2, 5, 'BTY-5003', 'SonicClean Waterproof Facial Brush', 'sonicclean-facial-brush', 'Silicone sonic cleansing device with 5 vibration intensities and inductive wireless charging dock.', 45.00, 37.00, 4.50, 134, 'assets/images/products/sonicclean-facial-brush.svg', 'active'),
(33, 2, 5, 'BTY-5004', 'TrimMaster Precision Beard & Hair Kit', 'trimmaster-grooming-kit', 'Cordless titanium-blade trimmer with 6 guide combs, LED battery indicator, and travel pouch.', 54.99, 44.99, 4.60, 226, 'assets/images/products/trimmaster-grooming-kit.svg', 'active'),
(34, 2, 5, 'BTY-5005', 'SunShield SPF 50 Invisible Fluid', 'sunshield-spf50-fluid', 'Lightweight broad-spectrum matte sunscreen with zero white cast for daily UV protection.', 19.99, 16.99, 4.80, 395, 'assets/images/products/sunshield-spf50-fluid.svg', 'active'),
(35, 2, 5, 'BTY-5006', 'Botanical Tea Tree Scalp Therapy Shampoo', 'botanical-scalp-shampoo', 'Sulfate-free clarifying shampoo infused with tea tree oil, rosemary extract, and biotin.', 21.50, NULL, 4.50, 178, 'assets/images/products/botanical-scalp-shampoo.svg', 'active'),
(36, 2, 6, 'SPT-6001', 'ZenGrip 6mm TPE Alignment Yoga Mat', 'zengrip-yoga-mat', 'Double-sided non-slip eco-friendly TPE yoga mat with laser-etched alignment lines and carry strap.', 34.99, 28.99, 4.80, 289, 'assets/images/products/zengrip-yoga-mat.svg', 'active'),
(37, 2, 6, 'SPT-6002', 'IronCore Adjustable Dumbbell Pair (24kg)', 'ironcore-adjustable-dumbbells', 'Space-saving dial-adjust dumbbell set ranging from 2.5kg to 24kg per hand with storage trays.', 199.00, 174.00, 4.90, 154, 'assets/images/products/ironcore-adjustable-dumbbells.svg', 'active'),
(38, 2, 6, 'SPT-6003', 'HydroPeak 1L Insulated Steel Flask', 'hydropeak-insulated-flask', 'Double-wall vacuum insulated stainless steel water bottle keeping drinks cold 24h or hot 12h.', 26.99, 21.99, 4.80, 512, 'assets/images/products/hydropeak-insulated-flask.svg', 'active'),
(39, 2, 6, 'SPT-6004', 'FlexBand 5-Level Resistance Loop Set', 'flexband-resistance-set', 'Natural latex fabric-reinforced resistance bands with door anchor, handles, and exercise guide.', 29.99, 24.99, 4.60, 243, 'assets/images/products/flexband-resistance-set.svg', 'active'),
(40, 2, 6, 'SPT-6005', 'AeroJump Weighted Speed Skipping Rope', 'aerojump-speed-rope', 'Dual ball-bearing aluminum handles with tangle-free coated steel cable for HIIT cardio workouts.', 19.99, NULL, 4.50, 162, 'assets/images/products/aerojump-speed-rope.svg', 'active'),
(41, 2, 6, 'SPT-6006', 'DeepRelief Percussion Massage Gun', 'deeprelief-massage-gun', 'Brushless quiet muscle recovery massager with 6 interchangeable heads and 20 speed levels.', 79.99, 64.99, 4.70, 211, 'assets/images/products/deeprelief-massage-gun.svg', 'active'),
(42, 1, 7, 'TOY-7001', 'NexusPro Wireless Dual-Sense Gamepad', 'nexuspro-wireless-gamepad', 'Low-latency 2.4GHz and Bluetooth controller with Hall-effect joysticks and programmable paddles.', 59.99, 49.99, 4.70, 276, 'assets/images/products/nexuspro-wireless-gamepad.svg', 'active'),
(43, 1, 7, 'TOY-7002', 'VeloGlide XL Extended Gaming Desk Mat', 'veloglide-gaming-desk-mat', '900x400mm micro-woven waterproof mouse pad with anti-fray stitched edges and rubber base.', 24.99, 19.99, 4.80, 389, 'assets/images/products/veloglide-gaming-desk-mat.svg', 'active'),
(44, 1, 7, 'TOY-7003', 'Architect 1200-Piece Skyline Brick Kit', 'architect-skyline-brick-kit', 'Detailed modular architectural building block set for ages 10+ with illustrated step manual.', 49.99, 42.99, 4.80, 148, 'assets/images/products/architect-skyline-brick-kit.svg', 'active'),
(45, 1, 7, 'TOY-7004', 'HexaStrategy Family Board Game', 'hexastrategy-board-game', 'Award-winning 2-4 player resource and territory strategy game with wooden tokens and modular tiles.', 38.00, NULL, 4.90, 194, 'assets/images/products/hexastrategy-board-game.svg', 'active'),
(46, 1, 7, 'TOY-7005', 'HyperLite 58g Honeycomb Gaming Mouse', 'hyperlite-gaming-mouse', 'Ultralight wired/wireless esports mouse with 26000 DPI sensor and PTFE glide skates.', 64.99, 52.99, 4.60, 183, 'assets/images/products/hyperlite-gaming-mouse.svg', 'active'),
(47, 1, 7, 'TOY-7006', 'RoboSpark STEM Coding Robot Kit', 'robospark-stem-robot-kit', 'Programmable ultrasonic sensor smart rover kit introducing kids to electronics and block coding.', 69.00, 58.00, 4.70, 117, 'assets/images/products/robospark-stem-robot-kit.svg', 'active'),
(48, 3, 8, 'GRC-8001', 'Single-Origin Arabica Whole Bean Coffee (500g)', 'arabica-whole-bean-coffee', 'Medium-roast washed Arabica beans with tasting notes of dark chocolate, hazelnut, and caramel.', 18.99, 15.99, 4.90, 437, 'assets/images/products/arabica-whole-bean-coffee.svg', 'active'),
(49, 3, 8, 'GRC-8002', 'Ceremonial Grade Japanese Matcha Tin (100g)', 'ceremonial-japanese-matcha', 'Stone-ground first-harvest Uji green tea powder rich in antioxidants and smooth umami.', 29.99, 24.99, 4.80, 214, 'assets/images/products/ceremonial-japanese-matcha.svg', 'active'),
(50, 3, 8, 'GRC-8003', 'Raw Wildflower Forest Honey Jar (500g)', 'raw-wildflower-honey', 'Unfiltered cold-extracted pure wildflower honey harvested from sustainable apiaries.', 14.99, NULL, 4.70, 298, 'assets/images/products/raw-wildflower-honey.svg', 'active'),
(51, 3, 8, 'GRC-8004', 'Cold-Pressed Extra Virgin Olive Oil (750ml)', 'extra-virgin-olive-oil', 'First cold-pressed Mediterranean olive oil in dark UV-protective glass bottle.', 22.99, 19.49, 4.80, 265, 'assets/images/products/extra-virgin-olive-oil.svg', 'active'),
(52, 3, 8, 'GRC-8005', 'Roasted Almond & Dark Cacao Granola (450g)', 'almond-cacao-granola', 'Crunchy slow-baked rolled oats with California almonds, 70% dark cacao nibs, and maple syrup.', 11.99, 9.99, 4.60, 189, 'assets/images/products/almond-cacao-granola.svg', 'active'),
(53, 3, 8, 'GRC-8006', 'Himalayan Pink Salt & Tellicherry Pepper Duo', 'salt-pepper-grinder-duo', 'Refillable ceramic-burr glass grinders filled with coarse Himalayan salt and whole black peppercorns.', 17.50, 14.50, 4.70, 142, 'assets/images/products/salt-pepper-grinder-duo.svg', 'active'),
(54, 3, 8, 'GRC-8007', 'Organic Chia & Flax Superseed Mix (600g)', 'organic-chia-flax-mix', 'Nutrient-dense blend of raw black chia seeds, golden flaxseeds, and hulled hemp hearts.', 13.99, NULL, 4.60, 176, 'assets/images/products/organic-chia-flax-mix.svg', 'active');

-- Inventory (54 Rows)
INSERT INTO `inventory` (`product_id`, `stock_quantity`, `reserved_quantity`, `reorder_level`, `warehouse_location`) VALUES
(1, 45, 0, 10, 'WH-A1'),
(2, 32, 0, 8, 'WH-A1'),
(3, 75, 0, 15, 'WH-A2'),
(4, 18, 0, 5, 'WH-A3'),
(5, 60, 0, 12, 'WH-A1'),
(6, 28, 0, 8, 'WH-A2'),
(7, 88, 0, 15, 'WH-A2'),
(8, 40, 0, 10, 'WH-A1'),
(9, 120, 0, 20, 'WH-B1'),
(10, 64, 0, 12, 'WH-B1'),
(11, 35, 0, 8, 'WH-B2'),
(12, 52, 0, 10, 'WH-B2'),
(13, 95, 0, 20, 'WH-B1'),
(14, 48, 0, 10, 'WH-B1'),
(15, 41, 0, 10, 'WH-B3'),
(16, 58, 0, 10, 'WH-C1'),
(17, 37, 0, 8, 'WH-C1'),
(18, 44, 0, 10, 'WH-C2'),
(19, 22, 0, 6, 'WH-C3'),
(20, 70, 0, 15, 'WH-C2'),
(21, 55, 0, 12, 'WH-C2'),
(22, 29, 0, 8, 'WH-C1'),
(23, 63, 0, 12, 'WH-C2'),
(24, 85, 0, 15, 'WH-D1'),
(25, 74, 0, 15, 'WH-D1'),
(26, 140, 0, 25, 'WH-D1'),
(27, 42, 0, 10, 'WH-D2'),
(28, 31, 0, 8, 'WH-D2'),
(29, 92, 0, 15, 'WH-D1'),
(30, 110, 0, 20, 'WH-E1'),
(31, 95, 0, 20, 'WH-E1'),
(32, 48, 0, 10, 'WH-E2'),
(33, 39, 0, 10, 'WH-E2'),
(34, 130, 0, 25, 'WH-E1'),
(35, 84, 0, 15, 'WH-E1'),
(36, 67, 0, 12, 'WH-F1'),
(37, 14, 0, 4, 'WH-F2'),
(38, 145, 0, 25, 'WH-F1'),
(39, 88, 0, 15, 'WH-F1'),
(40, 102, 0, 20, 'WH-F1'),
(41, 33, 0, 8, 'WH-F2'),
(42, 54, 0, 10, 'WH-G1'),
(43, 115, 0, 20, 'WH-G1'),
(44, 38, 0, 8, 'WH-G2'),
(45, 47, 0, 10, 'WH-G2'),
(46, 41, 0, 10, 'WH-G1'),
(47, 26, 0, 6, 'WH-G2'),
(48, 130, 0, 25, 'WH-H1'),
(49, 62, 0, 12, 'WH-H1'),
(50, 105, 0, 20, 'WH-H1'),
(51, 78, 0, 15, 'WH-H2'),
(52, 150, 0, 25, 'WH-H2'),
(53, 84, 0, 15, 'WH-H2'),
(54, 98, 0, 20, 'WH-H2');

-- Sample Orders & Order Items
INSERT INTO `orders` (`id`, `order_number`, `user_id`, `assigned_staff_id`, `subtotal`, `tax_amount`, `shipping_amount`, `total_amount`, `payment_method`, `payment_status`, `order_status`, `shipping_name`, `shipping_phone`, `shipping_address`, `shipping_city`, `shipping_state`, `shipping_postal`, `notes`) VALUES
(1, 'ORD-2026-1001', 1, 1, 208.99, 20.90, 0.00, 229.89, 'card', 'paid', 'delivered', 'Ananya Sharma', '+91-9830033001', '42 Park Avenue, Indiranagar', 'Bengaluru', 'Karnataka', '560038', 'Leave parcel at security desk.'),
(2, 'ORD-2026-1002', 2, 1, 129.99, 13.00, 0.00, 142.99, 'upi', 'paid', 'shipped', 'Rahul Gupta', '+91-9830033002', '18 Lake View Road, Salt Lake', 'Kolkata', 'West Bengal', '700091', 'Call upon arrival.'),
(3, 'ORD-2026-1003', 3, 2, 89.98, 9.00, 5.99, 104.97, 'card', 'paid', 'processing', 'Sneha Patel', '+91-9830033003', '75 Riverfront Enclave', 'Ahmedabad', 'Gujarat', '380009', NULL),
(4, 'ORD-2026-1004', 4, 2, 115.00, 11.50, 0.00, 126.50, 'netbanking', 'paid', 'confirmed', 'Devansh Rao', '+91-9830033004', '109 Green Park Extension', 'New Delhi', 'Delhi', '110016', 'Gift wrap requested.'),
(5, 'ORD-2026-1005', 1, 3, 61.98, 6.20, 5.99, 74.17, 'cod', 'pending', 'pending', 'Ananya Sharma', '+91-9830033001', '42 Park Avenue, Indiranagar', 'Bengaluru', 'Karnataka', '560038', 'Evening delivery preferred.'),
(6, 'ORD-2026-1006', 2, NULL, 49.99, 5.00, 5.99, 60.98, 'upi', 'paid', 'pending', 'Rahul Gupta', '+91-9830033002', '18 Lake View Road, Salt Lake', 'Kolkata', 'West Bengal', '700091', NULL);

INSERT INTO `order_items` (`order_id`, `product_id`, `seller_id`, `product_name`, `unit_price`, `quantity`, `line_total`, `item_status`) VALUES
(1, 1, 1, 'AeroSound ANC Wireless Headphones', 119.99, 1, 119.99, 'delivered'),
(1, 2, 1, 'NovaType 75% Mechanical Keyboard', 89.00, 1, 89.00, 'delivered'),
(2, 12, 2, 'StrideLite Knit Running Sneakers', 74.99, 1, 74.99, 'shipped'),
(2, 15, 2, 'Metro Commuter Water-Resistant Backpack', 55.00, 1, 55.00, 'shipped'),
(3, 16, 3, 'ChefCraft 10-Inch Cast Iron Skillet', 34.99, 1, 34.99, 'processing'),
(3, 17, 3, 'BrewMaster Gooseneck Electric Kettle', 54.99, 1, 54.99, 'processing'),
(4, 19, 3, 'PureAir True HEPA Room Purifier', 115.00, 1, 115.00, 'processing'),
(5, 24, 3, 'Clean Architecture & System Design Guide', 32.99, 1, 32.99, 'pending'),
(5, 25, 3, 'Mastering Modern SQL & Query Tuning', 28.99, 1, 28.99, 'pending'),
(6, 42, 1, 'NexusPro Wireless Dual-Sense Gamepad', 49.99, 1, 49.99, 'pending');
