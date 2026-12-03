<?php
$pageTitle = 'Admin Dashboard — ShopSphere';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/panel_nav.php';

$auth = require_role('admin');

$stats = [
    'revenue'   => (float) $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE order_status <> 'cancelled'")->fetchColumn(),
    'orders'    => (int) $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
    'products'  => (int) $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn(),
    'users'     => (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'sellers'   => (int) $pdo->query("SELECT COUNT(*) FROM sellers")->fetchColumn(),
    'staff'     => (int) $pdo->query("SELECT COUNT(*) FROM staff")->fetchColumn(),
    'low_stock' => (int) $pdo->query("SELECT COUNT(*) FROM inventory WHERE stock_quantity <= reorder_level")->fetchColumn(),
    'pending'   => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('pending', 'confirmed', 'processing')")->fetchColumn(),
];

$recentOrders = $pdo->query("
    SELECT o.*, u.full_name AS customer_name, st.full_name AS staff_name
    FROM orders o
    JOIN users u ON u.id = o.user_id
    LEFT JOIN staff st ON st.id = o.assigned_staff_id
    ORDER BY o.created_at DESC
    LIMIT 8
")->fetchAll();
?>

<main class="section">
    <div class="container panel-layout">
        <?php render_panel_sidebar($auth, 'dashboard.php'); ?>

        <section class="panel-content">
            <div class="page-header">
                <div>
                    <h1>Admin Dashboard</h1>
                    <p>Platform-wide metrics, operations, and governance</p>
                </div>
                <a href="<?= e(base_url('admin/products.php')) ?>" class="btn-primary-sm">+ Add Product</a>
            </div>

            <div class="stat-grid">
                <div class="stat-card"><span>Gross Revenue</span><strong><?= e(format_price($stats['revenue'])) ?></strong></div>
                <div class="stat-card"><span>Total Orders</span><strong><?= $stats['orders'] ?></strong></div>
                <div class="stat-card"><span>Active Queue</span><strong><?= $stats['pending'] ?></strong></div>
                <div class="stat-card"><span>Total Products</span><strong><?= $stats['products'] ?></strong></div>
                <div class="stat-card"><span>Customers</span><strong><?= $stats['users'] ?></strong></div>
                <div class="stat-card"><span>Sellers</span><strong><?= $stats['sellers'] ?></strong></div>
                <div class="stat-card"><span>Staff Members</span><strong><?= $stats['staff'] ?></strong></div>
                <div class="stat-card"><span>Low Stock Alerts</span><strong class="<?= $stats['low_stock'] > 0 ? 'text-danger' : '' ?>"><?= $stats['low_stock'] ?></strong></div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h2>Recent Platform Orders</h2>
                    <a href="<?= e(base_url('admin/orders.php')) ?>" class="link-arrow">Manage Orders &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Assigned Staff</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $ord): ?>
                                <tr>
                                    <td><strong><?= e($ord['order_number']) ?></strong></td>
                                    <td><?= e($ord['customer_name']) ?></td>
                                    <td><?= e($ord['staff_name'] ?: 'Unassigned') ?></td>
                                    <td><strong><?= e(format_price($ord['total_amount'])) ?></strong></td>
                                    <td><span class="badge <?= e(status_badge_class($ord['payment_status'])) ?>"><?= e(ucfirst($ord['payment_status'])) ?></span></td>
                                    <td><span class="badge <?= e(status_badge_class($ord['order_status'])) ?>"><?= e(ucfirst($ord['order_status'])) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
