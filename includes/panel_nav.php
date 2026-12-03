<?php
/**
 * Shared role sidebar navigation helper for Admin, Seller, and Staff panels.
 */

function render_panel_sidebar(array $auth, string $activeFile): void
{
    $role = $auth['role'];
    $menus = [
        'admin' => [
            'badge' => 'badge-danger',
            'label' => 'Admin Console',
            'links' => [
                'dashboard.php'  => 'Dashboard',
                'users.php'      => 'Manage Users',
                'sellers.php'    => 'Manage Sellers',
                'staff.php'      => 'Manage Staff',
                'categories.php' => 'Categories',
                'products.php'   => 'Products CRUD',
                'orders.php'     => 'Manage Orders',
                'inventory.php'  => 'Inventory',
            ],
        ],
        'seller' => [
            'badge' => 'badge-warning',
            'label' => $auth['store_name'] ?? 'Seller Store',
            'links' => [
                'dashboard.php' => 'Seller Dashboard',
                'products.php'  => 'My Products',
                'inventory.php' => 'Stock Management',
                'orders.php'    => 'Customer Orders',
            ],
        ],
        'staff' => [
            'badge' => 'badge-neutral',
            'label' => $auth['department'] ?? 'Staff Fulfillment',
            'links' => [
                'dashboard.php' => 'Staff Dashboard',
                'orders.php'    => 'Assigned Orders',
                'inventory.php' => 'Inventory Info',
            ],
        ],
    ];

    $cfg = $menus[$role] ?? $menus['staff'];
    ?>
    <aside class="panel-sidebar">
        <div class="panel-user">
            <span class="badge <?= e($cfg['badge']) ?>"><?= e($cfg['label']) ?></span>
            <h3><?= e($auth['name']) ?></h3>
            <p><?= e($auth['email']) ?></p>
        </div>
        <nav class="panel-nav">
            <?php foreach ($cfg['links'] as $file => $title): ?>
                <a href="<?= e(base_url($role . '/' . $file)) ?>" class="<?= $activeFile === $file ? 'active' : '' ?>">
                    <?= e($title) ?>
                </a>
            <?php endforeach; ?>
            <a href="<?= e(base_url('index.php')) ?>">View Storefront</a>
        </nav>
    </aside>
    <?php
}
