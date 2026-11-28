<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/product_card.php';

$pageTitle = SITE_NAME;
$pageDesc  = 'Shop everyday foodstuffs, household and personal care goods at retail prices, or request wholesale quotes for shops, schools and businesses in ' . BIZ_CITY . '.';
$canonical = '/';
$current   = 'home';

ensure_hero_slides();
$slides = db()->query('SELECT * FROM hero_slides WHERE active = 1 ORDER BY display_order, id')->fetchAll();
$cats = db()->query('SELECT c.*, COUNT(p.id) AS n FROM categories c
                     LEFT JOIN products p ON p.category_id = c.id AND p.active = 1
                     GROUP BY c.id ORDER BY c.sort_order')->fetchAll();
$featured = db()->query('SELECT p.*, c.name AS category_name FROM products p
                         JOIN categories c ON c.id = p.category_id
                         WHERE p.active = 1 AND p.featured = 1 ORDER BY p.created_at DESC LIMIT 8')->fetchAll();
$posts = db()->query('SELECT title, slug, excerpt, created_at FROM posts WHERE published = 1 ORDER BY created_at DESC LIMIT 3')->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<?php if ($slides): ?>
<section class="hero-slider" data-hero-slider aria-label="Featured products and services" aria-roledescription="carousel">
  <div class="hero-slider__slides">
    <?php foreach ($slides as $index => $slide): ?>
      <article class="hero-slide<?= $index === 0 ? ' is-active' : '' ?>" data-hero-slide data-image-loaded="<?= $index === 0 ? 'true' : 'false' ?>" aria-hidden="<?= $index === 0 ? 'false' : 'true' ?>">
        <div class="hero-slide__image" role="img" aria-label="<?= e($slide['image_alt'] ?: $slide['title']) ?>"
             data-hero-image="<?= e(slider_image_url($slide['image_filename'])) ?>"
             <?= $index === 0 ? 'style="background-image:url(\'' . e(slider_image_url($slide['image_filename'])) . '\')"' : '' ?>></div>
        <div class="wrap hero-slide__content">
          <div class="hero-slide__copy">
            <p class="hero-slide__eyebrow"><?= e(SITE_NAME) ?> <span>·</span> Retail &amp; Wholesale</p>
            <h1><?= e($slide['title']) ?></h1>
            <p class="hero-slide__description"><?= e($slide['description']) ?></p>
            <div class="hero-slide__actions">
              <a class="hero-slide__button hero-slide__button--primary" href="<?= e(slider_button_url($slide['button_link'])) ?>"><?= e($slide['button_text']) ?></a>
              <?php if ($slide['secondary_button_text'] !== ''): ?>
                <a class="hero-slide__button hero-slide__button--secondary" href="<?= e(slider_button_url($slide['secondary_button_link'])) ?>"><?= e($slide['secondary_button_text']) ?></a>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?php if (count($slides) > 1): ?>
    <div class="hero-slider__controls">
      <button class="hero-slider__arrow hero-slider__arrow--prev" type="button" data-hero-prev aria-label="Previous slide">
        <span aria-hidden="true">←</span>
      </button>
      <div class="hero-slider__dots" role="group" aria-label="Choose a slide">
        <?php foreach ($slides as $index => $slide): ?>
          <button class="hero-slider__dot<?= $index === 0 ? ' is-active' : '' ?>" type="button" data-hero-dot="<?= $index ?>"
                  aria-label="Show slide <?= $index + 1 ?>: <?= e($slide['title']) ?>" aria-current="<?= $index === 0 ? 'true' : 'false' ?>"></button>
        <?php endforeach; ?>
      </div>
      <button class="hero-slider__arrow hero-slider__arrow--next" type="button" data-hero-next aria-label="Next slide">
        <span aria-hidden="true">→</span>
      </button>
    </div>
  <?php endif; ?>
</section>
<?php endif; ?>

<section class="section"><div class="wrap">
  <div class="section-head"><h2>Shop by category</h2><a href="<?= e(url('shop')) ?>">View all products →</a></div>
  <div class="grid cards">
    <?php foreach ($cats as $c): ?>
      <a class="card cat-tile" href="<?= e(url('category/' . $c['slug'])) ?>">
        <h3><?= e($c['name']) ?></h3><p class="meta"><?= e($c['description'] ?? '') ?></p>
        <span class="tag"><?= (int)$c['n'] ?> products</span>
      </a>
    <?php endforeach; ?>
  </div>
</div></section>

<section class="section alt"><div class="wrap">
  <div class="section-head"><h2>Featured products</h2><a href="<?= e(url('shop')) ?>">See the full shop →</a></div>
  <div class="grid cards"><?php foreach ($featured as $p) echo product_card($p); ?></div>
</div></section>

<section class="cta-band"><div class="wrap">
  <div><h2>Buying for a shop, school or restaurant?</h2><p>Tell us what you need and we will send a wholesale quotation.</p></div>
  <a class="btn" href="<?= e(url('wholesale')) ?>">Request a quote</a>
</div></section>

<section class="section"><div class="wrap">
  <div class="section-head"><h2>From our blog</h2><a href="<?= e(url('blog')) ?>">All articles →</a></div>
  <div class="grid cards">
    <?php foreach ($posts as $po): ?>
      <article class="card"><div class="body">
        <span class="meta"><?= e(date('j M Y', strtotime($po['created_at']))) ?></span>
        <h3><a href="<?= e(url('blog/' . $po['slug'])) ?>"><?= e($po['title']) ?></a></h3>
        <p><?= e($po['excerpt']) ?></p>
      </div></article>
    <?php endforeach; ?>
  </div>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
