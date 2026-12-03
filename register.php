<?php
$pageTitle = 'Create Account — ShopSphere';
require_once __DIR__ . '/includes/header.php';

if ($auth) {
    redirect(role_home($auth['role']));
}

$accountType = $_GET['type'] ?? ($_POST['account_type'] ?? 'user');
if (!in_array($accountType, ['user', 'seller'], true)) {
    $accountType = 'user';
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();

    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim(strtolower($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $address = trim($_POST['address'] ?? '');

    if ($fullName === '' || $email === '' || $password === '') {
        $errors[] = 'Full name, email, and password are required.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please provide a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters long.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Password confirmation does not match.';
    }

    if ($accountType === 'seller') {
        $storeName = trim($_POST['store_name'] ?? '');
        $taxId = trim($_POST['tax_id'] ?? '');
        if ($storeName === '') {
            $errors[] = 'Store name is required for Seller registration.';
        }

        if (empty($errors)) {
            $dup = $pdo->prepare('SELECT id FROM sellers WHERE email = :email OR store_name = :store LIMIT 1');
            $dup->execute([':email' => $email, ':store' => $storeName]);
            if ($dup->fetch()) {
                $errors[] = 'A seller with this email or store name already exists.';
            } else {
                $ins = $pdo->prepare("
                    INSERT INTO sellers (full_name, store_name, email, phone, password_hash, tax_id, address, status)
                    VALUES (:name, :store, :email, :phone, :hash, :tax, :addr, 'active')
                ");
                $ins->execute([
                    ':name'  => $fullName,
                    ':store' => $storeName,
                    ':email' => $email,
                    ':phone' => $phone ?: null,
                    ':hash'  => password_hash($password, PASSWORD_DEFAULT),
                    ':tax'   => $taxId ?: null,
                    ':addr'  => $address ?: null,
                ]);
                set_flash('success', 'Seller account created! You can now sign in to the Seller Panel.');
                redirect('login.php?role=seller');
            }
        }
    } else {
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $postal = trim($_POST['postal_code'] ?? '');

        if (empty($errors)) {
            $dup = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $dup->execute([':email' => $email]);
            if ($dup->fetch()) {
                $errors[] = 'An account with this email already exists.';
            } else {
                $ins = $pdo->prepare("
                    INSERT INTO users (full_name, email, phone, password_hash, address, city, state, postal_code, status)
                    VALUES (:name, :email, :phone, :hash, :addr, :city, :state, :postal, 'active')
                ");
                $ins->execute([
                    ':name'   => $fullName,
                    ':email'  => $email,
                    ':phone'  => $phone ?: null,
                    ':hash'   => password_hash($password, PASSWORD_DEFAULT),
                    ':addr'   => $address ?: null,
                    ':city'   => $city ?: null,
                    ':state'  => $state ?: null,
                    ':postal' => $postal ?: null,
                ]);
                set_flash('success', 'Customer account created! Please sign in.');
                redirect('login.php?role=user');
            }
        }
    }
}
?>

<main class="section">
    <div class="container auth-wrap">
        <div class="card auth-card auth-card-wide">
            <div class="auth-header">
                <h1>Create an Account</h1>
                <p>Register as a Customer to shop or as a Seller to list products</p>
            </div>

            <div class="role-tabs">
                <a href="<?= e(base_url('register.php?type=user')) ?>" class="role-tab <?= $accountType === 'user' ? 'active' : '' ?>">Customer Registration</a>
                <a href="<?= e(base_url('register.php?type=seller')) ?>" class="role-tab <?= $accountType === 'seller' ? 'active' : '' ?>">Seller Registration</a>
            </div>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-error">
                    <div>
                        <?php foreach ($errors as $err): ?>
                            <div><?= e($err) ?></div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" class="form-card" data-validate="true">
                <?= csrf_field() ?>
                <input type="hidden" name="account_type" value="<?= e($accountType) ?>">

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input id="full_name" type="text" name="full_name" required value="<?= e($_POST['full_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input id="email" type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
                    </div>
                </div>

                <?php if ($accountType === 'seller'): ?>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="store_name">Store / Business Name *</label>
                            <input id="store_name" type="text" name="store_name" required value="<?= e($_POST['store_name'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="tax_id">GST / Tax ID (Optional)</label>
                            <input id="tax_id" type="text" name="tax_id" value="<?= e($_POST['tax_id'] ?? '') ?>">
                        </div>
                    </div>
                <?php endif; ?>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input id="phone" type="text" name="phone" value="<?= e($_POST['phone'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label for="address">Street Address</label>
                        <input id="address" type="text" name="address" value="<?= e($_POST['address'] ?? '') ?>">
                    </div>
                </div>

                <?php if ($accountType === 'user'): ?>
                    <div class="form-grid-3">
                        <div class="form-group">
                            <label for="city">City</label>
                            <input id="city" type="text" name="city" value="<?= e($_POST['city'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="state">State</label>
                            <input id="state" type="text" name="state" value="<?= e($_POST['state'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label for="postal_code">Postal Code</label>
                            <input id="postal_code" type="text" name="postal_code" value="<?= e($_POST['postal_code'] ?? '') ?>">
                        </div>
                    </div>
                <?php endif; ?>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="password">Password (min 8 chars) *</label>
                        <input id="password" type="password" name="password" minlength="8" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password *</label>
                        <input id="confirm_password" type="password" name="confirm_password" minlength="8" required>
                    </div>
                </div>

                <button type="submit" class="btn-primary btn-block">
                    Create <?= $accountType === 'seller' ? 'Seller' : 'Customer' ?> Account
                </button>
            </form>

            <div class="auth-footer">
                <p>Already registered? <a href="<?= e(base_url('login.php?role=' . $accountType)) ?>">Sign in here</a></p>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
