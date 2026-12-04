<?php
require_once __DIR__ . '/auth.php';
$pdo = get_db();
$auth = current_auth();
$flash = get_flash();
$cartCount = get_user_cart_count($pdo);
$pageTitle = $pageTitle ?? 'ShopSphere — Multi-Role E-Commerce';
$currentPath = $_SERVER['PHP_SELF'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <meta name="base-url" content="<?= e(rtrim(base_url(), '/')) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
<header class="site-header">
    <div class="container nav-wrap">
        <a href="<?= e(base_url('index.php')) ?>" class="brand">
            <span class="brand-mark">S</span>
            <span><?= e(site_config('project_name')) ?></span>
        </a>

        <form action="<?= e(base_url('products.php')) ?>" method="GET" class="nav-search">
            <input type="search" name="q" placeholder="Search 50+ products, SKUs, categories..." value="<?= e($_GET['q'] ?? '') ?>" aria-label="Search products">
            <button type="submit">Search</button>
        </form>

        <button class="nav-toggle" id="navToggle" type="button" aria-label="Toggle Menu">&#9776;</button>

        <nav class="nav-links" id="navLinks">
            <a href="<?= e(base_url('index.php')) ?>" class="<?= str_ends_with($currentPath, '/index.php') ? 'active' : '' ?>">Home</a>
            <a href="<?= e(base_url('products.php')) ?>" class="<?= str_contains($currentPath, 'products.php') && !str_contains($currentPath, '/admin/') && !str_contains($currentPath, '/seller/') ? 'active' : '' ?>">Catalog</a>
            <a href="<?= e(base_url('index.php#contact-support')) ?>">Support</a>

            <?php if (!$auth || $auth['role'] === 'user'): ?>
                <a href="<?= e(base_url('cart.php')) ?>" class="cart-link">
                    Cart <span class="cart-badge" id="navCartCount"><?= (int) $cartCount ?></span>
                </a>
            <?php endif; ?>

            <?php if ($auth): ?>
                <a href="<?= e(base_url(role_home($auth['role']))) ?>" class="pill-role">
                    <?= e(ucfirst($auth['role'])) ?> Panel
                </a>
                <a href="<?= e(base_url('logout.php')) ?>" class="btn-outline-sm">Logout</a>
            <?php else: ?>
                <a href="<?= e(base_url('login.php')) ?>">Login</a>
                <a href="<?= e(base_url('register.php')) ?>" class="btn-primary-sm">Register</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<?php if ($flash): ?>
    <div class="container">
        <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
            <span><?= e($flash['message']) ?></span>
            <button type="button" class="alert-close" onclick="this.parentElement.remove()">&times;</button>
        </div>
    </div>
<?php endif; ?>
