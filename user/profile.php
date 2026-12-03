<?php
$pageTitle = 'My Profile — ShopSphere';
require_once __DIR__ . '/../includes/header.php';

$auth = require_role('user');
$userId = (int) $auth['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $postal = trim($_POST['postal_code'] ?? '');

        if ($fullName === '') {
            set_flash('error', 'Full name cannot be empty.');
        } else {
            $upd = $pdo->prepare('UPDATE users SET full_name = :name, phone = :phone, address = :addr, city = :city, state = :state, postal_code = :postal WHERE id = :id');
            $upd->execute([
                ':name'   => $fullName,
                ':phone'  => $phone ?: null,
                ':addr'   => $address ?: null,
                ':city'   => $city ?: null,
                ':state'  => $state ?: null,
                ':postal' => $postal ?: null,
                ':id'     => $userId,
            ]);
            $_SESSION['auth']['name'] = $fullName;
            set_flash('success', 'Profile updated successfully.');
        }
    } elseif ($action === 'change_password') {
        $currentPw = $_POST['current_password'] ?? '';
        $newPw = $_POST['new_password'] ?? '';
        $confirmPw = $_POST['confirm_password'] ?? '';

        $pwStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id');
        $pwStmt->execute([':id' => $userId]);
        $hash = (string) $pwStmt->fetchColumn();

        if (!password_verify($currentPw, $hash)) {
            set_flash('error', 'Current password is incorrect.');
        } elseif (strlen($newPw) < 8 || $newPw !== $confirmPw) {
            set_flash('error', 'New password must be at least 8 characters and match confirmation.');
        } else {
            $upd = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
            $upd->execute([':hash' => password_hash($newPw, PASSWORD_DEFAULT), ':id' => $userId]);
            set_flash('success', 'Password changed successfully.');
        }
    }
    redirect('user/profile.php');
}

$uStmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
$uStmt->execute([':id' => $userId]);
$user = $uStmt->fetch();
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
                <a href="<?= e(base_url('user/orders.php')) ?>">Order History</a>
                <a href="<?= e(base_url('user/profile.php')) ?>" class="active">My Profile</a>
                <a href="<?= e(base_url('cart.php')) ?>">Shopping Cart (<?= (int) $cartCount ?>)</a>
                <a href="<?= e(base_url('products.php')) ?>">Browse Catalog</a>
            </nav>
        </aside>

        <section class="panel-content">
            <div class="page-header">
                <div>
                    <h1>My Profile</h1>
                    <p>Manage your contact info, default shipping address, and password</p>
                </div>
            </div>

            <div class="two-col-grid">
                <form method="POST" class="card form-card">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="update_profile">
                    <h2>Contact &amp; Shipping Details</h2>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" value="<?= e($user['email']) ?>" disabled>
                    </div>
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input id="full_name" type="text" name="full_name" required value="<?= e($user['full_name']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="phone">Phone</label>
                        <input id="phone" type="text" name="phone" value="<?= e($user['phone']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="address">Street Address</label>
                        <input id="address" type="text" name="address" value="<?= e($user['address']) ?>">
                    </div>
                    <div class="form-grid-3">
                        <div class="form-group">
                            <label for="city">City</label>
                            <input id="city" type="text" name="city" value="<?= e($user['city']) ?>">
                        </div>
                        <div class="form-group">
                            <label for="state">State</label>
                            <input id="state" type="text" name="state" value="<?= e($user['state']) ?>">
                        </div>
                        <div class="form-group">
                            <label for="postal_code">Postal Code</label>
                            <input id="postal_code" type="text" name="postal_code" value="<?= e($user['postal_code']) ?>">
                        </div>
                    </div>
                    <button type="submit" class="btn-primary">Save Profile</button>
                </form>

                <form method="POST" class="card form-card">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="change_password">
                    <h2>Security &amp; Password</h2>
                    <div class="form-group">
                        <label for="current_password">Current Password *</label>
                        <input id="current_password" type="password" name="current_password" required>
                    </div>
                    <div class="form-group">
                        <label for="new_password">New Password (min 8 chars) *</label>
                        <input id="new_password" type="password" name="new_password" minlength="8" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm New Password *</label>
                        <input id="confirm_password" type="password" name="confirm_password" minlength="8" required>
                    </div>
                    <button type="submit" class="btn-outline">Update Password</button>
                </form>
            </div>
        </section>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
