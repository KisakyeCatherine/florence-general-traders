<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';
// Pages set: $pageTitle (unique), $pageDesc (unique, <=160 chars), $canonical (path), $robots (optional)
$pageTitle = $pageTitle ?? SITE_NAME;
$pageDesc  = $pageDesc  ?? (SITE_NAME . ' - retail and wholesale general goods.');
$canonical = $canonical ?? ($_SERVER['REQUEST_URI'] ?? '/');
$robots    = $robots    ?? 'index,follow';
$current   = $current   ?? '';
$fullTitle = $pageTitle === SITE_NAME ? SITE_NAME . ' | ' . SITE_TAGLINE : $pageTitle . ' | ' . SITE_NAME;
$nav = [
    'home' => ['Home', ''], 'shop' => ['Shop', 'shop'], 'wholesale' => ['Wholesale', 'wholesale'],
    'about' => ['About', 'about'], 'blog' => ['Blog', 'blog'], 'contact' => ['Contact', 'contact'],
];
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($fullTitle) ?></title>
<meta name="description" content="<?= e($pageDesc) ?>">
<meta name="robots" content="<?= e($robots) ?>">
<link rel="canonical" href="<?= e(SITE_URL . $canonical) ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($fullTitle) ?>">
<meta property="og:description" content="<?= e($pageDesc) ?>">
<meta property="og:url" content="<?= e(SITE_URL . $canonical) ?>">
<meta property="og:site_name" content="<?= e(SITE_NAME) ?>">
<meta name="theme-color" content="#14632f">
<link rel="icon" type="image/svg+xml" href="<?= e(url('assets/img/logo.svg')) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/style.css?v=' . filemtime(__DIR__ . '/../assets/css/style.css'))) ?>">
<script type="application/ld+json">
<?= json_encode([
    '@context' => 'https://schema.org', '@type' => 'Store', 'name' => SITE_NAME,
    'description' => SITE_TAGLINE, 'url' => SITE_URL, 'telephone' => BIZ_PHONE, 'email' => BIZ_EMAIL,
    'address' => ['@type' => 'PostalAddress', 'streetAddress' => BIZ_ADDRESS, 'addressLocality' => BIZ_CITY, 'addressCountry' => 'UG'],
    'openingHours' => BIZ_HOURS,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>
</script>
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<div class="topbar"><div class="wrap">
  <span>📞 <a href="tel:<?= e(preg_replace('/\s+/', '', BIZ_PHONE) ?? '') ?>"><?= e(BIZ_PHONE) ?></a></span>
  <span class="hide-sm">🕗 <?= e(BIZ_HOURS) ?></span>
  <span>✉ <a href="mailto:<?= e(BIZ_EMAIL) ?>"><?= e(BIZ_EMAIL) ?></a></span>
</div></div>
<header class="site-header"><div class="wrap nav-row">
  <a class="brand" href="<?= e(url()) ?>"><img src="<?= e(url('assets/img/logo.svg')) ?>" width="44" height="44" alt="<?= e(SITE_NAME) ?> logo">
    <span><strong><?= e(SITE_NAME) ?></strong><small><?= e(SITE_TAGLINE) ?></small></span></a>
  <button class="nav-toggle" aria-label="Menu" aria-expanded="false" aria-controls="menu">☰</button>
  <nav id="menu" class="menu" aria-label="Main">
    <?php foreach ($nav as $key => [$label, $path]): ?>
      <a href="<?= e(url($path)) ?>"<?= $current === $key ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
    <a class="cart-link<?= $current === 'cart' ? ' active' : '' ?>" href="<?= e(url('cart')) ?>">🛒 Cart <span class="badge"><?= cart_count() ?></span></a>
  </nav>
</div></header>
<main id="main">
<?php $flashHtml = flash_render(); if ($flashHtml !== '') echo '<div class="wrap">' . $flashHtml . '</div>'; ?>
