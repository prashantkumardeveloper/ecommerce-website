<?php
$pageTitle = 'Manage Orders — Admin';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/panel_nav.php';

$auth = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $staffId = $_POST['assigned_staff_id'] !== '' ? (int) $_POST['assigned_staff_id'] : null;
    $orderStatus = $_POST['order_status'] ?? 'pending';
    $paymentStatus = $_POST['payment_status'] ?? 'pending';

    $validOrderStatuses = ['pending', 'confirmed', 'processing', 'packed', 'shipped', 'delivered', 'cancelled'];
    $validPayStatuses = ['pending', 'paid', 'refunded'];

    if ($orderId > 0 && in_array($orderStatus, $validOrderStatuses, true) && in_array($paymentStatus, $validPayStatuses, true)) {
        $upd = $pdo->prepare('UPDATE orders SET assigned_staff_id = :sid, order_status = :os, payment_status = :ps WHERE id = :id');
        $upd->execute([
            ':sid' => $staffId,
            ':os'  => $orderStatus,
            ':ps'  => $paymentStatus,
            ':id'  => $orderId,
        ]);
        set_flash('success', 'Order updated.');
    }
    redirect('admin/orders.php');
}

$staffList = $pdo->query("SELECT id, full_name, department FROM staff WHERE status = 'active' ORDER BY full_name ASC")->fetchAll();
$orders = $pdo->query("
    SELECT o.*, u.full_name AS customer_name, u.email AS customer_email
    FROM orders o
    JOIN users u ON u.id = o.user_id
    ORDER BY o.created_at DESC
")->fetchAll();
?>

<main class="section">
    <div class="container panel-layout">
        <?php render_panel_sidebar($auth, 'orders.php'); ?>

        <section class="panel-content">
            <div class="page-header">
                <div>
                    <h1>Manage Orders</h1>
                    <p>Assign fulfillment staff and manage order/payment lifecycle</p>
                </div>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Assigned Staff</th>
                                <th>Payment</th>
                                <th>Order Status</th>
                                <th>Save</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $o):
                                $fid = 'ordForm' . (int) $o['id'];
                            ?>
                                <tr>
                                    <td>
                                        <strong><?= e($o['order_number']) ?></strong>
                                        <div class="muted-sm"><?= e(date('M d, Y', strtotime($o['created_at']))) ?></div>
                                    </td>
                                    <td>
                                        <div><?= e($o['customer_name']) ?></div>
                                        <div class="muted-sm"><?= e($o['customer_email']) ?></div>
                                    </td>
                                    <td><strong><?= e(format_price($o['total_amount'])) ?></strong></td>
                                    <td>
                                        <select name="assigned_staff_id" form="<?= $fid ?>">
                                            <option value="">Unassigned</option>
                                            <?php foreach ($staffList as $st): ?>
                                                <option value="<?= (int) $st['id'] ?>" <?= (int) ($o['assigned_staff_id'] ?? 0) === (int) $st['id'] ? 'selected' : '' ?>>
                                                    <?= e($st['full_name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="payment_status" form="<?= $fid ?>">
                                            <?php foreach (['pending', 'paid', 'refunded'] as $ps): ?>
                                                <option value="<?= $ps ?>" <?= $o['payment_status'] === $ps ? 'selected' : '' ?>><?= ucfirst($ps) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <select name="order_status" form="<?= $fid ?>">
                                            <?php foreach (['pending', 'confirmed', 'processing', 'packed', 'shipped', 'delivered', 'cancelled'] as $os): ?>
                                                <option value="<?= $os ?>" <?= $o['order_status'] === $os ? 'selected' : '' ?>><?= ucfirst($os) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <form method="POST" id="<?= $fid ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
                                            <button type="submit" class="btn-outline-sm">Update</button>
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
