<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
require_admin();
$pdo = db();

$action = admin_action();
if ($action === 'save') {
    $id = (int)($_POST['id'] ?? 0); $name = post('name', 80); $desc = post('description', 255); $sort = (int)($_POST['sort_order'] ?? 0);
    if ($name === '') { flash('err', 'Category name is required.'); redirect('admin/categories.php'); }
    $slug = unique_slug('categories', $name, $id);
    if ($id) {
        $pdo->prepare('UPDATE categories SET name=?, slug=?, description=?, sort_order=? WHERE id=?')->execute([$name, $slug, $desc ?: null, $sort, $id]);
        flash('ok', 'Category updated.');
    } else {
        $pdo->prepare('INSERT INTO categories (name, slug, description, sort_order) VALUES (?,?,?,?)')->execute([$name, $slug, $desc ?: null, $sort]);
        flash('ok', 'Category added.');
    }
    redirect('admin/categories.php');
}
if ($action === 'delete') {
    try { $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]); flash('ok', 'Category deleted.'); }
    catch (PDOException $ex) { flash('err', 'Move or delete the products in this category first.'); }
    redirect('admin/categories.php');
}

$edit = null;
if (isset($_GET['edit'])) { $st = $pdo->prepare('SELECT * FROM categories WHERE id = ?'); $st->execute([(int)$_GET['edit']]); $edit = $st->fetch() ?: null; }
$rows = $pdo->query('SELECT c.*, COUNT(p.id) AS n FROM categories c LEFT JOIN products p ON p.category_id = c.id GROUP BY c.id ORDER BY c.sort_order, c.name')->fetchAll();
$d = $edit ?? ['id' => 0, 'name' => '', 'description' => '', 'sort_order' => 0];

admin_head('Categories', 'categories'); ?>
<form method="post" class="form-card stack"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
  <h2><?= $edit ? 'Edit category' : 'Add category' ?></h2>
  <div class="two"><div><label for="name">Name *</label><input id="name" name="name" required maxlength="80" value="<?= e($d['name']) ?>"></div>
    <div><label for="sort_order">Sort order</label><input id="sort_order" type="number" name="sort_order" value="<?= (int)$d['sort_order'] ?>"></div></div>
  <div><label for="description">Description</label><input id="description" name="description" maxlength="255" value="<?= e($d['description'] ?? '') ?>"></div>
  <p><button class="btn" type="submit">Save category</button> <?php if ($edit): ?><a class="btn btn-outline" href="<?= e(url('admin/categories.php')) ?>">Cancel</a><?php endif; ?></p>
</form><br>
<div class="table-wrap"><table><thead><tr><th>Name</th><th>Products</th><th>Order</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td><?= e($r['name']) ?></td><td><?= (int)$r['n'] ?></td><td><?= (int)$r['sort_order'] ?></td>
    <td class="row-actions"><a class="btn btn-sm btn-outline" href="<?= e(url('admin/categories.php?edit=' . (int)$r['id'])) ?>">Edit</a>
      <form method="post" data-confirm="Delete this category?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Delete</button></form></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php admin_foot();
