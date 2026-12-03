<?php
$pageTitle = 'Customer Dashboard — ShopSphere';
require_once __DIR__ . '/../includes/header.php';

$auth = require_role('user');
$userId = (int) $auth['id'];

$statsStmt = $pdo->prepare("
    SELECT COUNT(*) AS total_orders,
           COALESCE(SUM(CASE WHEN order_status <> 'cancelled' THEN total_amount ELSE 0 END), 0) AS total_spent,
           SUM(CASE WHEN order_status IN ('pending', 'confirmed', 'processing', 'packed', 'shipped') THEN 1 ELSE 0 END) AS active_orders
    FROM orders
    WHERE user_id = :uid
");
$statsStmt->execute([':uid' => $userId]);
$stats = $statsStmt->fetch();

$recentStmt = $pdo->prepare("
    SELECT * FROM orders
    WHERE user_id = :uid
    ORDER BY created_at DESC
    LIMIT 5
");
$recentStmt->execute([':uid' => $userId]);
$recentOrders = $recentStmt->fetchAll();
?>

<main class="section">
    <div class="container panel-layout">
        <aside class="panel-sidebar">
            <div class="panel-user">
                <span class="badge badge-success">Customer</span>
                <h3><?= e($auth['name']) ?></h3>
                <p><?= e($auth['email']) ?></p>
            </div>
            <nav class="panel-nav">
                <a href="<?= e(base_url('user/dashboard.php')) ?>" class="active">Dashboard</a>
                <a href="<?= e(base_url('user/orders.php')) ?>">Order History</a>
                <a href="<?= e(base_url('user/profile.php')) ?>">My Profile</a>
                <a href="<?= e(base_url('cart.php')) ?>">Shopping Cart (<?= (int) $cartCount ?>)</a>
                <a href="<?= e(base_url('products.php')) ?>">Browse Catalog</a>
            </nav>
        </aside>

        <section class="panel-content">
            <div class="page-header">
                <div>
                    <h1>Customer Dashboard</h1>
                    <p>Overview of your orders, cart, and account activity</p>
                </div>
                <a href="<?= e(base_url('products.php')) ?>" class="btn-primary-sm">Shop Products</a>
            </div>

            <div class="stat-grid">
                <div class="stat-card"><span>Total Orders</span><strong><?= (int) $stats['total_orders'] ?></strong></div>
                <div class="stat-card"><span>Active Orders</span><strong><?= (int) $stats['active_orders'] ?></strong></div>
                <div class="stat-card"><span>Cart Items</span><strong><?= (int) $cartCount ?></strong></div>
                <div class="stat-card"><span>Total Spent</span><strong><?= e(format_price($stats['total_spent'])) ?></strong></div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h2>Recent Orders</h2>
                    <a href="<?= e(base_url('user/orders.php')) ?>" class="link-arrow">View All &rarr;</a>
                </div>
                <?php if (empty($recentOrders)): ?>
                    <p class="muted-sm">You have not placed any orders yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Date</th>
                                    <th>Payment</th>
                                    <th>Status</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $ord): ?>
                                    <tr>
                                        <td><strong><?= e($ord['order_number']) ?></strong></td>
                                        <td><?= e(date('M d, Y', strtotime($ord['created_at']))) ?></td>
                                        <td><span class="badge <?= e(status_badge_class($ord['payment_status'])) ?>"><?= e(ucfirst($ord['payment_status'])) ?></span></td>
                                        <td><span class="badge <?= e(status_badge_class($ord['order_status'])) ?>"><?= e(ucfirst($ord['order_status'])) ?></span></td>
                                        <td><strong><?= e(format_price($ord['total_amount'])) ?></strong></td>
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
