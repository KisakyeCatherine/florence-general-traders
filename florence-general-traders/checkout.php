<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$lines = cart_lines();
$errors = [];
$old = ['name' => '', 'phone' => '', 'email' => '', 'address' => '', 'notes' => '', 'payment' => 'cash_on_delivery'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $lines) {
    csrf_check();
    foreach (['name' => 100, 'phone' => 30, 'email' => 120, 'address' => 255, 'notes' => 500, 'payment' => 30] as $k => $max) $old[$k] = post($k, $max);

    if (mb_strlen($old['name']) < 2) $errors[] = 'Please enter your name.';
    if (!preg_match('/^[0-9+\s()-]{7,20}$/', $old['phone'])) $errors[] = 'Please enter a valid phone number.';
    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (mb_strlen($old['address']) < 5) $errors[] = 'Please enter a delivery address.';
    if (!in_array($old['payment'], ['cash_on_delivery', 'mobile_money_test'], true)) $errors[] = 'Choose a payment method.';

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $ref = 'FGT-' . date('ymd') . '-' . random_int(1000, 9999);
            $pdo->prepare('INSERT INTO orders (reference, customer_name, phone, email, address, notes, payment_method, total) VALUES (?,?,?,?,?,?,?,?)')
                ->execute([$ref, $old['name'], $old['phone'], $old['email'] ?: null, $old['address'], $old['notes'] ?: null, $old['payment'], cart_total($lines)]);
            $orderId = (int)$pdo->lastInsertId();
            $item  = $pdo->prepare('INSERT INTO order_items (order_id, product_id, qty, unit_price, price_type) VALUES (?,?,?,?,?)');
            $stock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
            foreach ($lines as $l) {
                $stock->execute([$l['qty'], $l['p']['id'], $l['qty']]);
                if ($stock->rowCount() !== 1) throw new RuntimeException($l['p']['name'] . ' no longer has enough stock.');
                $item->execute([$orderId, $l['p']['id'], $l['qty'], $l['unit'], $l['type']]);
            }
            $pdo->commit();
            unset($_SESSION['cart']);
            $_SESSION['last_order'] = $ref;
            redirect('order-success');
        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $ex->getMessage() . ' Please update your cart.';
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Checkout failed: ' . $ex->getMessage());
            $errors[] = 'Sorry, we could not place your order. Please try again or call us.';
        }
    }
}

$total = cart_total($lines);
$pageTitle = 'Checkout'; $pageDesc = 'Complete your order with ' . SITE_NAME . '.';
$canonical = '/checkout'; $current = 'cart'; $robots = 'noindex,nofollow';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div class="wrap"><h1>Checkout</h1></div></div>
<section class="section"><div class="wrap">
<?php if (!$lines): ?>
  <p>Your cart is empty.</p><a class="btn" href="<?= e(url('shop')) ?>">Go to the shop</a>
<?php else: ?>
  <?php foreach ($errors as $er): ?><div class="alert alert-err"><?= e($er) ?></div><?php endforeach; ?>
  <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr))">
    <form method="post" class="form-card stack" action="<?= e(url('checkout')) ?>">
      <?= csrf_field() ?>
      <div><label for="name">Full name *</label><input id="name" name="name" required maxlength="100" value="<?= e($old['name']) ?>"></div>
      <div class="two">
        <div><label for="phone">Phone *</label><input id="phone" name="phone" required maxlength="30" value="<?= e($old['phone']) ?>"></div>
        <div><label for="email">Email</label><input id="email" type="email" name="email" maxlength="120" value="<?= e($old['email']) ?>"></div>
      </div>
      <div><label for="address">Delivery address *</label><input id="address" name="address" required maxlength="255" value="<?= e($old['address']) ?>"></div>
      <div><label for="notes">Notes</label><textarea id="notes" name="notes" maxlength="500"><?= e($old['notes']) ?></textarea></div>
      <div><label for="payment">Payment method</label>
        <select id="payment" name="payment">
          <option value="cash_on_delivery"<?= $old['payment'] === 'cash_on_delivery' ? ' selected' : '' ?>>Cash on delivery / pickup</option>
          <option value="mobile_money_test"<?= $old['payment'] === 'mobile_money_test' ? ' selected' : '' ?>>Mobile money (TEST MODE - no real payment)</option>
        </select>
        <p class="meta">Mobile money is in test mode: no money is taken. We confirm your order by phone.</p></div>
      <button class="btn" type="submit">Place order</button>
    </form>
    <aside class="form-card">
      <h2>Order summary</h2>
      <ul class="plain">
        <?php foreach ($lines as $l): ?>
          <li><?= (int)$l['qty'] ?> × <?= e($l['p']['name']) ?> <span class="muted">(<?= e($l['type']) ?>)</span> <strong style="float:right"><?= e(money($l['line'])) ?></strong></li>
        <?php endforeach; ?>
      </ul>
      <hr><p class="price">Total: <?= e(money($total)) ?></p>
    </aside>
  </div>
<?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
