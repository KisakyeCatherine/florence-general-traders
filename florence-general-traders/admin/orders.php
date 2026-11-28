<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
require_admin();
$pdo = db();
$statuses = ['pending', 'confirmed', 'delivered', 'cancelled'];

$action = admin_action();
if ($action === 'status') {
    $id = (int)($_POST['id'] ?? 0); $new = post('status', 20);
    if (in_array($new, $statuses, true)) {
        $cur = $pdo->prepare('SELECT status FROM orders WHERE id = ?'); $cur->execute([$id]); $old = $cur->fetchColumn();
        $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$new, $id]);
        // Cancelling an order puts the stock back (once)
        if ($new === 'cancelled' && $old && $old !== 'cancelled') {
            $pdo->prepare('UPDATE products p JOIN order_items i ON i.product_id = p.id SET p.stock = p.stock + i.qty WHERE i.order_id = ?')->execute([$id]);
        }
        flash('ok', 'Order status updated.');
    }
    redirect('admin/orders.php?view=' . $id);
}
if ($action === 'delete') {
    $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]); // order_items cascade
    flash('ok', 'Order deleted.'); redirect('admin/orders.php');
}

if (isset($_GET['view'])) {
    $st = $pdo->prepare('SELECT * FROM orders WHERE id = ?'); $st->execute([(int)$_GET['view']]); $o = $st->fetch();
    if ($o) {
        $it = $pdo->prepare('SELECT i.*, p.name FROM order_items i JOIN products p ON p.id = i.product_id WHERE i.order_id = ?');
        $it->execute([$o['id']]); $items = $it->fetchAll();
        admin_head('Order ' . $o['reference'], 'orders'); ?>
<div class="form-card">
  <p><strong><?= e($o['customer_name']) ?></strong> · <?= e($o['phone']) ?><?= $o['email'] ? ' · ' . e($o['email']) : '' ?><br>
     <?= e($o['address']) ?><?= $o['notes'] ? '<br><em>Notes: ' . e($o['notes']) . '</em>' : '' ?><br>
     Payment: <?= e(str_replace('_', ' ', $o['payment_method'])) ?> · Placed <?= e(date('j M Y H:i', strtotime($o['created_at']))) ?></p>
  <div class="table-wrap"><table><thead><tr><th>Product</th><th class="num">Qty</th><th>Price type</th><th class="num">Unit</th><th class="num">Line</th></tr></thead><tbody>
  <?php foreach ($items as $i): ?><tr><td><?= e($i['name']) ?></td><td class="num"><?= (int)$i['qty'] ?></td><td><?= e($i['price_type']) ?></td>
    <td class="num"><?= number_format((int)$i['unit_price']) ?></td><td class="num"><?= number_format((int)$i['unit_price'] * (int)$i['qty']) ?></td></tr><?php endforeach; ?>
  </tbody><tfoot><tr><th colspan="4" class="num">Total</th><th class="num"><?= e(money((int)$o['total'])) ?></th></tr></tfoot></table></div>
  <form method="post" class="two" style="margin-top:1rem"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
    <select name="status" aria-label="Order status"><?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>"<?= $o['status'] === $s ? ' selected' : '' ?>><?= e(ucfirst($s)) ?></option><?php endforeach; ?></select>
    <button class="btn" type="submit">Update status</button></form>
  <p><a href="<?= e(url('admin/orders.php')) ?>">← All orders</a></p>
</div>
<?php   admin_foot(); exit;
    }
}

$rows = $pdo->query('SELECT o.*, (SELECT COUNT(*) FROM order_items i WHERE i.order_id = o.id) AS items FROM orders o ORDER BY o.created_at DESC LIMIT 200')->fetchAll();
admin_head('Orders', 'orders'); ?>
<div class="table-wrap"><table><thead><tr><th>Reference</th><th>Customer</th><th>Phone</th><th class="num">Total</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td><?= e($r['reference']) ?></td><td><?= e($r['customer_name']) ?></td><td><?= e($r['phone']) ?></td><td class="num"><?= e(money((int)$r['total'])) ?></td>
    <td><span class="status"><?= e($r['status']) ?></span></td><td><?= e(date('j M Y', strtotime($r['created_at']))) ?></td>
    <td class="row-actions"><a class="btn btn-sm btn-outline" href="<?= e(url('admin/orders.php?view=' . (int)$r['id'])) ?>">View</a>
      <form method="post" data-confirm="Delete this order permanently?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Delete</button></form></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7">No orders yet.</td></tr><?php endif; ?></tbody></table></div>
<?php admin_foot();
