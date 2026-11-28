<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
require_admin();
$pdo = db();
$cats = $pdo->query('SELECT id, name FROM categories ORDER BY sort_order, name')->fetchAll();

// ---------- CREATE / UPDATE / DELETE (all prepared statements) ----------
$action = admin_action();
if ($action === 'save') {
    $id = (int)($_POST['id'] ?? 0);
    $name = post('name', 150); $catId = (int)($_POST['category_id'] ?? 0);
    $f = [
        'description' => post('description', 2000), 'unit' => post('unit', 30) ?: 'piece',
        'retail' => max(0, (int)($_POST['price_retail'] ?? 0)), 'whole' => max(0, (int)($_POST['price_wholesale'] ?? 0)),
        'min' => max(1, (int)($_POST['wholesale_min_qty'] ?? 10)), 'stock' => max(0, (int)($_POST['stock'] ?? 0)),
        'featured' => isset($_POST['featured']) ? 1 : 0, 'active' => isset($_POST['active']) ? 1 : 0,
    ];
    $validCat = in_array($catId, array_map('intval', array_column($cats, 'id')), true);
    if ($name === '' || !$validCat || $f['retail'] <= 0) {
        flash('err', 'Name, category and a retail price above zero are required.');
        redirect('admin/products.php' . ($id ? '?edit=' . $id : '?new=1'));
    }
    if ($f['whole'] > 0 && $f['whole'] >= $f['retail']) {
        flash('err', 'The wholesale price should be lower than the retail price.');
        redirect('admin/products.php' . ($id ? '?edit=' . $id : '?new=1'));
    }
    try {
        $img = save_upload($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
        $slug = unique_slug('products', $name, $id);
        if ($id) {
            $old = $pdo->prepare('SELECT image FROM products WHERE id = ?'); $old->execute([$id]); $oldImg = $old->fetchColumn();
            $pdo->prepare('UPDATE products SET category_id=?, name=?, slug=?, description=?, unit=?, price_retail=?, price_wholesale=?, wholesale_min_qty=?, stock=?, featured=?, active=?, image=COALESCE(?, image) WHERE id=?')
                ->execute([$catId, $name, $slug, $f['description'], $f['unit'], $f['retail'], $f['whole'], $f['min'], $f['stock'], $f['featured'], $f['active'], $img, $id]);
            if ($img && $oldImg) delete_upload((string)$oldImg);
            flash('ok', 'Product updated.');
        } else {
            $pdo->prepare('INSERT INTO products (category_id, name, slug, description, unit, price_retail, price_wholesale, wholesale_min_qty, stock, featured, active, image) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$catId, $name, $slug, $f['description'], $f['unit'], $f['retail'], $f['whole'], $f['min'], $f['stock'], $f['featured'], $f['active'], $img]);
            flash('ok', 'Product added.');
        }
    } catch (RuntimeException $ex) {
        flash('err', $ex->getMessage());
        redirect('admin/products.php' . ($id ? '?edit=' . $id : '?new=1'));
    }
    redirect('admin/products.php');
}
if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    $img = $pdo->prepare('SELECT image FROM products WHERE id = ?'); $img->execute([$id]); $file = $img->fetchColumn();
    try {
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
        if ($file) delete_upload((string)$file);
        flash('ok', 'Product deleted.');
    } catch (PDOException $ex) {
        flash('err', 'This product is part of past orders and cannot be deleted. Untick "Active" to hide it instead.');
    }
    redirect('admin/products.php');
}

// ---------- READ ----------
$editing = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM products WHERE id = ?'); $st->execute([(int)$_GET['edit']]); $editing = $st->fetch() ?: null;
}
$showForm = $editing !== null || isset($_GET['new']);
$d = $editing ?? ['id' => 0, 'category_id' => 0, 'name' => '', 'description' => '', 'unit' => 'piece', 'price_retail' => '', 'price_wholesale' => 0,
                  'wholesale_min_qty' => 10, 'stock' => 0, 'featured' => 0, 'active' => 1, 'image' => null];

