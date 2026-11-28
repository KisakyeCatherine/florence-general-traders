<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
require_once __DIR__ . '/../includes/totp.php';
require_admin();
$pdo = db();
$uid = (int)$_SESSION['admin_id'];
$st = $pdo->prepare('SELECT * FROM users WHERE id = ?'); $st->execute([$uid]); $user = $st->fetch();

$action = admin_action();
if ($action === 'password') {
    $cur = (string)($_POST['current'] ?? ''); $new = (string)($_POST['new'] ?? ''); $new2 = (string)($_POST['new2'] ?? '');
    if (!password_verify($cur, $user['password_hash'])) flash('err', 'Current password is wrong.');
    elseif (strlen($new) < 12 || !preg_match('/[a-z]/', $new) || !preg_match('/[A-Z]/', $new) || !preg_match('/\d/', $new)) flash('err', 'New password: 12+ characters with upper-case, lower-case and a number.');
    elseif ($new !== $new2) flash('err', 'New passwords do not match.');
    else {
        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
        session_regenerate_id(true);
        flash('ok', 'Password changed.');
    }
    redirect('admin/security.php');
}
if ($action === 'start2fa') { $_SESSION['pending_totp'] = totp_new_secret(); redirect('admin/security.php'); }
if ($action === 'confirm2fa') {
    $secret = (string)($_SESSION['pending_totp'] ?? '');
    if ($secret !== '' && totp_verify($secret, post('code', 10))) {
        $pdo->prepare('UPDATE users SET totp_secret = ? WHERE id = ?')->execute([$secret, $uid]);
        unset($_SESSION['pending_totp']); flash('ok', 'Two-factor authentication is now ON.');
    } else flash('err', 'That code was not correct. Try again.');
    redirect('admin/security.php');
}
if ($action === 'disable2fa') {
    if (password_verify((string)($_POST['current'] ?? ''), $user['password_hash'])) {
        $pdo->prepare('UPDATE users SET totp_secret = NULL WHERE id = ?')->execute([$uid]); flash('ok', '2FA turned off.');
    } else flash('err', 'Wrong password.');
    redirect('admin/security.php');
}

$pending = $_SESSION['pending_totp'] ?? null;
admin_head('Account & two-factor login', 'security'); ?>
<form method="post" class="form-card stack"><?= csrf_field() ?><input type="hidden" name="action" value="password">
  <h2>Change password</h2>
  <div><label for="current">Current password</label><input id="current" type="password" name="current" required autocomplete="current-password"></div>
  <div class="two"><div><label for="new">New password</label><input id="new" type="password" name="new" required minlength="12" autocomplete="new-password"></div>
    <div><label for="new2">Repeat new password</label><input id="new2" type="password" name="new2" required minlength="12" autocomplete="new-password"></div></div>
  <div><button class="btn" type="submit">Change password</button></div>
</form><br>
<div class="form-card stack">
  <h2>Two-factor authentication (2FA)</h2>
  <?php if ($user['totp_secret']): ?>
    <p class="alert alert-ok">2FA is ON for your account.</p>
    <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="action" value="disable2fa">
      <div><label for="c2">Enter your password to turn 2FA off</label><input id="c2" type="password" name="current" required></div>
      <div><button class="btn btn-danger" type="submit">Turn off 2FA</button></div></form>
  <?php elseif ($pending): ?>
    <p>1. Open Google Authenticator or Microsoft Authenticator → <em>Add account → Enter a setup key</em>.<br>
       2. Type this key (account name: <?= e(SITE_NAME) ?>, type: time-based):</p>
    <p><code style="font-size:1.2rem;letter-spacing:.1em"><?= e(implode(' ', str_split($pending, 4))) ?></code></p>
    <form method="post" class="stack"><?= csrf_field() ?><input type="hidden" name="action" value="confirm2fa">
      <div><label for="code">3. Enter the 6-digit code shown in the app</label><input id="code" name="code" inputmode="numeric" maxlength="6" required></div>
      <div><button class="btn" type="submit">Confirm &amp; turn on</button></div></form>
  <?php else: ?>
    <p>Add a second step at login using an authenticator app on your phone.</p>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="start2fa"><button class="btn" type="submit">Set up 2FA</button></form>
  <?php endif; ?>
</div>
<?php admin_foot();
