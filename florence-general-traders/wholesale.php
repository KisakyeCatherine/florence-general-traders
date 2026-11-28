<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$errors = [];
$old = ['business' => '', 'contact' => '', 'phone' => '', 'email' => '', 'items' => '', 'frequency' => 'one_off', 'area' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (post('website') !== '') { redirect('wholesale'); } // honeypot: bots fill this hidden field
    foreach (['business' => 120, 'contact' => 100, 'phone' => 30, 'email' => 120, 'items' => 3000, 'frequency' => 10, 'area' => 150] as $k => $max) $old[$k] = post($k, $max);

    if (mb_strlen($old['business']) < 2) $errors[] = 'Please enter your business or institution name.';
    if (mb_strlen($old['contact']) < 2)  $errors[] = 'Please enter a contact person.';
    if (!preg_match('/^[0-9+\s()-]{7,20}$/', $old['phone'])) $errors[] = 'Please enter a valid phone number.';
    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (mb_strlen($old['items']) < 10) $errors[] = 'Please list the items and quantities you need.';
    if (!in_array($old['frequency'], ['one_off', 'weekly', 'monthly'], true)) $errors[] = 'Choose how often you buy.';
    if (($_SESSION['last_form'] ?? 0) > time() - 15) $errors[] = 'Please wait a few seconds before submitting again.';

    if (!$errors) {
        db()->prepare('INSERT INTO quotes (business_name, contact_name, phone, email, items_needed, frequency, delivery_area) VALUES (?,?,?,?,?,?,?)')
            ->execute([$old['business'], $old['contact'], $old['phone'], $old['email'] ?: null, $old['items'], $old['frequency'], $old['area'] ?: null]);
        $_SESSION['last_form'] = time();
        flash('ok', 'Thank you! We received your quote request and will contact you soon.');
        redirect('wholesale');
    }
}

$deals = db()->query('SELECT p.name, p.slug, p.unit, p.price_retail, p.price_wholesale, p.wholesale_min_qty, c.name AS category_name
                      FROM products p JOIN categories c ON c.id = p.category_id
                      WHERE p.active = 1 AND p.price_wholesale > 0
                      ORDER BY c.sort_order, p.name')->fetchAll();

$pageTitle = 'Wholesale General Goods & Bulk Quotes';
$pageDesc  = 'Buy wholesale general goods in ' . BIZ_CITY . '. See bulk prices and request a quotation for your shop, school, restaurant or institution.';
$canonical = '/wholesale'; $current = 'wholesale';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div class="wrap"><h1>Wholesale for shops, schools &amp; businesses</h1><p>Better prices when you buy in bulk, with delivery and regular supply options.</p></div></div>
<section class="section"><div class="wrap">
  <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr))">
    <div>
      <h2>Wholesale price list</h2>
      <div class="table-wrap"><table>
        <thead><tr><th>Product</th><th class="num">Retail</th><th class="num">Wholesale</th><th class="num">Min qty</th></tr></thead>
        <tbody>
        <?php foreach ($deals as $d): ?>
          <tr><td><a href="<?= e(url('product/' . $d['slug'])) ?>"><?= e($d['name']) ?></a><br><span class="meta"><?= e($d['category_name']) ?> · per <?= e($d['unit']) ?></span></td>
              <td class="num"><?= e(money((int)$d['price_retail'])) ?></td>
              <td class="num"><strong><?= e(money((int)$d['price_wholesale'])) ?></strong></td>
              <td class="num"><?= (int)$d['wholesale_min_qty'] ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <p class="meta">Prices are indicative and may change. Request a quote for large or regular orders.</p>
    </div>
    <form method="post" class="form-card stack" action="<?= e(url('wholesale')) ?>">
      <h2>Request a quotation</h2>
      <?php foreach ($errors as $er): ?><div class="alert alert-err"><?= e($er) ?></div><?php endforeach; ?>
      <?= csrf_field() ?>
      <div class="hp" aria-hidden="true"><label>Leave blank<input name="website" tabindex="-1" autocomplete="off"></label></div>
      <div><label for="business">Business / institution *</label><input id="business" name="business" required maxlength="120" value="<?= e($old['business']) ?>"></div>
      <div class="two">
        <div><label for="contact">Contact person *</label><input id="contact" name="contact" required maxlength="100" value="<?= e($old['contact']) ?>"></div>
        <div><label for="phone">Phone *</label><input id="phone" name="phone" required maxlength="30" value="<?= e($old['phone']) ?>"></div>
      </div>
      <div><label for="email">Email</label><input id="email" type="email" name="email" maxlength="120" value="<?= e($old['email']) ?>"></div>
      <div><label for="items">Items and quantities needed *</label><textarea id="items" name="items" required maxlength="3000" placeholder="e.g. 20 sacks of rice (50kg), 30 jerrycans of cooking oil"><?= e($old['items']) ?></textarea></div>
      <div class="two">
        <div><label for="frequency">How often?</label><select id="frequency" name="frequency">
          <option value="one_off"<?= $old['frequency'] === 'one_off' ? ' selected' : '' ?>>One-off</option>
          <option value="weekly"<?= $old['frequency'] === 'weekly' ? ' selected' : '' ?>>Weekly</option>
          <option value="monthly"<?= $old['frequency'] === 'monthly' ? ' selected' : '' ?>>Monthly</option></select></div>
        <div><label for="area">Delivery area</label><input id="area" name="area" maxlength="150" value="<?= e($old['area']) ?>"></div>
      </div>
      <button class="btn" type="submit">Send quote request</button>
    </form>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
