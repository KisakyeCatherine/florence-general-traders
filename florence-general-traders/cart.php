<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = post('action', 10);
    $id  = (int)($_POST['product_id'] ?? 0);
    $qty = max(1, min(100000, (int)($_POST['qty'] ?? 1)));

    if ($action === 'add' && $id > 0) {
        $st = db()->prepare('SELECT id, name, stock FROM products WHERE id = ? AND active = 1');
        $st->execute([$id]);
        if ($p = $st->fetch()) {
            $new = min(((int)($_SESSION['cart'][$id] ?? 0)) + $qty, (int)$p['stock']);
            if ($new > 0) { $_SESSION['cart'][$id] = $new; flash('ok', $p['name'] . ' added to your cart.'); }
            else flash('err', $p['name'] . ' is out of stock.');
        }
    } elseif ($action === 'update') {
        foreach ((array)($_POST['qty_map'] ?? []) as $pid => $n) {
            $pid = (int)$pid; $n = (int)$n;
            if ($n <= 0) unset($_SESSION['cart'][$pid]); else $_SESSION['cart'][$pid] = min($n, 100000);
        }
        flash('ok', 'Cart updated.');
    } elseif ($action === 'remove') {
        unset($_SESSION['cart'][$id]);
        flash('ok', 'Item removed.');
    } elseif ($action === 'clear') {
        unset($_SESSION['cart']);
    }
    redirect($action === 'add' ? 'cart' : 'cart');
}

$lines = cart_lines();
$total = cart_total($lines);
$pageTitle = 'Your Cart'; $pageDesc = 'Review the items in your ' . SITE_NAME . ' cart before checkout.';
$canonical = '/cart'; $current = 'cart'; $robots = 'noindex,follow';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div class="wrap"><h1>Your cart</h1><p>Wholesale prices apply automatically at each product's bulk quantity.</p></div></div>
<section class="section"><div class="wrap">
<?php if (!$lines): ?>
  <p>Your cart is empty.</p><a class="btn" href="<?= e(url('shop')) ?>">Start shopping</a>
<?php else: ?>
  <form method="post" action="<?= e(url('cart')) ?>">
    <?= csrf_field() ?><input type="hidden" name="action" value="update">
    <div class="table-wrap"><table>
      <thead><tr><th>Product</th><th class="num">Unit price</th><th>Qty</th><th class="num">Line total</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($lines as $l): $p = $l['p']; ?>
        <tr>
          <td><a href="<?= e(url('product/' . $p['slug'])) ?>"><?= e($p['name']) ?></a><br>
              <span class="tag"><?= $l['type'] === 'wholesale' ? 'Wholesale price' : 'Retail price' ?></span></td>
          <td class="num"><?= e(money($l['unit'])) ?></td>
          <td><input class="qty" type="number" min="0" max="<?= (int)$p['stock'] ?>" name="qty_map[<?= (int)$p['id'] ?>]" value="<?= (int)$l['qty'] ?>" aria-label="Quantity for <?= e($p['name']) ?>"></td>
          <td class="num"><?= e(money($l['line'])) ?></td>
          <td><button class="btn btn-sm btn-danger" type="submit" form="rm-<?= (int)$p['id'] ?>">Remove</button></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><th colspan="3" class="num">Total</th><th class="num"><?= e(money($total)) ?></th><th></th></tr></tfoot>
    </table></div>
    <p style="margin-top:1rem"><button class="btn btn-outline" type="submit">Update cart</button>
       <a class="btn" href="<?= e(url('checkout')) ?>">Proceed to checkout</a></p>
  </form>
  <?php foreach ($lines as $l): ?>
    <form id="rm-<?= (int)$l['p']['id'] ?>" method="post" action="<?= e(url('cart')) ?>"><?= csrf_field() ?>
      <input type="hidden" name="action" value="remove"><input type="hidden" name="product_id" value="<?= (int)$l['p']['id'] ?>"></form>
  <?php endforeach; ?>
<?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
