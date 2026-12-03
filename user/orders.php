<?php
$pageTitle = 'Order History — ShopSphere';
require_once __DIR__ . '/../includes/header.php';

$auth = require_role('user');
$userId = (int) $auth['id'];
$highlight = $_GET['highlight'] ?? '';

$ordStmt = $pdo->prepare("
    SELECT o.*, s.full_name AS staff_name
    FROM orders o
    LEFT JOIN staff s ON s.id = o.assigned_staff_id
    WHERE o.user_id = :uid
    ORDER BY o.created_at DESC
");
$ordStmt->execute([':uid' => $userId]);
$orders = $ordStmt->fetchAll();

$itemsByOrder = [];
if (!empty($orders)) {
    $ids = array_map(fn($o) => (int) $o['id'], $orders);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $iStmt = $pdo->prepare("
        SELECT oi.*, sl.store_name
        FROM order_items oi
        JOIN sellers sl ON sl.id = oi.seller_id
        WHERE oi.order_id IN ({$placeholders})
    ");
    $iStmt->execute($ids);
    foreach ($iStmt->fetchAll() as $row) {
        $itemsByOrder[(int) $row['order_id']][] = $row;
    }
}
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
                <a href="<?= e(base_url('user/dashboard.php')) ?>">Dashboard</a>
                <a href="<?= e(base_url('user/orders.php')) ?>" class="active">Order History</a>
                <a href="<?= e(base_url('user/profile.php')) ?>">My Profile</a>
                <a href="<?= e(base_url('cart.php')) ?>">Shopping Cart (<?= (int) $cartCount ?>)</a>
                <a href="<?= e(base_url('products.php')) ?>">Browse Catalog</a>
            </nav>
        </aside>

        <section class="panel-content">
            <div class="page-header">
                <div>
                    <h1>Order History</h1>
                    <p>Track order statuses, shipping addresses, and itemized receipts</p>
                </div>
            </div>

            <?php if (empty($orders)): ?>
                <div class="empty-state">
                    <h3>No orders found</h3>
                    <p>Once you place an order, it will appear here with real-time tracking.</p>
                    <a href="<?= e(base_url('products.php')) ?>" class="btn-primary">Shop Now</a>
                </div>
            <?php else: ?>
                <div class="stack-gap">
                    <?php foreach ($orders as $ord):
                        $items = $itemsByOrder[(int) $ord['id']] ?? [];
                        $isNew = ($highlight !== '' && $highlight === $ord['order_number']);
                    ?>
                        <article class="card <?= $isNew ? 'highlight-card' : '' ?>">
                            <div class="order-card-head">
                                <div>
                                    <h3><?= e($ord['order_number']) ?></h3>
                                    <span class="muted-sm">Placed on <?= e(date('M d, Y h:i A', strtotime($ord['created_at']))) ?></span>
                                </div>
                                <div class="order-badges">
                                    <span class="badge <?= e(status_badge_class($ord['payment_status'])) ?>">Payment: <?= e(ucfirst($ord['payment_status'])) ?> (<?= e(strtoupper($ord['payment_method'])) ?>)</span>
                                    <span class="badge <?= e(status_badge_class($ord['order_status'])) ?>">Status: <?= e(ucfirst($ord['order_status'])) ?></span>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Item</th>
                                            <th>Seller</th>
                                            <th>Unit Price</th>
                                            <th>Qty</th>
                                            <th>Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($items as $it): ?>
                                            <tr>
                                                <td><?= e($it['product_name']) ?></td>
                                                <td><?= e($it['store_name']) ?></td>
                                                <td><?= e(format_price($it['unit_price'])) ?></td>
                                                <td><?= (int) $it['quantity'] ?></td>
                                                <td><strong><?= e(format_price($it['line_total'])) ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="order-card-foot">
                                <div class="muted-sm">
                                    <strong>Ship to:</strong> <?= e($ord['shipping_name']) ?>, <?= e($ord['shipping_address']) ?>, <?= e($ord['shipping_city']) ?>, <?= e($ord['shipping_state']) ?> - <?= e($ord['shipping_postal']) ?>
                                    <?php if (!empty($ord['staff_name'])): ?>
                                        &middot; <strong>Handler:</strong> <?= e($ord['staff_name']) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="order-total-box">
                                    <span>Subtotal: <?= e(format_price($ord['subtotal'])) ?></span>
                                    <span>Tax: <?= e(format_price($ord['tax_amount'])) ?></span>
                                    <span>Shipping: <?= e(format_price($ord['shipping_amount'])) ?></span>
                                    <strong>Total: <?= e(format_price($ord['total_amount'])) ?></strong>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
