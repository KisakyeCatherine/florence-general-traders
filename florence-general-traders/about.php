<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'About Us';
$pageDesc  = 'Learn about ' . SITE_NAME . ', a local general trading business serving households, shops, schools and institutions with retail and wholesale goods.';
$canonical = '/about';
$current   = 'about';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div class="wrap"><h1>About <?= e(SITE_NAME) ?></h1><p>Retail and wholesale general goods you can rely on.</p></div></div>
<section class="section"><div class="wrap article">
  <!-- TODO: replace this text with the client's real story, owner name, year started and photos -->
  <h2>Who we are</h2>
  <p><?= e(SITE_NAME) ?> is a general trading business based in <?= e(BIZ_CITY) ?>. We stock everyday foodstuffs, household items, personal care products and stationery, and we serve both individual shoppers and businesses buying in bulk.</p>
  <h2>What we do</h2>
  <p>Retail customers can walk in or order online. Shops, schools, restaurants and institutions can buy at wholesale prices, request quotations and arrange regular deliveries.</p>
  <h2>Our promise</h2>
  <p>Fair prices, genuine products, honest weights and friendly service. If something is not right, tell us and we will fix it.</p>
  <h2>Visit or contact us</h2>
  <p><?= e(BIZ_ADDRESS) ?><br><?= e(BIZ_HOURS) ?><br>Phone: <?= e(BIZ_PHONE) ?><br>Email: <?= e(BIZ_EMAIL) ?></p>
  <p><a class="btn" href="<?= e(url('contact')) ?>">Contact us</a></p>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
