<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$st = db()->prepare('SELECT * FROM posts WHERE slug = ? AND published = 1');
$st->execute([(string)($_GET['slug'] ?? '')]);
$po = $st->fetch();
if (!$po) {
    http_response_code(404);
    $pageTitle = 'Article not found'; $robots = 'noindex,follow'; $canonical = '/blog'; $current = 'blog';
    require __DIR__ . '/includes/header.php';
    echo '<section class="section"><div class="wrap"><h1>Article not found</h1><p><a href="' . e(url('blog')) . '">Back to the blog</a></p></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}
$pageTitle = $po['title']; $pageDesc = excerpt($po['excerpt'], 155);
$canonical = '/blog/' . $po['slug']; $current = 'blog';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div class="wrap article">
  <p class="crumbs"><a href="<?= e(url('blog')) ?>">Blog</a> › <?= e(date('j F Y', strtotime($po['created_at']))) ?></p>
  <h1><?= e($po['title']) ?></h1>
</div></div>
<section class="section"><div class="wrap article">
  <?= render_body($po['body']) ?>
  <p><a class="btn" href="<?= e(url('wholesale')) ?>">Request a wholesale quote</a> <a class="btn btn-outline" href="<?= e(url('shop')) ?>">Browse the shop</a></p>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
