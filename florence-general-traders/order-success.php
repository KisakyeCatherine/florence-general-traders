<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
$ref = $_SESSION['last_order'] ?? null;
if (!$ref) redirect('shop');
$pageTitle = 'Order received'; $pageDesc = 'Your order has been received.';
$canonical = '/order-success'; $current = 'cart'; $robots = 'noindex,nofollow';
require __DIR__ . '/includes/header.php';
?>
<section class="section"><div class="wrap article center">
  <h1>Thank you - order received!</h1>
  <p>Your order reference is <strong><?= e($ref) ?></strong>. Our team will call you shortly to confirm delivery.</p>
  <p><a class="btn" href="<?= e(url('shop')) ?>">Continue shopping</a></p>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
