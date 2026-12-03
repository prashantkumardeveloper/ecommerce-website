<?php
$pageTitle = 'Manage Staff — Admin';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/panel_nav.php';

$auth = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $name = trim($_POST['full_name'] ?? '');
        $email = trim(strtolower($_POST['email'] ?? ''));
        $phone = trim($_POST['phone'] ?? '');
        $dept = trim($_POST['department'] ?? 'Order Fulfillment');
        $pw = $_POST['password'] ?? '';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 8) {
            set_flash('error', 'Provide valid name, email, and password (min 8 chars).');
        } else {
            try {
                $ins = $pdo->prepare("
                    INSERT INTO staff (full_name, email, phone, password_hash, department, status)
                    VALUES (:name, :email, :phone, :hash, :dept, 'active')
                ");
                $ins->execute([
                    ':name'  => $name,
                    ':email' => $email,
                    ':phone' => $phone ?: null,
                    ':hash'  => password_hash($pw, PASSWORD_DEFAULT),
                    ':dept'  => $dept ?: 'Order Fulfillment',
                ]);
                set_flash('success', 'Staff member added.');
            } catch (PDOException $e) {
                set_flash('error', 'Email already exists for another staff member.');
            }
        }
    } elseif ($action === 'toggle') {
        $id = (int) ($_POST['staff_id'] ?? 0);
        $status = $_POST['status'] ?? 'active';
        if ($id > 0 && in_array($status, ['active', 'inactive'], true)) {
            $pdo->prepare('UPDATE staff SET status = :status WHERE id = :id')->execute([':status' => $status, ':id' => $id]);
            set_flash('success', 'Staff status updated.');
        }
    }
    redirect('admin/staff.php');
}

$staffList = $pdo->query("
    SELECT st.*, COUNT(o.id) AS assigned_orders
    FROM staff st
    LEFT JOIN orders o ON o.assigned_staff_id = st.id
    GROUP BY st.id
    ORDER BY st.id DESC
")->fetchAll();
?>

<main class="section">
    <div class="container panel-layout">
        <?php render_panel_sidebar($auth, 'staff.php'); ?>

        <section class="panel-content">
            <div class="page-header">
                <div>
                    <h1>Manage Staff</h1>
                    <p>Create fulfillment staff accounts and manage active status</p>
                </div>
            </div>

            <form method="POST" class="card form-card mb-20">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create">
                <h2>Add Staff Member</h2>
                <div class="form-grid-3">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" required>
                    </div>
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone">
                    </div>
                    <div class="form-group">
                        <label>Department *</label>
                        <input type="text" name="department" value="Order Fulfillment" required>
                    </div>
                    <div class="form-group">
                        <label>Temporary Password (min 8) *</label>
                        <input type="password" name="password" minlength="8" required>
                    </div>
                    <div class="form-group form-align-end">
                        <button type="submit" class="btn-primary">Create Staff</button>
                    </div>
                </div>
            </form>

            <div class="card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Staff Member</th>
                                <th>Department</th>
                                <th>Assigned Orders</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($staffList as $st): ?>
                                <tr>
                                    <td>#<?= (int) $st['id'] ?></td>
                                    <td>
                                        <strong><?= e($st['full_name']) ?></strong>
                                        <div class="muted-sm"><?= e($st['email']) ?></div>
                                    </td>
                                    <td><?= e($st['department']) ?></td>
                                    <td><?= (int) $st['assigned_orders'] ?></td>
                                    <td><span class="badge <?= e(status_badge_class($st['status'])) ?>"><?= e(ucfirst($st['status'])) ?></span></td>
                                    <td>
                                        <form method="POST" class="inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="toggle">
                                            <input type="hidden" name="staff_id" value="<?= (int) $st['id'] ?>">
                                            <input type="hidden" name="status" value="<?= $st['status'] === 'active' ? 'inactive' : 'active' ?>">
                                            <button type="submit" class="<?= $st['status'] === 'active' ? 'btn-danger-sm' : 'btn-outline-sm' ?>">
                                                <?= $st['status'] === 'active' ? 'Deactivate' : 'Activate' ?>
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
