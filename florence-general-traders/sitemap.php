<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
header('Content-Type: application/xml; charset=utf-8');

$urls = [['/', null], ['/shop', null], ['/wholesale', null], ['/about', null], ['/blog', null], ['/contact', null]];
foreach (db()->query('SELECT slug FROM categories')->fetchAll() as $r) $urls[] = ['/category/' . $r['slug'], null];
foreach (db()->query('SELECT slug, created_at FROM products WHERE active = 1')->fetchAll() as $r) $urls[] = ['/product/' . $r['slug'], $r['created_at']];
foreach (db()->query('SELECT slug, created_at FROM posts WHERE published = 1')->fetchAll() as $r) $urls[] = ['/blog/' . $r['slug'], $r['created_at']];

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as [$path, $mod]) {
    echo '  <url><loc>' . htmlspecialchars(SITE_URL . ($path === '/' ? '/' : $path), ENT_XML1) . '</loc>'
       . ($mod ? '<lastmod>' . date('Y-m-d', strtotime($mod)) . '</lastmod>' : '') . '</url>' . "\n";
}
echo '</urlset>' . "\n";
