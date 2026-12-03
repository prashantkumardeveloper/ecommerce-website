<?php
$pageTitle = 'Inventory Management — Admin';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/panel_nav.php';

$auth = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $productId = (int) ($_POST['product_id'] ?? 0);
    $stock = max(0, (int) ($_POST['stock_quantity'] ?? 0));
    $reorder = max(0, (int) ($_POST['reorder_level'] ?? 10));
    $warehouse = trim($_POST['warehouse_location'] ?? 'WH-MAIN');

    if ($productId > 0) {
        $upd = $pdo->prepare("
            UPDATE inventory
            SET stock_quantity = :stock, reorder_level = :reorder, warehouse_location = :wh, last_restocked_at = NOW()
            WHERE product_id = :pid
        ");
        $upd->execute([':stock' => $stock, ':reorder' => $reorder, ':wh' => $warehouse ?: 'WH-MAIN', ':pid' => $productId]);
        set_flash('success', 'Inventory updated.');
    }
    redirect('admin/inventory.php');
}

$filterLow = isset($_GET['low_stock']);
$sql = "
    SELECT i.*, p.sku, p.name AS product_name, s.store_name
    FROM inventory i
    JOIN products p ON p.id = i.product_id
    JOIN sellers s ON s.id = p.seller_id
";
if ($filterLow) {
    $sql .= " WHERE i.stock_quantity <= i.reorder_level ";
}
$sql .= " ORDER BY i.stock_quantity ASC, p.name ASC";
$rows = $pdo->query($sql)->fetchAll();
?>

<main class="section">
    <div class="container panel-layout">
        <?php render_panel_sidebar($auth, 'inventory.php'); ?>

        <section class="panel-content">
            <div class="page-header">
                <div>
                    <h1>Inventory Management</h1>
                    <p>Monitor stock levels, reorder thresholds, and warehouse locations</p>
                </div>
                <div class="btn-row">
                    <a href="<?= e(base_url('admin/inventory.php')) ?>" class="btn-outline-sm">All Stock</a>
                    <a href="<?= e(base_url('admin/inventory.php?low_stock=1')) ?>" class="btn-danger-sm">Low Stock Only</a>
                </div>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Product</th>
                                <th>Seller</th>
                                <th>Stock</th>
                                <th>Reorder Level</th>
                                <th>Warehouse</th>
                                <th>Save</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r):
                                $isLow = (int) $r['stock_quantity'] <= (int) $r['reorder_level'];
                                $fid = 'invForm' . (int) $r['product_id'];
                            ?>
                                <tr>
                                    <td><code><?= e($r['sku']) ?></code></td>
                                    <td>
                                        <strong><?= e($r['product_name']) ?></strong>
                                        <?php if ($isLow): ?>
                                            <span class="badge badge-danger">Low Stock</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e($r['store_name']) ?></td>
                                    <td><input type="number" min="0" name="stock_quantity" value="<?= (int) $r['stock_quantity'] ?>" class="input-xs" form="<?= $fid ?>"></td>
                                    <td><input type="number" min="0" name="reorder_level" value="<?= (int) $r['reorder_level'] ?>" class="input-xs" form="<?= $fid ?>"></td>
                                    <td><input type="text" name="warehouse_location" value="<?= e($r['warehouse_location']) ?>" class="input-sm" form="<?= $fid ?>"></td>
                                    <td>
                                        <form method="POST" id="<?= $fid ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="product_id" value="<?= (int) $r['product_id'] ?>">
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
