<?php
$pageTitle = 'Customer Orders — Seller';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/panel_nav.php';

$auth = require_role('seller');
$sellerId = (int) $auth['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $itemId = (int) ($_POST['item_id'] ?? 0);
    $itemStatus = $_POST['item_status'] ?? 'pending';
    if ($itemId > 0 && in_array($itemStatus, ['pending', 'processing', 'shipped', 'delivered', 'cancelled'], true)) {
        $upd = $pdo->prepare('UPDATE order_items SET item_status = :st WHERE id = :id AND seller_id = :sid');
        $upd->execute([':st' => $itemStatus, ':id' => $itemId, ':sid' => $sellerId]);
        set_flash('success', 'Order item status updated.');
    }
    redirect('seller/orders.php');
}

$stmt = $pdo->prepare("
    SELECT oi.*, o.order_number, o.order_status, o.shipping_city, o.shipping_state, o.created_at, u.full_name AS customer_name
    FROM order_items oi
    JOIN orders o ON o.id = oi.order_id
    JOIN users u ON u.id = o.user_id
    WHERE oi.seller_id = :sid
    ORDER BY o.created_at DESC
");
$stmt->execute([':sid' => $sellerId]);
$items = $stmt->fetchAll();
?>

<main class="section">
    <div class="container panel-layout">
        <?php render_panel_sidebar($auth, 'orders.php'); ?>

        <section class="panel-content">
            <div class="page-header">
                <div>
                    <h1>Customer Orders</h1>
                    <p>Track and update fulfillment status for your store items</p>
                </div>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer &amp; City</th>
                                <th>Product</th>
                                <th>Qty</th>
                                <th>Total</th>
                                <th>Item Status</th>
                                <th>Save</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $it):
                                $fid = 'sOrdForm' . (int) $it['id'];
                            ?>
                                <tr>
                                    <td>
                                        <strong><?= e($it['order_number']) ?></strong>
                                        <div class="muted-sm"><?= e(date('M d, Y', strtotime($it['created_at']))) ?></div>
                                    </td>
                                    <td>
                                        <div><?= e($it['customer_name']) ?></div>
                                        <div class="muted-sm"><?= e($it['shipping_city'] . ', ' . $it['shipping_state']) ?></div>
                                    </td>
                                    <td><?= e($it['product_name']) ?></td>
                                    <td><?= (int) $it['quantity'] ?></td>
                                    <td><strong><?= e(format_price($it['line_total'])) ?></strong></td>
                                    <td>
                                        <select name="item_status" form="<?= $fid ?>">
                                            <?php foreach (['pending', 'processing', 'shipped', 'delivered', 'cancelled'] as $st): ?>
                                                <option value="<?= $st ?>" <?= $it['item_status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <form method="POST" id="<?= $fid ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="item_id" value="<?= (int) $it['id'] ?>">
                                            <button type="submit" class="btn-outline-sm">Save</button>
                                        </form>
                                    </td>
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
