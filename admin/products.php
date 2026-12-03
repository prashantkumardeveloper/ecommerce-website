<?php
$pageTitle = 'Manage Products — Admin';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/panel_nav.php';

$auth = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $sellerId = (int) ($_POST['seller_id'] ?? 0);
        $catId = (int) ($_POST['category_id'] ?? 0);
        $sku = strtoupper(trim($_POST['sku'] ?? ''));
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $price = (float) ($_POST['price'] ?? 0);
        $dprice = $_POST['discount_price'] !== '' ? (float) $_POST['discount_price'] : null;
        $stock = max(0, (int) ($_POST['stock_quantity'] ?? 0));
        $status = $_POST['status'] ?? 'active';
        $imageUrl = trim($_POST['image_url'] ?? 'assets/images/products/aerosound-anc-headphones.svg');

        if ($name === '' || $sku === '' || $sellerId <= 0 || $catId <= 0 || $price < 0) {
            set_flash('error', 'Please fill in SKU, name, seller, category, and valid price.');
        } elseif ($dprice !== null && ($dprice < 0 || $dprice > $price)) {
            set_flash('error', 'Discount price must be between 0 and regular price.');
        } else {
            $slug = slugify($name) . '-' . strtolower($sku);
            try {
                $pdo->beginTransaction();
                if ($id > 0) {
                    $upd = $pdo->prepare("
                        UPDATE products
                        SET seller_id = :sid, category_id = :cid, sku = :sku, name = :name,
                            description = :desc, price = :price, discount_price = :dprice,
                            image_url = :img, status = :status
                        WHERE id = :id
                    ");
                    $upd->execute([
                        ':sid'    => $sellerId,
                        ':cid'    => $catId,
                        ':sku'    => $sku,
                        ':name'   => $name,
                        ':desc'   => $desc,
                        ':price'  => $price,
                        ':dprice' => $dprice,
                        ':img'    => $imageUrl,
                        ':status' => $status,
                        ':id'     => $id,
                    ]);
                    $pdo->prepare('UPDATE inventory SET stock_quantity = :stock WHERE product_id = :pid')
                        ->execute([':stock' => $stock, ':pid' => $id]);
                    set_flash('success', 'Product updated.');
                } else {
                    $ins = $pdo->prepare("
                        INSERT INTO products (seller_id, category_id, sku, name, slug, description, price, discount_price, image_url, status)
                        VALUES (:sid, :cid, :sku, :name, :slug, :desc, :price, :dprice, :img, :status)
                    ");
                    $ins->execute([
                        ':sid'    => $sellerId,
                        ':cid'    => $catId,
                        ':sku'    => $sku,
                        ':name'   => $name,
                        ':slug'   => $slug,
                        ':desc'   => $desc,
                        ':price'  => $price,
                        ':dprice' => $dprice,
                        ':img'    => $imageUrl,
                        ':status' => $status,
                    ]);
                    $newId = (int) $pdo->lastInsertId();
                    $pdo->prepare("INSERT INTO inventory (product_id, stock_quantity, reorder_level, warehouse_location) VALUES (:pid, :stock, 10, 'WH-MAIN')")
                        ->execute([':pid' => $newId, ':stock' => $stock]);
                    set_flash('success', 'Product added to catalog.');
                }
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                set_flash('error', 'Failed to save product (duplicate SKU or invalid data).');
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $pdo->prepare('DELETE FROM products WHERE id = :id')->execute([':id' => $id]);
            set_flash('success', 'Product deleted.');
        } catch (PDOException $e) {
            set_flash('error', 'Product is referenced by existing orders. Mark it as inactive instead.');
        }
    }
    redirect('admin/products.php');
}

$editProduct = null;
if (!empty($_GET['edit'])) {
    $ep = $pdo->prepare('SELECT p.*, COALESCE(i.stock_quantity, 0) AS stock_quantity FROM products p LEFT JOIN inventory i ON i.product_id = p.id WHERE p.id = :id');
    $ep->execute([':id' => (int) $_GET['edit']]);
    $editProduct = $ep->fetch();
}

$sellers = $pdo->query("SELECT id, store_name FROM sellers ORDER BY store_name ASC")->fetchAll();
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
$products = $pdo->query("
    SELECT p.*, c.name AS category_name, s.store_name, COALESCE(i.stock_quantity, 0) AS stock_quantity
    FROM products p
    JOIN categories c ON c.id = p.category_id
    JOIN sellers s ON s.id = p.seller_id
    LEFT JOIN inventory i ON i.product_id = p.id
    ORDER BY p.id DESC
")->fetchAll();
?>

<main class="section">
    <div class="container panel-layout">
        <?php render_panel_sidebar($auth, 'products.php'); ?>

        <section class="panel-content">
            <div class="page-header">
                <div>
                    <h1>Manage Products (<?= count($products) ?>)</h1>
                    <p>Add, edit, or delete marketplace products across all sellers</p>
                </div>
            </div>

            <form method="POST" class="card form-card mb-20">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) ($editProduct['id'] ?? 0) ?>">
                <h2><?= $editProduct ? 'Edit Product #' . (int) $editProduct['id'] : 'Add New Product' ?></h2>

                <div class="form-grid-3">
                    <div class="form-group">
                        <label>Product Name *</label>
                        <input type="text" name="name" required value="<?= e($editProduct['name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>SKU *</label>
                        <input type="text" name="sku" required value="<?= e($editProduct['sku'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Seller *</label>
                        <select name="seller_id" required>
                            <?php foreach ($sellers as $s): ?>
                                <option value="<?= (int) $s['id'] ?>" <?= (int) ($editProduct['seller_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?>>
                                    <?= e($s['store_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Category *</label>
                        <select name="category_id" required>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" <?= (int) ($editProduct['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>>
                                    <?= e($c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Price ($) *</label>
                        <input type="number" step="0.01" min="0" name="price" required value="<?= e((string) ($editProduct['price'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Discount Price ($)</label>
                        <input type="number" step="0.01" min="0" name="discount_price" value="<?= e((string) ($editProduct['discount_price'] ?? '')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Stock Quantity *</label>
                        <input type="number" min="0" name="stock_quantity" required value="<?= (int) ($editProduct['stock_quantity'] ?? 25) ?>">
                    </div>
                    <div class="form-group">
                        <label>Image Path</label>
                        <input type="text" name="image_url" value="<?= e($editProduct['image_url'] ?? 'assets/images/products/aerosound-anc-headphones.svg') ?>">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="active" <?= ($editProduct['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= ($editProduct['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Description *</label>
                    <textarea name="description" rows="2" required><?= e($editProduct['description'] ?? '') ?></textarea>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn-primary-sm"><?= $editProduct ? 'Update Product' : 'Create Product' ?></button>
                    <?php if ($editProduct): ?>
                        <a href="<?= e(base_url('admin/products.php')) ?>" class="btn-outline-sm">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>SKU</th>
                                <th>Product</th>
                                <th>Seller</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $p): ?>
                                <tr>
                                    <td><code><?= e($p['sku']) ?></code></td>
                                    <td>
                                        <strong><?= e($p['name']) ?></strong>
                                        <div class="muted-sm"><?= e($p['category_name']) ?></div>
                                    </td>
                                    <td><?= e($p['store_name']) ?></td>
                                    <td><?= e(format_price(effective_price($p))) ?></td>
                                    <td><?= (int) $p['stock_quantity'] ?></td>
                                    <td><span class="badge <?= e(status_badge_class($p['status'])) ?>"><?= e(ucfirst($p['status'])) ?></span></td>
                                    <td>
                                        <div class="inline-form">
                                            <a href="<?= e(base_url('admin/products.php?edit=' . (int) $p['id'])) ?>" class="btn-outline-sm">Edit</a>
                                            <form method="POST" onsubmit="return confirm('Delete this product?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                                <button type="submit" class="btn-danger-sm">Delete</button>
                                            </form>
                                        </div>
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
