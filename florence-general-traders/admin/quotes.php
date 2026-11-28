<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
require_admin();
$pdo = db();
$statuses = ['new', 'quoted', 'won', 'closed'];

$action = admin_action();
if ($action === 'status' && in_array(post('status', 10), $statuses, true)) {
    $pdo->prepare('UPDATE quotes SET status = ? WHERE id = ?')->execute([post('status', 10), (int)($_POST['id'] ?? 0)]);
    flash('ok', 'Quote status updated.'); redirect('admin/quotes.php');
}
if ($action === 'delete') {
    $pdo->prepare('DELETE FROM quotes WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
    flash('ok', 'Quote request deleted.'); redirect('admin/quotes.php');
}
$rows = $pdo->query('SELECT * FROM quotes ORDER BY created_at DESC LIMIT 200')->fetchAll();
admin_head('Wholesale quote requests', 'quotes'); ?>
<?php foreach ($rows as $r): ?>
<article class="form-card" style="margin-bottom:1rem">
  <h3><?= e($r['business_name']) ?> <span class="status"><?= e($r['status']) ?></span></h3>
  <p><?= e($r['contact_name']) ?> · <?= e($r['phone']) ?><?= $r['email'] ? ' · ' . e($r['email']) : '' ?><br>
     Frequency: <?= e(str_replace('_', ' ', $r['frequency'])) ?><?= $r['delivery_area'] ? ' · Delivery: ' . e($r['delivery_area']) : '' ?> · <?= e(date('j M Y H:i', strtotime($r['created_at']))) ?></p>
  <p><?= nl2br(e($r['items_needed'])) ?></p>
  <div class="row-actions">
    <form method="post" class="row-actions"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <select name="status" style="width:auto" aria-label="Status"><?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>"<?= $r['status'] === $s ? ' selected' : '' ?>><?= e(ucfirst($s)) ?></option><?php endforeach; ?></select>
      <button class="btn btn-sm" type="submit">Update</button></form>
    <form method="post" data-confirm="Delete this request?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
  </div>
</article>
<?php endforeach; if (!$rows): ?><p>No quote requests yet.</p><?php endif; admin_foot();
