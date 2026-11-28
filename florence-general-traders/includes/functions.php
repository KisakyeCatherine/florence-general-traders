<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

// ---------- Security headers, HTTPS and session ----------
function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

if (FORCE_HTTPS && !is_https() && PHP_SAPI !== 'cli') {
    header('Location: ' . SITE_URL . ($_SERVER['REQUEST_URI'] ?? '/'), true, 301);
    exit;
}

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), camera=(), microphone=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
    if (FORCE_HTTPS) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'secure' => is_https(),
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_name('fgt_session');
    session_start();
}

// ---------- Output helpers ----------
function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $path = ''): string { return BASE_URL . '/' . ltrim($path, '/'); }
function money(int $n): string { return CURRENCY . ' ' . number_format($n); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function slugify(string $s): string
{
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s) ?? '', '-'));
    return $s !== '' ? $s : 'item';
}
function excerpt(string $s, int $len = 110): string
{
    $s = trim(preg_replace('/\s+/', ' ', strip_tags($s)) ?? '');
    return mb_strlen($s) > $len ? mb_substr($s, 0, $len - 1) . '…' : $s;
}

/** Safe renderer for post bodies: blank line = paragraph, "## " = sub-heading. Everything is escaped. */
function render_body(string $body): string
{
    $out = '';
    foreach (preg_split('/\R{2,}/', trim($body)) ?: [] as $block) {
        $block = trim($block);
        if ($block === '') continue;
        $out .= str_starts_with($block, '## ')
            ? '<h2>' . e(substr($block, 3)) . '</h2>'
            : '<p>' . nl2br(e($block)) . '</p>';
    }
    return $out;
}

function product_image(?string $file): string
{
    return ($file && is_file(UPLOAD_DIR . $file)) ? url('uploads/' . $file) : url('assets/img/placeholder.svg');
}

// ---------- Flash messages ----------
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function flash_render(): string
{
    $html = '';
    foreach ($_SESSION['flash'] ?? [] as [$t, $m]) {
        $html .= '<div class="alert alert-' . e($t) . '" role="alert">' . e($m) . '</div>';
    }
    unset($_SESSION['flash']);
    return $html;
}

// ---------- CSRF ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void
{
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
    if (!$ok) { http_response_code(419); exit('Security token expired. Go back, refresh the page and try again.'); }
}
function post(string $key, int $max = 255): string
{
    return mb_substr(trim((string)($_POST[$key] ?? '')), 0, $max);
}
function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45); }

// ---------- Cart (session based: product_id => qty) ----------
function cart(): array { return $_SESSION['cart'] ?? []; }
function cart_count(): int { return array_sum(cart()); }

/** Wholesale price applies automatically once the quantity reaches the product's wholesale minimum. */
function price_for(array $p, int $qty): array
{
    if ((int)$p['price_wholesale'] > 0 && $qty >= (int)$p['wholesale_min_qty']) {
        return [(int)$p['price_wholesale'], 'wholesale'];
    }
    return [(int)$p['price_retail'], 'retail'];
}

