<?php
$pageTitle = 'Stock Management — Seller';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/panel_nav.php';

$auth = require_role('seller');
$sellerId = (int) $auth['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $productId = (int) ($_POST['product_id'] ?? 0);
    $stock = max(0, (int) ($_POST['stock_quantity'] ?? 0));
    $reorder = max(0, (int) ($_POST['reorder_level'] ?? 10));

    $upd = $pdo->prepare("
        UPDATE inventory i
        JOIN products p ON p.id = i.product_id
        SET i.stock_quantity = :stock, i.reorder_level = :reorder, i.last_restocked_at = NOW()
        WHERE i.product_id = :pid AND p.seller_id = :sid
    ");
    $upd->execute([':stock' => $stock, ':reorder' => $reorder, ':pid' => $productId, ':sid' => $sellerId]);
    set_flash('success', 'Stock level updated.');
    redirect('seller/inventory.php');
}

$stmt = $pdo->prepare("
    SELECT i.*, p.sku, p.name AS product_name
    FROM inventory i
    JOIN products p ON p.id = i.product_id
    WHERE p.seller_id = :sid
    ORDER BY i.stock_quantity ASC
");
$stmt->execute([':sid' => $sellerId]);
$rows = $stmt->fetchAll();
?>

<main class="section">
    <div class="container panel-layout">
        <?php render_panel_sidebar($auth, 'inventory.php'); ?>

        <section class="panel-content">
            <div class="page-header">
                <div>
                    <h1>Stock Management</h1>
                    <p>Keep your product stock accurate to avoid overselling</p>
                </div>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Product</th>
                                <th>Warehouse</th>
                                <th>Stock Qty</th>
                                <th>Reorder Level</th>
                                <th>Save</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r):
                                $fid = 'sInvForm' . (int) $r['product_id'];
                            ?>
                                <tr>
                                    <td><code><?= e($r['sku']) ?></code></td>
                                    <td>
                                        <strong><?= e($r['product_name']) ?></strong>
                                        <?php if ((int) $r['stock_quantity'] <= (int) $r['reorder_level']): ?>
                                            <span class="badge badge-danger">Low</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e($r['warehouse_location']) ?></td>
                                    <td><input type="number" min="0" name="stock_quantity" value="<?= (int) $r['stock_quantity'] ?>" class="input-xs" form="<?= $fid ?>"></td>
                                    <td><input type="number" min="0" name="reorder_level" value="<?= (int) $r['reorder_level'] ?>" class="input-xs" form="<?= $fid ?>"></td>
                                    <td>
                                        <form method="POST" id="<?= $fid ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="product_id" value="<?= (int) $r['product_id'] ?>">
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
