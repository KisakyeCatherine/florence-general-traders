<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/totp.php';
header('X-Robots-Tag: noindex, nofollow');

if (is_admin()) redirect('admin/');
$error = '';
$ip = client_ip();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = strtolower(post('username', 40));
    $pass = (string)($_POST['password'] ?? '');
    $code = post('code', 10);

    if (login_blocked($ip)) {
        $error = 'Too many failed attempts. Try again in ' . LOGIN_WINDOW_MINUTES . ' minutes.';
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE username = ?');
        $st->execute([$username]);
        $u = $st->fetch();
        // Always run a hash comparison so response time does not reveal whether the username exists
        $hash = $u['password_hash'] ?? password_hash('not-a-real-password', PASSWORD_DEFAULT);
        $okPass = password_verify($pass, $hash) && $u;
        $okTotp = $u && ($u['totp_secret'] === null || totp_verify((string)$u['totp_secret'], $code));
        if ($okPass && $okTotp) {
            session_regenerate_id(true);
            login_clear($ip);
            $_SESSION['admin_id'] = (int)$u['id'];
            $_SESSION['admin_name'] = $u['full_name'];
            $_SESSION['admin_last'] = time();
            redirect('admin/');
        }
        login_fail($ip, $username);
        $error = 'Invalid login details.';
    }
}
$flash = flash_render();
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>Admin login | <?= e(SITE_NAME) ?></title>
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>"></head>
<body class="admin"><div class="login-box form-card">
  <h1>Admin login</h1>
  <?= $flash ?>
  <?php if ($error): ?><div class="alert alert-err"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="stack" autocomplete="off"><?= csrf_field() ?>
    <div><label for="username">Username</label><input id="username" name="username" required autofocus></div>
    <div><label for="password">Password</label><input id="password" type="password" name="password" required></div>
    <div><label for="code">2FA code <span class="muted">(if enabled)</span></label><input id="code" name="code" inputmode="numeric" maxlength="6" pattern="[0-9]*"></div>
    <button class="btn" type="submit">Log in</button>
  </form>
  <p class="meta"><a href="<?= e(url()) ?>">← Back to website</a></p>
</div></body></html>
