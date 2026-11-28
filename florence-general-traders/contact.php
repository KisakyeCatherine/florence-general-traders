<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => '', 'message' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (post('website') !== '') { redirect('contact'); } // honeypot
    foreach (['name' => 100, 'email' => 120, 'phone' => 30, 'message' => 3000] as $k => $max) $old[$k] = post($k, $max);
    if (mb_strlen($old['name']) < 2) $errors[] = 'Please enter your name.';
    if ($old['email'] === '' && $old['phone'] === '') $errors[] = 'Please give an email or phone number so we can reply.';
    if ($old['email'] !== '' && !filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
    if (mb_strlen($old['message']) < 5) $errors[] = 'Please write a message.';
    if (($_SESSION['last_form'] ?? 0) > time() - 15) $errors[] = 'Please wait a few seconds before sending another message.';
    if (!$errors) {
        db()->prepare('INSERT INTO messages (name, email, phone, message) VALUES (?,?,?,?)')
            ->execute([$old['name'], $old['email'] ?: null, $old['phone'] ?: null, $old['message']]);
        $_SESSION['last_form'] = time();
        flash('ok', 'Thank you! Your message has been sent. We will reply soon.');
        redirect('contact');
    }
}
$pageTitle = 'Contact Us'; $pageDesc = 'Contact ' . SITE_NAME . ' in ' . BIZ_CITY . ' by phone, WhatsApp, email or visit our shop. Opening hours and address.';
$canonical = '/contact'; $current = 'contact';
require __DIR__ . '/includes/header.php';
?>
<div class="page-head"><div class="wrap"><h1>Contact us</h1><p>We are happy to help with orders, prices and wholesale supply.</p></div></div>
<section class="section"><div class="wrap grid" style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr))">
  <div>
    <h2>Find us</h2>
    <p><strong>Address:</strong> <?= e(BIZ_ADDRESS) ?></p>
    <p><strong>Hours:</strong> <?= e(BIZ_HOURS) ?></p>
    <p><strong>Phone:</strong> <a href="tel:<?= e(preg_replace('/\s+/', '', BIZ_PHONE) ?? '') ?>"><?= e(BIZ_PHONE) ?></a></p>
    <p><strong>Email:</strong> <a href="mailto:<?= e(BIZ_EMAIL) ?>"><?= e(BIZ_EMAIL) ?></a><br><a href="mailto:<?= e(BIZ_SALES_EMAIL) ?>"><?= e(BIZ_SALES_EMAIL) ?></a></p>
    <a class="btn btn-wa" href="https://wa.me/<?= e(BIZ_WHATSAPP) ?>" target="_blank" rel="noopener">Chat on WhatsApp</a>
  </div>
  <form method="post" class="form-card stack" action="<?= e(url('contact')) ?>">
    <h2>Send a message</h2>
    <?php foreach ($errors as $er): ?><div class="alert alert-err"><?= e($er) ?></div><?php endforeach; ?>
    <?= csrf_field() ?>
    <div class="hp" aria-hidden="true"><label>Leave blank<input name="website" tabindex="-1" autocomplete="off"></label></div>
    <div><label for="name">Your name *</label><input id="name" name="name" required maxlength="100" value="<?= e($old['name']) ?>"></div>
    <div class="two">
      <div><label for="email">Email</label><input id="email" type="email" name="email" maxlength="120" value="<?= e($old['email']) ?>"></div>
      <div><label for="phone">Phone</label><input id="phone" name="phone" maxlength="30" value="<?= e($old['phone']) ?>"></div>
    </div>
    <div><label for="message">Message *</label><textarea id="message" name="message" required maxlength="3000"><?= e($old['message']) ?></textarea></div>
    <button class="btn" type="submit">Send message</button>
  </form>
</div></section>
<?php require __DIR__ . '/includes/footer.php'; ?>
