<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
if (!headers_sent()) header('X-Robots-Tag: noindex, nofollow');

function admin_head(string $title, string $active = ''): void
{
    $items = ['index' => 'Dashboard', 'products' => 'Products', 'categories' => 'Categories', 'orders' => 'Orders',
              'quotes' => 'Wholesale quotes', 'messages' => 'Messages', 'posts' => 'Blog posts', 'slider' => 'Hero Slider', 'security' => 'Account & 2FA'];
    $flash = flash_render();
    ?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e($title) ?> | Admin - <?= e(SITE_NAME) ?></title>
<link rel="stylesheet" href="<?= e(url('assets/css/style.css?v=' . filemtime(__DIR__ . '/../assets/css/style.css'))) ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/admin.css?v=' . filemtime(__DIR__ . '/../assets/css/admin.css'))) ?>">
<script src="<?= e(url('assets/js/main.js?v=' . filemtime(__DIR__ . '/../assets/js/main.js'))) ?>" defer></script></head>
<body class="admin">
<header class="admin-bar"><div class="wrap">
  <strong><?= e(SITE_NAME) ?> - Admin</strong>
  <span><a href="<?= e(url()) ?>" target="_blank" rel="noopener">View site</a> · <?= e($_SESSION['admin_name'] ?? '') ?> ·
    <a href="<?= e(url('admin/logout.php')) ?>">Log out</a></span>
</div></header>
<div class="wrap admin-layout">
  <nav class="admin-nav" aria-label="Admin">
    <?php foreach ($items as $k => $label): ?>
      <a href="<?= e(url('admin/' . ($k === 'index' ? '' : $k . '.php'))) ?>"<?= $active === $k ? ' class="active"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <section class="admin-main">
    <h1><?= e($title) ?></h1>
    <?= $flash ?>
<?php
}

function admin_foot(): void { echo "  </section>\n</div>\n</body></html>"; }

/** POST handler wrapper: verifies CSRF and returns the posted action name. */
function admin_action(): string
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return '';
    csrf_check();
    return post('action', 20);
}
