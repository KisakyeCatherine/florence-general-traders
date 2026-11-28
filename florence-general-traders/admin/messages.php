<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
require_admin();
$pdo = db();

$action = admin_action();
if ($action === 'toggle') {
    $pdo->prepare('UPDATE messages SET is_read = 1 - is_read WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
    redirect('admin/messages.php');
}
if ($action === 'delete') {
    $pdo->prepare('DELETE FROM messages WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
    flash('ok', 'Message deleted.'); redirect('admin/messages.php');
}
$rows = $pdo->query('SELECT * FROM messages ORDER BY created_at DESC LIMIT 200')->fetchAll();
admin_head('Contact messages', 'messages');
foreach ($rows as $r): ?>
<article class="form-card" style="margin-bottom:1rem">
  <h3><?= e($r['name']) ?> <span class="status"><?= $r['is_read'] ? 'read' : 'unread' ?></span></h3>
  <p class="meta"><?= e($r['email'] ?? '') ?> <?= e($r['phone'] ?? '') ?> · <?= e(date('j M Y H:i', strtotime($r['created_at']))) ?></p>
  <p><?= nl2br(e($r['message'])) ?></p>
  <div class="row-actions">
    <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-outline" type="submit">Mark <?= $r['is_read'] ? 'unread' : 'read' ?></button></form>
    <form method="post" data-confirm="Delete this message?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
  </div>
</article>
<?php endforeach; if (!$rows): ?><p>No messages yet.</p><?php endif; admin_foot();
