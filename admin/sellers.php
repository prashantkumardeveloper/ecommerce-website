<?php
$pageTitle = 'Manage Sellers — Admin';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/panel_nav.php';

$auth = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $sellerId = (int) ($_POST['seller_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    if ($sellerId > 0 && in_array($status, ['pending', 'active', 'suspended'], true)) {
        $stmt = $pdo->prepare('UPDATE sellers SET status = :status WHERE id = :id');
        $stmt->execute([':status' => $status, ':id' => $sellerId]);
        set_flash('success', 'Seller status updated to ' . $status . '.');
    }
    redirect('admin/sellers.php');
}

$sellers = $pdo->query("
    SELECT s.*, COUNT(DISTINCT p.id) AS product_count,
           COALESCE(SUM(oi.line_total), 0) AS total_sales
    FROM sellers s
    LEFT JOIN products p ON p.seller_id = s.id
    LEFT JOIN order_items oi ON oi.seller_id = s.id
    GROUP BY s.id
    ORDER BY s.id DESC
")->fetchAll();
?>

<main class="section">
    <div class="container panel-layout">
        <?php render_panel_sidebar($auth, 'sellers.php'); ?>

        <section class="panel-content">
            <div class="page-header">
                <div>
                    <h1>Manage Sellers</h1>
                    <p>Approve, monitor, or suspend marketplace sellers</p>
                </div>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Store</th>
                                <th>Owner &amp; Email</th>
                                <th>Tax ID</th>
                                <th>Products</th>
                                <th>Sales</th>
                                <th>Status</th>
                                <th>Update Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($sellers as $s): ?>
                                <tr>
                                    <td><strong><?= e($s['store_name']) ?></strong></td>
                                    <td>
                                        <div><?= e($s['full_name']) ?></div>
                                        <div class="muted-sm"><?= e($s['email']) ?></div>
                                    </td>
                                    <td><?= e($s['tax_id'] ?: '—') ?></td>
                                    <td><?= (int) $s['product_count'] ?></td>
                                    <td><?= e(format_price($s['total_sales'])) ?></td>
                                    <td><span class="badge <?= e(status_badge_class($s['status'])) ?>"><?= e(ucfirst($s['status'])) ?></span></td>
                                    <td>
                                        <form method="POST" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="seller_id" value="<?= (int) $s['id'] ?>">
                                            <select name="status">
                                                <?php foreach (['active', 'pending', 'suspended'] as $st): ?>
                                                    <option value="<?= $st ?>" <?= $s['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                                                <?php endforeach; ?>
                                            </select>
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
