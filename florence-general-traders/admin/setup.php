<?php
declare(strict_types=1);
// One-time setup: creates the FIRST administrator. Refuses to run once any user exists.
require_once __DIR__ . '/../includes/functions.php';
header('X-Robots-Tag: noindex, nofollow');

$count = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
if ($count > 0) { http_response_code(403); exit('Setup is already complete. This page is disabled. (You may delete admin/setup.php.)'); }

$errors = [];
$username = ''; $full = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $username = strtolower(post('username', 40)); $full = post('full_name', 100);
    $pass = (string)($_POST['password'] ?? ''); $pass2 = (string)($_POST['password2'] ?? '');
    if (!preg_match('/^[a-z0-9_.-]{5,40}$/', $username)) $errors[] = 'Username: 5-40 letters, numbers, dot, dash or underscore.';
    if (in_array($username, ['admin', 'administrator', 'root', 'user', 'test', 'florence'], true)) $errors[] = 'Do not use a default or guessable username such as "admin".';
    if (mb_strlen($full) < 2) $errors[] = 'Enter the full name.';
    if (strlen($pass) < 12 || !preg_match('/[a-z]/', $pass) || !preg_match('/[A-Z]/', $pass) || !preg_match('/\d/', $pass)) $errors[] = 'Password: at least 12 characters with upper-case, lower-case and a number.';
    if ($pass !== $pass2) $errors[] = 'Passwords do not match.';
    if (!$errors) {
        db()->prepare('INSERT INTO users (username, password_hash, full_name) VALUES (?,?,?)')
            ->execute([$username, password_hash($pass, PASSWORD_DEFAULT), $full]);
        flash('ok', 'Administrator created. Please log in, then delete admin/setup.php from the server.');
        redirect('admin/login.php');
    }
}
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow"><title>First-time setup | <?= e(SITE_NAME) ?></title>
<link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>"><link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>"></head>
<body class="admin"><div class="login-box form-card">
  <h1>Create administrator</h1><p class="muted">Choose your own username (not "admin") and a strong password.</p>
  <?php foreach ($errors as $er): ?><div class="alert alert-err"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post" class="stack" autocomplete="off"><?= csrf_field() ?>
    <div><label for="full_name">Full name</label><input id="full_name" name="full_name" required value="<?= e($full) ?>"></div>
    <div><label for="username">Username</label><input id="username" name="username" required value="<?= e($username) ?>"></div>
    <div><label for="password">Password</label><input id="password" type="password" name="password" required minlength="12"></div>
    <div><label for="password2">Repeat password</label><input id="password2" type="password" name="password2" required minlength="12"></div>
    <button class="btn" type="submit">Create administrator</button>
  </form></div></body></html>
