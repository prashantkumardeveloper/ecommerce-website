<?php
$pageTitle = 'Inventory Info — Staff';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/panel_nav.php';

$auth = require_role('staff');

$rows = $pdo->query("
    SELECT i.*, p.sku, p.name AS product_name, c.name AS category_name, s.store_name
    FROM inventory i
    JOIN products p ON p.id = i.product_id
    JOIN categories c ON c.id = p.category_id
    JOIN sellers s ON s.id = p.seller_id
    ORDER BY i.stock_quantity ASC, p.name ASC
")->fetchAll();
?>

<main class="section">
    <div class="container panel-layout">
        <?php render_panel_sidebar($auth, 'inventory.php'); ?>

        <section class="panel-content">
            <div class="page-header">
                <div>
                    <h1>Warehouse Inventory Information</h1>
                    <p>Read-only live stock and bin locations for order picking</p>
                </div>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Warehouse Bin</th>
                                <th>Available Stock</th>
                                <th>Reorder Level</th>
                                <th>State</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $r):
                                $isLow = (int) $r['stock_quantity'] <= (int) $r['reorder_level'];
                            ?>
                                <tr>
                                    <td><code><?= e($r['sku']) ?></code></td>
                                    <td>
                                        <strong><?= e($r['product_name']) ?></strong>
                                        <div class="muted-sm"><?= e($r['store_name']) ?></div>
                                    </td>
                                    <td><?= e($r['category_name']) ?></td>
                                    <td><code><?= e($r['warehouse_location']) ?></code></td>
                                    <td><strong><?= (int) $r['stock_quantity'] ?></strong></td>
                                    <td><?= (int) $r['reorder_level'] ?></td>
                                    <td>
                                        <?php if ((int) $r['stock_quantity'] === 0): ?>
                                            <span class="badge badge-danger">Out of Stock</span>
                                        <?php elseif ($isLow): ?>
                                            <span class="badge badge-warning">Low Stock</span>
                                        <?php else: ?>
                                            <span class="badge badge-success">Healthy</span>
                                        <?php endif; ?>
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