admin_head($showForm ? ($editing ? 'Edit product' : 'Add product') : 'Products', 'products');
if ($showForm): ?>
<form method="post" enctype="multipart/form-data" class="form-card stack"><?= csrf_field() ?>
  <input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
  <div class="two">
    <div><label for="name">Product name *</label><input id="name" name="name" required maxlength="150" value="<?= e($d['name']) ?>"></div>
    <div><label for="category_id">Category *</label><select id="category_id" name="category_id" required>
      <?php foreach ($cats as $c): ?><option value="<?= (int)$c['id'] ?>"<?= (int)$d['category_id'] === (int)$c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
  </div>
  <div><label for="description">Description</label><textarea id="description" name="description" maxlength="2000"><?= e($d['description']) ?></textarea></div>
  <div class="two">
    <div><label for="unit">Unit (kg, packet, carton...)</label><input id="unit" name="unit" maxlength="30" value="<?= e($d['unit']) ?>"></div>
    <div><label for="stock">Stock quantity</label><input id="stock" type="number" min="0" name="stock" value="<?= (int)$d['stock'] ?>"></div>
  </div>
  <div class="two">
    <div><label for="price_retail">Retail price (UGX) *</label><input id="price_retail" type="number" min="1" name="price_retail" required value="<?= e((string)$d['price_retail']) ?>"></div>
    <div><label for="price_wholesale">Wholesale price (UGX, 0 = none)</label><input id="price_wholesale" type="number" min="0" name="price_wholesale" value="<?= (int)$d['price_wholesale'] ?>"></div>
  </div>
  <div><label for="wholesale_min_qty">Wholesale minimum quantity</label><input id="wholesale_min_qty" type="number" min="1" name="wholesale_min_qty" value="<?= (int)$d['wholesale_min_qty'] ?>"></div>
  <div><label for="image">Product photo (JPG/PNG/WEBP, max 2MB)</label><input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp">
    <?php if ($d['image']): ?><p><img class="thumb" src="<?= e(product_image($d['image'])) ?>" alt="Current photo"> <span class="meta">Current photo - upload a new one to replace it.</span></p><?php endif; ?></div>
  <p><label><input type="checkbox" name="featured" value="1" <?= $d['featured'] ? 'checked' : '' ?> style="width:auto"> Featured on the homepage</label>
     <label><input type="checkbox" name="active" value="1" <?= $d['active'] ? 'checked' : '' ?> style="width:auto"> Active (visible in the shop)</label></p>
  <p><button class="btn" type="submit">Save product</button> <a class="btn btn-outline" href="<?= e(url('admin/products.php')) ?>">Cancel</a></p>
</form>
<?php else:
    $rows = $pdo->query('SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id ORDER BY c.sort_order, p.name')->fetchAll(); ?>
<p><a class="btn" href="<?= e(url('admin/products.php?new=1')) ?>">+ Add product</a></p>
<div class="table-wrap"><table>
  <thead><tr><th>Photo</th><th>Product</th><th>Category</th><th class="num">Retail</th><th class="num">Wholesale</th><th class="num">Stock</th><th>Status</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><img class="thumb" src="<?= e(product_image($r['image'])) ?>" alt=""></td>
      <td><?= e($r['name']) ?></td><td><?= e($r['category_name']) ?></td>
      <td class="num"><?= number_format((int)$r['price_retail']) ?></td>
      <td class="num"><?= (int)$r['price_wholesale'] ? number_format((int)$r['price_wholesale']) . ' (' . (int)$r['wholesale_min_qty'] . '+)' : '-' ?></td>
      <td class="num"><?= (int)$r['stock'] ?></td><td><span class="status"><?= $r['active'] ? 'active' : 'hidden' ?></span></td>
      <td class="row-actions"><a class="btn btn-sm btn-outline" href="<?= e(url('admin/products.php?edit=' . (int)$r['id'])) ?>">Edit</a>
        <form method="post" data-confirm="Delete <?= e($r['name']) ?>?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Delete</button></form></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
<?php endif; admin_foot();
