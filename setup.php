<?php
$pageTitle = 'Local Demo Setup — ShopSphere';
require_once __DIR__ . '/includes/header.php';

$setupNeeded = is_setup_needed($pdo);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    if (!$setupNeeded) {
        $errors[] = 'Seeded demo accounts are already initialized.';
    } else {
        $demoPassword = $_POST['demo_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        if (strlen($demoPassword) < 8) {
            $errors[] = 'Please choose a password of at least 8 characters.';
        } elseif ($demoPassword !== $confirm) {
            $errors[] = 'Passwords do not match.';
        } else {
            $hash = password_hash($demoPassword, PASSWORD_DEFAULT);
            foreach (['admins', 'sellers', 'staff', 'users'] as $tbl) {
                $stmt = $pdo->prepare("UPDATE `{$tbl}` SET password_hash = :hash WHERE password_hash = '__SETUP_REQUIRED__'");
                $stmt->execute([':hash' => $hash]);
            }
            set_flash('success', 'All seeded Admin, Seller, Staff, and Customer demo accounts have been initialized with your chosen password!');
            redirect('login.php');
        }
    }
}
?>

<main class="section">
    <div class="container auth-wrap">
        <div class="card auth-card">
            <div class="auth-header">
                <h1>Local Demo Account Setup</h1>
                <p>Initialize hashed passwords for the seeded Admin, Seller, Staff, and Customer accounts without committing secrets to source control.</p>
            </div>

            <?php if (!$setupNeeded): ?>
                <div class="alert alert-success">
                    <span>Demo accounts are already configured and locked against re-initialization.</span>
                </div>
                <a href="<?= e(base_url('login.php')) ?>" class="btn-primary btn-block">Go to Login</a>
            <?php else: ?>
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-error">
                        <div><?php foreach ($errors as $err) echo '<div>' . e($err) . '</div>'; ?></div>
                    </div>
                <?php endif; ?>

                <form method="POST" class="form-card" data-validate="true">
                    <?= csrf_field() ?>
                    <div class="form-group">
                        <label for="demo_password">Initial Password for Seeded Accounts (min 8 chars) *</label>
                        <input id="demo_password" type="password" name="demo_password" minlength="8" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password *</label>
                        <input id="confirm_password" type="password" name="confirm_password" minlength="8" required>
                    </div>
                    <button type="submit" class="btn-primary btn-block">Hash &amp; Activate Demo Accounts</button>
                </form>

                <div class="auth-footer">
                    <p>Seeded demo emails:</p>
                    <ul class="demo-list">
                        <li><strong>Admin:</strong> <code>admin@shopsphere.local</code></li>
                        <li><strong>Seller:</strong> <code>seller.apex@shopsphere.local</code></li>
                        <li><strong>Staff:</strong> <code>staff.fulfillment@shopsphere.local</code></li>
                        <li><strong>Customer:</strong> <code>user.ananya@shopsphere.local</code></li>
                    </ul>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
