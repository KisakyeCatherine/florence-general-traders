<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
http_response_code(404);
$pageTitle = 'Page not found'; $pageDesc = 'The page you are looking for could not be found.';
$canonical = '/404'; $robots = 'noindex,follow';
require __DIR__ . '/includes/header.php';
?>
<section class="section"><div class="wrap article center">
  <h1>Page not found</h1><p>Sorry, we could not find that page.</p>
  <a class="btn" href="<?= e(url()) ?>">Go home</a> <a class="btn btn-outline" href="<?= e(url('shop')) ?>">Visit the shop</a>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
