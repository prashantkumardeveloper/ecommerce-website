<?php
$pageTitle = 'Assigned Orders — Staff';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/panel_nav.php';

$auth = require_role('staff');
$staffId = (int) $auth['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $status = $_POST['order_status'] ?? 'processing';
    $allowed = ['confirmed', 'processing', 'packed', 'shipped', 'delivered'];

    if ($orderId > 0 && in_array($status, $allowed, true)) {
        $pdo->beginTransaction();
        $upd = $pdo->prepare('UPDATE orders SET order_status = :st WHERE id = :id AND assigned_staff_id = :stid');
        $upd->execute([':st' => $status, ':id' => $orderId, ':stid' => $staffId]);

        if ($upd->rowCount() > 0) {
            $itemStatus = match ($status) {
                'confirmed', 'processing', 'packed' => 'processing',
                'shipped'   => 'shipped',
                'delivered' => 'delivered',
            };
            $pdo->prepare('UPDATE order_items SET item_status = :ist WHERE order_id = :oid')->execute([':ist' => $itemStatus, ':oid' => $orderId]);
        }
        $pdo->commit();
        set_flash('success', 'Order processing status updated.');
    }
    redirect('staff/orders.php');
}

$stmt = $pdo->prepare("
    SELECT o.*, u.full_name AS customer_name, u.phone AS customer_phone
    FROM orders o
    JOIN users u ON u.id = o.user_id
    WHERE o.assigned_staff_id = :stid
    ORDER BY o.created_at DESC
");
$stmt->execute([':stid' => $staffId]);
$orders = $stmt->fetchAll();
?>

<main class="section">
    <div class="container panel-layout">
        <?php render_panel_sidebar($auth, 'orders.php'); ?>

        <section class="panel-content">
            <div class="page-header">
                <div>
                    <h1>Assigned Orders</h1>
                    <p>Process, pack, and dispatch orders assigned to you</p>
                </div>
            </div>

            <div class="card">
                <?php if (empty($orders)): ?>
                    <p class="muted-sm">No orders are assigned to you right now.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Customer</th>
                                    <th>Shipping Address</th>
                                    <th>Payment</th>
                                    <th>Current Status</th>
                                    <th>Update Processing</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $o): ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($o['order_number']) ?></strong>
                                            <div class="muted-sm"><?= e(format_price($o['total_amount'])) ?></div>
                                        </td>
                                        <td>
                                            <div><?= e($o['customer_name']) ?></div>
                                            <div class="muted-sm"><?= e($o['shipping_phone']) ?></div>
                                        </td>
                                        <td><?= e($o['shipping_address'] . ', ' . $o['shipping_city'] . ' ' . $o['shipping_postal']) ?></td>
                                        <td><span class="badge <?= e(status_badge_class($o['payment_status'])) ?>"><?= e(ucfirst($o['payment_status'])) ?></span></td>
                                        <td><span class="badge <?= e(status_badge_class($o['order_status'])) ?>"><?= e(ucfirst($o['order_status'])) ?></span></td>
                                        <td>
                                            <form method="POST" class="inline-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
                                                <select name="order_status">
                                                    <?php foreach (['confirmed', 'processing', 'packed', 'shipped', 'delivered'] as $st): ?>
                                                        <option value="<?= $st ?>" <?= $o['order_status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="btn-outline-sm">Update</button>
                                            </form>
                                        </td>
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
