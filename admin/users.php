<?php
$pageTitle = 'Manage Users — Admin';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/panel_nav.php';

$auth = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $userId = (int) ($_POST['user_id'] ?? 0);
    $status = $_POST['status'] ?? 'active';
    if ($userId > 0 && in_array($status, ['active', 'blocked'], true)) {
        $stmt = $pdo->prepare('UPDATE users SET status = :status WHERE id = :id');
        $stmt->execute([':status' => $status, ':id' => $userId]);
        set_flash('success', 'Customer status updated.');
    }
    redirect('admin/users.php');
}

$users = $pdo->query("
    SELECT u.*, COUNT(o.id) AS order_count,
           COALESCE(SUM(CASE WHEN o.order_status <> 'cancelled' THEN o.total_amount ELSE 0 END), 0) AS total_spent
    FROM users u
    LEFT JOIN orders o ON o.user_id = u.id
    GROUP BY u.id
    ORDER BY u.id DESC
")->fetchAll();
?>

<main class="section">
    <div class="container panel-layout">
        <?php render_panel_sidebar($auth, 'users.php'); ?>

        <section class="panel-content">
            <div class="page-header">
                <div>
                    <h1>Manage Customers</h1>
                    <p><?= count($users) ?> registered customer account(s)</p>
                </div>
            </div>

            <div class="card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name &amp; Email</th>
                                <th>City</th>
                                <th>Orders</th>
                                <th>Total Spent</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                                <tr>
                                    <td>#<?= (int) $u['id'] ?></td>
                                    <td>
                                        <strong><?= e($u['full_name']) ?></strong>
                                        <div class="muted-sm"><?= e($u['email']) ?></div>
                                    </td>
                                    <td><?= e(trim(($u['city'] ?? '') . ', ' . ($u['state'] ?? ''), ', ')) ?: '—' ?></td>
                                    <td><?= (int) $u['order_count'] ?></td>
                                    <td><?= e(format_price($u['total_spent'])) ?></td>
                                    <td><span class="badge <?= e(status_badge_class($u['status'])) ?>"><?= e(ucfirst($u['status'])) ?></span></td>
                                    <td>
                                        <form method="POST" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                            <input type="hidden" name="status" value="<?= $u['status'] === 'active' ? 'blocked' : 'active' ?>">
                                            <button type="submit" class="<?= $u['status'] === 'active' ? 'btn-danger-sm' : 'btn-outline-sm' ?>">
                                                <?= $u['status'] === 'active' ? 'Block' : 'Activate' ?>
                                            </button>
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
