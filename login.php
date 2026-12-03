<?php
$pageTitle = 'Sign In — ShopSphere';
require_once __DIR__ . '/includes/header.php';

if ($auth) {
    redirect(role_home($auth['role']));
}

$selectedRole = $_GET['role'] ?? ($_POST['role'] ?? 'user');
if (!in_array($selectedRole, ['user', 'seller', 'staff', 'admin'], true)) {
    $selectedRole = 'user';
}

$setupNeeded = is_setup_needed($pdo);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = 'Email and password are required.';
    } else {
        $res = attempt_login($pdo, $selectedRole, $email, $password);
        if ($res['ok']) {
            set_flash('success', 'Welcome back! Signed in as ' . ucfirst($selectedRole) . '.');
            redirect(role_home($selectedRole));
        } else {
            $error = $res['error'];
        }
    }
}

$demoEmails = [
    'user'   => 'user.ananya@shopsphere.local',
    'seller' => 'seller.apex@shopsphere.local',
    'staff'  => 'staff.fulfillment@shopsphere.local',
    'admin'  => 'admin@shopsphere.local',
];
?>

<main class="section">
    <div class="container auth-wrap">
        <div class="card auth-card">
            <div class="auth-header">
                <h1>Sign In</h1>
                <p>Select your portal role and enter your credentials</p>
            </div>

            <?php if ($setupNeeded): ?>
                <div class="alert alert-warning">
                    <span>Local demo account passwords are not initialized yet. <a href="<?= e(base_url('setup.php')) ?>" class="font-semibold underline">Initialize demo passwords &rarr;</a></span>
                </div>
            <?php endif; ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error"><span><?= e($error) ?></span></div>
            <?php endif; ?>

            <div class="role-tabs" role="tablist">
                <?php foreach (['user' => 'Customer', 'seller' => 'Seller', 'staff' => 'Staff', 'admin' => 'Admin'] as $rKey => $rLabel): ?>
                    <a href="<?= e(base_url('login.php?role=' . $rKey)) ?>"
                       class="role-tab <?= $selectedRole === $rKey ? 'active' : '' ?>">
                        <?= e($rLabel) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <form method="POST" class="form-card" data-validate="true">
                <?= csrf_field() ?>
                <input type="hidden" name="role" value="<?= e($selectedRole) ?>">

                <div class="form-group">
                    <label for="loginEmail"><?= e(ucfirst($selectedRole)) ?> Email</label>
                    <input id="loginEmail" type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="<?= e($demoEmails[$selectedRole]) ?>">
                </div>

                <div class="form-group">
                    <label for="loginPassword">Password</label>
                    <input id="loginPassword" type="password" name="password" required placeholder="Enter your password">
                </div>

                <button type="submit" class="btn-primary btn-block">Sign In as <?= e(ucfirst($selectedRole)) ?></button>
            </form>

            <div class="auth-footer">
                <p>Sample <?= e($selectedRole) ?> email: <code><?= e($demoEmails[$selectedRole]) ?></code></p>
                <p>New to ShopSphere? <a href="<?= e(base_url('register.php')) ?>">Create a Customer or Seller account</a></p>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
