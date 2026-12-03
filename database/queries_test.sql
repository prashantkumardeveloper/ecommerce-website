-- ============================================================================
-- SQL Verification & Data Integrity Queries for ShopSphere E-Commerce
-- Run against `ecommerce_db` in phpMyAdmin or MySQL CLI
-- ============================================================================

USE `ecommerce_db`;

-- 1. Verify catalog contains at least 50 active products
SELECT COUNT(*) AS total_products,
       SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_products
FROM products;

-- 2. Verify every product has a valid 1-to-1 inventory row
SELECT p.id, p.sku, p.name
FROM products p
LEFT JOIN inventory i ON i.product_id = p.id
WHERE i.id IS NULL;

-- 3. Verify no negative stock or reserved inventory
SELECT p.sku, p.name, i.stock_quantity, i.reserved_quantity
FROM inventory i
JOIN products p ON p.id = i.product_id
WHERE i.stock_quantity < 0 OR i.reserved_quantity < 0;

-- 4. Low-stock alert report (stock <= reorder_level)
SELECT p.sku, p.name, s.store_name, i.stock_quantity, i.reorder_level, i.warehouse_location
FROM inventory i
JOIN products p ON p.id = i.product_id
JOIN sellers s ON s.id = p.seller_id
WHERE i.stock_quantity <= i.reorder_level
ORDER BY i.stock_quantity ASC;

-- 5. Reconcile order subtotals against sum of order_items line totals
SELECT o.id, o.order_number, o.subtotal AS order_subtotal,
       COALESCE(SUM(oi.line_total), 0) AS items_subtotal,
       (o.subtotal - COALESCE(SUM(oi.line_total), 0)) AS discrepancy
FROM orders o
LEFT JOIN order_items oi ON oi.order_id = o.id
GROUP BY o.id, o.order_number, o.subtotal
HAVING ABS(discrepancy) > 0.01;

-- 6. Seller revenue & fulfillment summary
SELECT s.id, s.store_name,
       COUNT(DISTINCT oi.order_id) AS total_orders,
       COALESCE(SUM(oi.quantity), 0) AS units_sold,
       COALESCE(SUM(CASE WHEN o.order_status <> 'cancelled' THEN oi.line_total ELSE 0 END), 0) AS gross_revenue
FROM sellers s
LEFT JOIN order_items oi ON oi.seller_id = s.id
LEFT JOIN orders o ON o.id = oi.order_id
GROUP BY s.id, s.store_name
ORDER BY gross_revenue DESC;

-- 7. Staff assigned workload summary
SELECT st.id, st.full_name, st.department,
       COUNT(o.id) AS assigned_orders,
       SUM(CASE WHEN o.order_status IN ('pending', 'confirmed', 'processing', 'packed') THEN 1 ELSE 0 END) AS open_orders,
       SUM(CASE WHEN o.order_status = 'delivered' THEN 1 ELSE 0 END) AS delivered_orders
FROM staff st
LEFT JOIN orders o ON o.assigned_staff_id = st.id
GROUP BY st.id, st.full_name, st.department;
