<?php
$pageTitle = 'Manage Categories — Admin';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/panel_nav.php';

$auth = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'active';

        if ($name === '' || !in_array($status, ['active', 'inactive'], true)) {
            set_flash('error', 'Category name is required.');
        } else {
            $slug = slugify($name);
            try {
                if ($id > 0) {
                    $stmt = $pdo->prepare('UPDATE categories SET name = :name, slug = :slug, description = :desc, status = :status WHERE id = :id');
                    $stmt->execute([':name' => $name, ':slug' => $slug, ':desc' => $desc, ':status' => $status, ':id' => $id]);
                    set_flash('success', 'Category updated.');
                } else {
                    $stmt = $pdo->prepare('INSERT INTO categories (name, slug, description, status) VALUES (:name, :slug, :desc, :status)');
                    $stmt->execute([':name' => $name, ':slug' => $slug, ':desc' => $desc, ':status' => $status]);
                    set_flash('success', 'Category created.');
                }
            } catch (PDOException $e) {
                set_flash('error', 'Category slug already exists.');
            }
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        try {
            $pdo->prepare('DELETE FROM categories WHERE id = :id')->execute([':id' => $id]);
            set_flash('success', 'Category deleted.');
        } catch (PDOException $e) {
            set_flash('error', 'Cannot delete category that has linked products.');
        }
    }
    redirect('admin/categories.php');
}

$editCat = null;
if (!empty($_GET['edit'])) {
    $eStmt = $pdo->prepare('SELECT * FROM categories WHERE id = :id');
    $eStmt->execute([':id' => (int) $_GET['edit']]);
    $editCat = $eStmt->fetch();
}

$categories = $pdo->query("
    SELECT c.*, COUNT(p.id) AS product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id
    GROUP BY c.id
    ORDER BY c.id ASC
")->fetchAll();
?>

<main class="section">
    <div class="container panel-layout">
        <?php render_panel_sidebar($auth, 'categories.php'); ?>

        <section class="panel-content">
            <div class="page-header">
                <div>
                    <h1>Product Categories</h1>
                    <p>Create, edit, or organize marketplace categories</p>
                </div>
            </div>

            <form method="POST" class="card form-card mb-20">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) ($editCat['id'] ?? 0) ?>">
                <h2><?= $editCat ? 'Edit Category' : 'Add New Category' ?></h2>
                <div class="form-grid-3">
                    <div class="form-group">
                        <label>Category Name *</label>
                        <input type="text" name="name" required value="<?= e($editCat['name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status">
                            <option value="active" <?= ($editCat['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= ($editCat['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <input type="text" name="description" value="<?= e($editCat['description'] ?? '') ?>">
                    </div>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn-primary-sm"><?= $editCat ? 'Update Category' : 'Add Category' ?></button>
                    <?php if ($editCat): ?>
                        <a href="<?= e(base_url('admin/categories.php')) ?>" class="btn-outline-sm">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="card">
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Slug</th>
                                <th>Products</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $c): ?>
                                <tr>
                                    <td><strong><?= e($c['name']) ?></strong></td>
                                    <td><code><?= e($c['slug']) ?></code></td>
                                    <td><?= (int) $c['product_count'] ?></td>
                                    <td><span class="badge <?= e(status_badge_class($c['status'])) ?>"><?= e(ucfirst($c['status'])) ?></span></td>
                                    <td>
                                        <div class="inline-form">
                                            <a href="<?= e(base_url('admin/categories.php?edit=' . (int) $c['id'])) ?>" class="btn-outline-sm">Edit</a>
                                            <form method="POST" onsubmit="return confirm('Delete this category?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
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
