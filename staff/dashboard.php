<?php
$pageTitle = 'Staff Dashboard — ShopSphere';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/panel_nav.php';

$auth = require_role('staff');
$staffId = (int) $auth['id'];

$stmt = $pdo->prepare("
    SELECT COUNT(*) AS total_assigned,
           SUM(CASE WHEN order_status IN ('pending', 'confirmed', 'processing', 'packed') THEN 1 ELSE 0 END) AS open_queue,
           SUM(CASE WHEN order_status = 'shipped' THEN 1 ELSE 0 END) AS shipped_count,
           SUM(CASE WHEN order_status = 'delivered' THEN 1 ELSE 0 END) AS delivered_count
    FROM orders
    WHERE assigned_staff_id = :stid
");
$stmt->execute([':stid' => $staffId]);
$stats = $stmt->fetch();
$lowStock = (int) $pdo->query("SELECT COUNT(*) FROM inventory WHERE stock_quantity <= reorder_level")->fetchColumn();

$ordStmt = $pdo->prepare("
    SELECT o.*, u.full_name AS customer_name
    FROM orders o
    JOIN users u ON u.id = o.user_id
    WHERE o.assigned_staff_id = :stid
    ORDER BY o.created_at DESC
    LIMIT 6
");
$ordStmt->execute([':stid' => $staffId]);
$assigned = $ordStmt->fetchAll();
?>

<main class="section">
    <div class="container panel-layout">
        <?php render_panel_sidebar($auth, 'dashboard.php'); ?>

        <section class="panel-content">
            <div class="page-header">
                <div>
                    <h1>Staff Fulfillment Dashboard</h1>
                    <p><?= e($auth['department'] ?? 'Order Fulfillment') ?> — Assigned queue and warehouse readiness</p>
                </div>
                <a href="<?= e(base_url('staff/orders.php')) ?>" class="btn-primary-sm">Process Orders</a>
            </div>

            <div class="stat-grid">
                <div class="stat-card"><span>Assigned Orders</span><strong><?= (int) $stats['total_assigned'] ?></strong></div>
                <div class="stat-card"><span>Open Queue</span><strong><?= (int) $stats['open_queue'] ?></strong></div>
                <div class="stat-card"><span>In Transit</span><strong><?= (int) $stats['shipped_count'] ?></strong></div>
                <div class="stat-card"><span>Delivered</span><strong><?= (int) $stats['delivered_count'] ?></strong></div>
                <div class="stat-card"><span>Low Stock Alerts</span><strong class="<?= $lowStock > 0 ? 'text-danger' : '' ?>"><?= $lowStock ?></strong></div>
            </div>

            <div class="card">
                <div class="card-head">
                    <h2>My Assigned Orders</h2>
                    <a href="<?= e(base_url('staff/orders.php')) ?>" class="link-arrow">Open Queue &rarr;</a>
                </div>
                <?php if (empty($assigned)): ?>
                    <p class="muted-sm">No orders currently assigned to you.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Destination</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($assigned as $o): ?>
                                    <tr>
                                        <td><strong><?= e($o['order_number']) ?></strong></td>
                                        <td><?= e($o['customer_name']) ?></td>
                                        <td><?= e($o['shipping_city'] . ', ' . $o['shipping_state']) ?></td>
                                        <td><?= e(format_price($o['total_amount'])) ?></td>
                                        <td><span class="badge <?= e(status_badge_class($o['order_status'])) ?>"><?= e(ucfirst($o['order_status'])) ?></span></td>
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
