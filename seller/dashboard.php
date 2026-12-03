<?php
$pageTitle = 'Seller Dashboard — ShopSphere';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/panel_nav.php';

$auth = require_role('seller');
$sellerId = (int) $auth['id'];

$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT p.id) AS total_products,
           COALESCE(SUM(CASE WHEN i.stock_quantity <= i.reorder_level THEN 1 ELSE 0 END), 0) AS low_stock
    FROM products p
    LEFT JOIN inventory i ON i.product_id = p.id
    WHERE p.seller_id = :sid
");
$stmt->execute([':sid' => $sellerId]);
$prodStats = $stmt->fetch();

$salesStmt = $pdo->prepare("
    SELECT COUNT(DISTINCT oi.order_id) AS order_count,
           COALESCE(SUM(oi.quantity), 0) AS units_sold,
           COALESCE(SUM(CASE WHEN o.order_status <> 'cancelled' THEN oi.line_total ELSE 0 END), 0) AS total_revenue
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    WHERE oi.seller_id = :sid
");
$salesStmt->execute([':sid' => $sellerId]);
$sales = $salesStmt->fetch();

$recentStmt = $pdo->prepare("
    SELECT oi.*, o.order_number, o.order_status, o.created_at, u.full_name AS customer_name
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    JOIN users u ON u.id = o.user_id
    WHERE oi.seller_id = :sid
    ORDER BY o.created_at DESC
    LIMIT 8
");
$recentStmt->execute([':sid' => $sellerId]);
$recentItems = $recentStmt->fetchAll();
?>

<main class="section">
    <div class="container panel-layout">
        <?php render_panel_sidebar($auth, 'dashboard.php'); ?>

        <section class="panel-content">
            <div class="page-header">
                <div>
                    <h1>Seller Dashboard</h1>
                    <p><?= e($auth['store_name'] ?? '') ?> — Store analytics and sales performance</p>
                </div>
                <a href="<?= e(base_url('seller/products.php')) ?>" class="btn-primary-sm">+ Add Product</a>
            </div>

            <div class="stat-grid">
                <div class="stat-card"><span>Store Revenue</span><strong><?= e(format_price($sales['total_revenue'])) ?></strong></div>
                <div class="stat-card"><span>Customer Orders</span><strong><?= (int) $sales['order_count'] ?></strong></div>
                <div class="stat-card"><span>Units Sold</span><strong><?= (int) $sales['units_sold'] ?></strong></div>
                <div class="stat-card"><span>My Products</span><strong><?= (int) $prodStats['total_products'] ?></strong></div>
                <div class="stat-card"><span>Low Stock Items</span><strong class="<?= (int) $prodStats['low_stock'] > 0 ? 'text-danger' : '' ?>"><?= (int) $prodStats['low_stock'] ?></strong></div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h2>Recent Product Sales</h2>
                    <a href="<?= e(base_url('seller/orders.php')) ?>" class="link-arrow">All Orders &rarr;</a>
                </div>
                <?php if (empty($recentItems)): ?>
                    <p class="muted-sm">No customer orders for your store yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Product</th>
                                    <th>Qty</th>
                                    <th>Line Total</th>
                                    <th>Item Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentItems as $it): ?>
                                    <tr>
                                        <td><strong><?= e($it['order_number']) ?></strong></td>
                                        <td><?= e($it['customer_name']) ?></td>
                                        <td><?= e($it['product_name']) ?></td>
                                        <td><?= (int) $it['quantity'] ?></td>
                                        <td><strong><?= e(format_price($it['line_total'])) ?></strong></td>
                                        <td><span class="badge <?= e(status_badge_class($it['item_status'])) ?>"><?= e(ucfirst($it['item_status'])) ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
