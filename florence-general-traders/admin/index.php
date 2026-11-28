<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
require_admin();

$pdo = db();
$stats = [
    'Products'          => (int)$pdo->query('SELECT COUNT(*) FROM products WHERE active = 1')->fetchColumn(),
    'Pending orders'    => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn(),
    'New quote requests'=> (int)$pdo->query("SELECT COUNT(*) FROM quotes WHERE status = 'new'")->fetchColumn(),
    'Unread messages'   => (int)$pdo->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn(),
    'Low stock (<20)'   => (int)$pdo->query('SELECT COUNT(*) FROM products WHERE active = 1 AND stock < 20')->fetchColumn(),
];
$recent = $pdo->query('SELECT o.reference, o.customer_name, o.total, o.status, o.created_at,
                              (SELECT COUNT(*) FROM order_items i WHERE i.order_id = o.id) AS items
                       FROM orders o ORDER BY o.created_at DESC LIMIT 8')->fetchAll();
$sales = (int)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status IN ('confirmed','delivered')")->fetchColumn();

admin_head('Dashboard', 'index');
?>
<div class="stats">
  <?php foreach ($stats as $label => $n): ?><div class="stat"><b><?= $n ?></b><?= e($label) ?></div><?php endforeach; ?>
  <div class="stat"><b><?= e(money($sales)) ?></b>Confirmed sales</div>
</div>
<h2>Recent orders</h2>
<div class="table-wrap"><table>
  <thead><tr><th>Reference</th><th>Customer</th><th>Items</th><th class="num">Total</th><th>Status</th><th>Date</th></tr></thead>
  <tbody>
  <?php foreach ($recent as $r): ?>
    <tr><td><?= e($r['reference']) ?></td><td><?= e($r['customer_name']) ?></td><td><?= (int)$r['items'] ?></td>
        <td class="num"><?= e(money((int)$r['total'])) ?></td><td><span class="status"><?= e($r['status']) ?></span></td>
        <td><?= e(date('j M Y H:i', strtotime($r['created_at']))) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$recent): ?><tr><td colspan="6">No orders yet.</td></tr><?php endif; ?>
  </tbody></table></div>
<?php admin_foot();