/** Cart lines joined with product + category data. */
function cart_lines(): array
{
    $cart = cart();
    if (!$cart) return [];
    $ids = array_map('intval', array_keys($cart));
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $st  = db()->prepare("SELECT p.*, c.name AS category_name FROM products p
                          JOIN categories c ON c.id = p.category_id
                          WHERE p.active = 1 AND p.id IN ($ph)");
    $st->execute($ids);
    $lines = [];
    foreach ($st->fetchAll() as $p) {
        $qty = min((int)$cart[$p['id']], max(1, (int)$p['stock']));
        [$unit, $type] = price_for($p, $qty);
        $lines[] = ['p' => $p, 'qty' => $qty, 'unit' => $unit, 'type' => $type, 'line' => $unit * $qty];
    }
    return $lines;
}
function cart_total(array $lines): int { return array_sum(array_column($lines, 'line')); }

// ---------- Admin auth ----------
function is_admin(): bool
{
    if (empty($_SESSION['admin_id'])) return false;
    if (time() - (int)($_SESSION['admin_last'] ?? 0) > ADMIN_IDLE_SECONDS) {
        unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_last']);
        return false;
    }
    $_SESSION['admin_last'] = time();
    return true;
}
function require_admin(): void
{
    if (!is_admin()) { header('Location: ' . url('admin/login.php')); exit; }
}

function login_blocked(string $ip): bool
{
    $st = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > (NOW() - INTERVAL ' . (int)LOGIN_WINDOW_MINUTES . ' MINUTE)');
    $st->execute([$ip]);
    return (int)$st->fetchColumn() >= LOGIN_MAX_ATTEMPTS;
}
function login_fail(string $ip, string $username): void
{
    db()->prepare('INSERT INTO login_attempts (ip, username) VALUES (?, ?)')->execute([$ip, mb_substr($username, 0, 40)]);
}
function login_clear(string $ip): void
{
    db()->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([$ip]);
}

// ---------- Image upload (validated by real MIME type, random file name) ----------
function save_upload(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK || $file['size'] > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('Image upload failed or is larger than 2MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if ($ext === null) throw new RuntimeException('Only JPG, PNG or WEBP images are allowed.');
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) throw new RuntimeException('Could not save the image.');
    return $name;
}
function delete_upload(?string $name): void
{
    if ($name && preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/', $name) && is_file(UPLOAD_DIR . $name)) {
        @unlink(UPLOAD_DIR . $name);
    }
}

function ensure_hero_slides(): void
{
    $pdo = db();
    $check = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $check->execute(['hero_slides']);
    $tableExists = (int)$check->fetchColumn() > 0;

    if (!$tableExists) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS hero_slides (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(180) NOT NULL,
            description TEXT NOT NULL,
            image_filename VARCHAR(100) NOT NULL,
            image_alt VARCHAR(180) NOT NULL DEFAULT '',
            button_text VARCHAR(80) NOT NULL,
            button_link VARCHAR(255) NOT NULL,
            secondary_button_text VARCHAR(80) NOT NULL DEFAULT '',
            secondary_button_link VARCHAR(255) NOT NULL DEFAULT '',
            display_order INT NOT NULL DEFAULT 0,
            active TINYINT(1) NOT NULL DEFAULT 1,
            seed_key VARCHAR(40) NULL UNIQUE,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_hero_active_order (active, display_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    } else {
        $column = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns
                                 WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
        $column->execute(['hero_slides', 'image_alt']);
        if ((int)$column->fetchColumn() === 0) {
            $pdo->exec("ALTER TABLE hero_slides ADD image_alt VARCHAR(180) NOT NULL DEFAULT '' AFTER image_filename");
            $updateAlt = $pdo->prepare('UPDATE hero_slides SET image_alt = ? WHERE seed_key = ? AND image_alt = ?');
            $defaultAlt = [
                ['A bright, well-stocked general merchandise store aisle.', 'starter-1'],
                ['Fresh groceries and colorful produce arranged on store shelves.', 'starter-2'],
                ['Bulk goods and packages organized across a large warehouse.', 'starter-3'],
                ['An amber bottle of personal care product on a neutral background.', 'starter-4'],
            ];
            foreach ($defaultAlt as [$alt, $key]) $updateAlt->execute([$alt, $key, '']);
        }
    }

    if (!$tableExists) {
        $insert = $pdo->prepare('INSERT IGNORE INTO hero_slides
            (title, description, image_filename, image_alt, button_text, button_link, secondary_button_text, secondary_button_link, display_order, active, seed_key)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?)');
        $defaults = [
            ['Your Everyday Shopping Partner.', 'Welcome to Florence General Traders. Discover quality foodstuffs, household essentials, personal care products and more, all conveniently available under one roof.', 'retail-store.jpg', 'A bright, well-stocked general merchandise store aisle.', 'Explore Our Products', 'shop', 'Shop Now', 'shop', 1, 'starter-1'],
            ['Everything You Need, All in One Place.', 'From everyday household essentials to foodstuffs and personal care products, find the products you need at convenient retail prices.', 'groceries.jpg', 'Fresh groceries and colorful produce arranged on store shelves.', 'Start Shopping', 'shop', '', '', 2, 'starter-2'],
            ['Buy More. Save More. Grow Your Business.', 'Affordable bulk purchasing solutions for retailers, schools, restaurants and other businesses. Enjoy competitive wholesale prices on selected products.', 'wholesale-bulk.jpg', 'Bulk goods and packages organized across a large warehouse.', 'Explore Wholesale', 'wholesale', '', '', 3, 'starter-3'],
            ['Quality Products. Friendly Service. Better Value.', 'We are committed to making everyday shopping easier by providing essential products, reliable service and convenient shopping solutions.', 'household-care.jpg', 'An amber bottle of personal care product on a neutral background.', 'Contact Us', 'contact', 'Shop Our Products', 'shop', 4, 'starter-4'],
        ];
        foreach ($defaults as $slide) $insert->execute($slide);
    }

    $pdo->exec("UPDATE hero_slides SET image_alt = CASE seed_key
        WHEN 'starter-1' THEN 'A bright, well-stocked general merchandise store aisle.'
        WHEN 'starter-2' THEN 'Fresh groceries and colorful produce arranged on store shelves.'
        WHEN 'starter-3' THEN 'Bulk goods and packages organized across a large warehouse.'
        WHEN 'starter-4' THEN 'An amber bottle of personal care product on a neutral background.'
        ELSE image_alt END
        WHERE image_alt = '' AND seed_key IN ('starter-1', 'starter-2', 'starter-3', 'starter-4')");
}

function slider_image_url(?string $filename): string
{
    if (!$filename || !preg_match('/^[a-zA-Z0-9][a-zA-Z0-9._-]{0,98}\.(jpg|jpeg|png|webp)$/i', $filename)) {
        return url('assets/img/placeholder.svg');
    }
    $path = UPLOAD_DIR . 'slider/' . $filename;
    return is_file($path) ? url('uploads/slider/' . $filename) : url('assets/img/placeholder.svg');
}

function slider_button_url(string $link): string
{
    if (preg_match('/^https?:\/\/[^\s]+$/i', $link)) return $link;
    return url(ltrim($link, '/'));
}

function save_slider_upload(array $file): ?string
{
    $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) return null;
    if ($error !== UPLOAD_ERR_OK || (int)($file['size'] ?? 0) <= 0 || (int)$file['size'] > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('Image upload failed or is larger than 2MB.');
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    if (!is_uploaded_file($tmp)) throw new RuntimeException('The uploaded image could not be verified.');

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $image = @getimagesize($tmp);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime]) || !$image || ($image['mime'] ?? '') !== $mime) {
        throw new RuntimeException('Only valid JPG, PNG or WEBP images are allowed.');
    }

    $directory = UPLOAD_DIR . 'slider' . DIRECTORY_SEPARATOR;
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Could not create the slider image directory.');
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($tmp, $directory . $filename)) throw new RuntimeException('Could not save the slider image.');
    return $filename;
}

function delete_slider_upload(?string $filename, int $exceptId = 0): void
{
    if (!$filename || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $filename)) return;
    $used = db()->prepare('SELECT COUNT(*) FROM hero_slides WHERE image_filename = ? AND id <> ?');
    $used->execute([$filename, $exceptId]);
    $path = UPLOAD_DIR . 'slider' . DIRECTORY_SEPARATOR . $filename;
    if ((int)$used->fetchColumn() === 0 && is_file($path) && !unlink($path)) {
        error_log('Could not remove unused hero slider image: ' . $filename);
    }
}

// ---------- Unique slug ----------
function unique_slug(string $table, string $base, int $ignoreId = 0): string
{
    if (!in_array($table, ['products', 'posts', 'categories'], true)) throw new InvalidArgumentException('bad table');
    $slug = $candidate = slugify($base);
    $i = 2;
    $st = db()->prepare("SELECT COUNT(*) FROM `$table` WHERE slug = ? AND id <> ?");
    while (true) {
        $st->execute([$candidate, $ignoreId]);
        if ((int)$st->fetchColumn() === 0) return $candidate;
        $candidate = $slug . '-' . $i++;
    }
}
