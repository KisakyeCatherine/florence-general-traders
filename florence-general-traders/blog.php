<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$posts = db()->query('SELECT title, slug, excerpt, created_at FROM posts WHERE published = 1 ORDER BY created_at DESC')->fetchAll();
$pageTitle = 'Blog & News'; $pageDesc = 'Buying guides, price tips and news from ' . SITE_NAME . ' for households, shops and businesses.';
$canonical = '/blog'; $current = 'blog';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div class="wrap"><h1>Blog &amp; news</h1><p>Buying guides and updates from <?= e(SITE_NAME) ?>.</p></div></div>
<section class="section"><div class="wrap"><div class="grid cards">
  <?php foreach ($posts as $po): ?>
    <article class="card"><div class="body">
      <span class="meta"><?= e(date('j M Y', strtotime($po['created_at']))) ?></span>
      <h2 style="font-size:1.15rem"><a href="<?= e(url('blog/' . $po['slug'])) ?>"><?= e($po['title']) ?></a></h2>
      <p><?= e($po['excerpt']) ?></p><a href="<?= e(url('blog/' . $po['slug'])) ?>">Read more →</a>
    </div></article>
  <?php endforeach; ?>
  <?php if (!$posts): ?><p>No articles yet.</p><?php endif; ?>
</div></div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
