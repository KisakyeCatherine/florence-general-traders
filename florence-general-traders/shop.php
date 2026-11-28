<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/product_card.php';

$catSlug = (string)($_GET['cat'] ?? '');
$q       = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60);

$cats = db()->query('SELECT * FROM categories ORDER BY sort_order')->fetchAll();
$activeCat = null;
foreach ($cats as $c) if ($c['slug'] === $catSlug) $activeCat = $c;

$sql = 'SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id WHERE p.active = 1';
$args = [];
if ($activeCat) { $sql .= ' AND p.category_id = ?'; $args[] = $activeCat['id']; }
if ($q !== '')  { $sql .= ' AND (p.name LIKE ? OR p.description LIKE ?)'; $args[] = "%$q%"; $args[] = "%$q%"; }
$sql .= ' ORDER BY c.sort_order, p.name';
$st = db()->prepare($sql);
$st->execute($args);
$products = $st->fetchAll();

$pageTitle = $activeCat ? $activeCat['name'] . ' - Retail & Wholesale' : 'Shop Retail & Wholesale Goods';
$pageDesc  = $activeCat
    ? 'Buy ' . strtolower($activeCat['name']) . ' at retail or wholesale prices from ' . SITE_NAME . ' in ' . BIZ_CITY . '.'
    : 'Browse foodstuffs, beverages, household, personal care and stationery products. Retail prices with automatic wholesale discounts on bulk orders.';
$canonical = $activeCat ? '/category/' . $activeCat['slug'] : '/shop';
$current   = 'shop';
if ($q !== '') $robots = 'noindex,follow';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div class="wrap">
  <h1><?= $activeCat ? e($activeCat['name']) : 'Shop' ?></h1>
  <p><?= $activeCat ? e($activeCat['description'] ?? '') : 'Retail prices, with wholesale prices applied automatically when you reach the bulk quantity.' ?></p>
</div></div>
<section class="section"><div class="wrap">
  <div class="filters">
    <a class="pill<?= !$activeCat ? ' active' : '' ?>" href="<?= e(url('shop')) ?>">All</a>
    <?php foreach ($cats as $c): ?>
      <a class="pill<?= $activeCat && $activeCat['id'] === $c['id'] ? ' active' : '' ?>" href="<?= e(url('category/' . $c['slug'])) ?>"><?= e($c['name']) ?></a>
    <?php endforeach; ?>
  </div>
  <form method="get" action="<?= e(url('shop')) ?>" class="two" style="grid-template-columns:1fr auto;margin-bottom:1.2rem">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search products..." aria-label="Search products">
    <button class="btn" type="submit">Search</button>
  </form>
  <?php if (!$products): ?>
    <p>No products found. <a href="<?= e(url('shop')) ?>">View all products</a>.</p>
  <?php else: ?>
    <div class="grid cards"><?php foreach ($products as $p) echo product_card($p); ?></div>
  <?php endif; ?>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
