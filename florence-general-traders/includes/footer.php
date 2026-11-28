</main>
<footer class="site-footer">
  <div class="wrap grid-4">
    <div>
      <h3><?= e(SITE_NAME) ?></h3>
      <p>Quality everyday goods for households, shops, schools and businesses - at fair retail and wholesale prices.</p>
    </div>
    <div>
      <h3>Quick links</h3>
      <ul class="plain">
        <li><a href="<?= e(url('shop')) ?>">Shop</a></li>
        <li><a href="<?= e(url('wholesale')) ?>">Wholesale quotes</a></li>
        <li><a href="<?= e(url('blog')) ?>">Blog</a></li>
        <li><a href="<?= e(url('about')) ?>">About us</a></li>
        <li><a href="<?= e(url('contact')) ?>">Contact</a></li>
      </ul>
    </div>
    <div>
      <h3>Visit us</h3>
      <p><?= e(BIZ_ADDRESS) ?><br><?= e(BIZ_HOURS) ?></p>
    </div>
    <div>
      <h3>Get in touch</h3>
      <p>📞 <a href="tel:<?= e(preg_replace('/\s+/', '', BIZ_PHONE) ?? '') ?>"><?= e(BIZ_PHONE) ?></a><br>
         ✉ <a href="mailto:<?= e(BIZ_SALES_EMAIL) ?>"><?= e(BIZ_SALES_EMAIL) ?></a></p>
      <a class="btn btn-wa" href="https://wa.me/<?= e(BIZ_WHATSAPP) ?>" rel="noopener" target="_blank">WhatsApp us</a>
    </div>
  </div>
  <div class="wrap copy">© <?= date('Y') ?> <?= e(SITE_NAME) ?>. All rights reserved.</div>
</footer>
<script src="<?= e(url('assets/js/main.js?v=' . filemtime(__DIR__ . '/../assets/js/main.js'))) ?>" defer></script>
</body>
</html>
