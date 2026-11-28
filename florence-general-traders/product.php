<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/product_card.php';

$st = db()->prepare('SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p
                     JOIN categories c ON c.id = p.category_id WHERE p.slug = ? AND p.active = 1');
$st->execute([(string)($_GET['slug'] ?? '')]);
$p = $st->fetch();
if (!$p) {
    http_response_code(404);
    $pageTitle = 'Product not found'; $robots = 'noindex,follow'; $canonical = '/shop';
    require __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="wrap"><h1>Product not found</h1><p><a href="' . e(url('shop')) . '">Back to the shop</a></p></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$rel = db()->prepare('SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id
                      WHERE p.category_id = ? AND p.id <> ? AND p.active = 1 ORDER BY RAND() LIMIT 4');
$rel->execute([$p['category_id'], $p['id']]);
$related = $rel->fetchAll();

$pageTitle = $p['name'] . ' - Buy Retail or Wholesale';
$pageDesc  = excerpt($p['description'] ?: $p['name'], 120) . ' Retail ' . money((int)$p['price_retail']) . ' per ' . $p['unit'] . '.';
$canonical = '/product/' . $p['slug'];
$current   = 'shop';
require __DIR__ . '/includes/header.php';
?>
<section class="section"><div class="wrap">
  <p class="crumbs"><a href="<?= e(url()) ?>">Home</a> › <a href="<?= e(url('shop')) ?>">Shop</a> › <a href="<?= e(url('category/' . $p['category_slug'])) ?>"><?= e($p['category_name']) ?></a> › <?= e($p['name']) ?></p>
  <div class="product-view">
    <img src="<?= e(product_image($p['image'])) ?>" alt="<?= e($p['name']) ?>" width="600" height="450">
    <div>
      <h1><?= e($p['name']) ?></h1>
      <p><?= nl2br(e($p['description'] ?? '')) ?></p>
      <div class="price-box">
        <div class="price"><?= e(money((int)$p['price_retail'])) ?> <small>retail / <?= e($p['unit']) ?></small></div>
        <?php if ((int)$p['price_wholesale'] > 0): ?>
          <div class="price"><?= e(money((int)$p['price_wholesale'])) ?> <small>wholesale / <?= e($p['unit']) ?> when you buy <?= (int)$p['wholesale_min_qty'] ?>+</small></div>
        <?php endif; ?>
        <p class="meta">Stock: <?= (int)$p['stock'] > 0 ? (int)$p['stock'] . ' available' : 'Out of stock' ?></p>
      </div>
      <?php if ((int)$p['stock'] > 0): ?>
      <form method="post" action="<?= e(url('cart')) ?>" class="stack">
        <?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
        <div><label for="qty">Quantity</label>
          <input class="qty" id="qty" type="number" name="qty" value="1" min="1" max="<?= (int)$p['stock'] ?>"
                 data-retail="<?= (int)$p['price_retail'] ?>" data-wholesale="<?= (int)$p['price_wholesale'] ?>" data-min="<?= (int)$p['wholesale_min_qty'] ?>">
          <p class="meta" id="live-price" aria-live="polite"></p></div>
        <div><button class="btn" type="submit">Add to cart</button>
        <a class="btn btn-outline" href="<?= e(url('wholesale')) ?>">Bulk quote</a></div>
      </form>
      <?php endif; ?>
    </div>
  </div>
</div></section>
<?php if ($related): ?>
<section class="section alt"><div class="wrap">
  <h2>You may also like</h2>
  <div class="grid cards"><?php foreach ($related as $r) echo product_card($r); ?></div>
</div></section>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
