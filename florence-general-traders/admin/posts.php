<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
require_admin();
$pdo = db();

$action = admin_action();
if ($action === 'save') {
    $id = (int)($_POST['id'] ?? 0);
    $title = post('title', 180); $excerpt = post('excerpt', 300); $body = post('body', 60000); $pub = isset($_POST['published']) ? 1 : 0;
    if ($title === '' || $excerpt === '' || $body === '') { flash('err', 'Title, summary and body are required.'); redirect('admin/posts.php' . ($id ? '?edit=' . $id : '?new=1')); }
    $slug = unique_slug('posts', $title, $id);
    if ($id) {
        $pdo->prepare('UPDATE posts SET title=?, slug=?, excerpt=?, body=?, published=? WHERE id=?')->execute([$title, $slug, $excerpt, $body, $pub, $id]);
        flash('ok', 'Post updated.');
    } else {
        $pdo->prepare('INSERT INTO posts (title, slug, excerpt, body, published) VALUES (?,?,?,?,?)')->execute([$title, $slug, $excerpt, $body, $pub]);
        flash('ok', 'Post published.');
    }
    redirect('admin/posts.php');
}
if ($action === 'delete') {
    $pdo->prepare('DELETE FROM posts WHERE id = ?')->execute([(int)($_POST['id'] ?? 0)]);
    flash('ok', 'Post deleted.'); redirect('admin/posts.php');
}

$edit = null;
if (isset($_GET['edit'])) { $st = $pdo->prepare('SELECT * FROM posts WHERE id = ?'); $st->execute([(int)$_GET['edit']]); $edit = $st->fetch() ?: null; }
$showForm = $edit !== null || isset($_GET['new']);
$d = $edit ?? ['id' => 0, 'title' => '', 'excerpt' => '', 'body' => '', 'published' => 1];

admin_head($showForm ? ($edit ? 'Edit post' : 'New post') : 'Blog posts', 'posts');
if ($showForm): ?>
<form method="post" class="form-card stack"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
  <div><label for="title">Title *</label><input id="title" name="title" required maxlength="180" value="<?= e($d['title']) ?>"></div>
  <div><label for="excerpt">Summary (also used as the meta description, max 300 chars) *</label><textarea id="excerpt" name="excerpt" required maxlength="300"><?= e($d['excerpt']) ?></textarea></div>
  <div><label for="body">Article body *</label><textarea id="body" name="body" required style="min-height:340px"><?= e($d['body']) ?></textarea>
    <p class="meta">Tip: leave a blank line between paragraphs. Start a line with <code>## </code> to make a sub-heading.</p></div>
  <p><label><input type="checkbox" name="published" value="1" <?= $d['published'] ? 'checked' : '' ?> style="width:auto"> Published</label></p>
  <p><button class="btn" type="submit">Save post</button> <a class="btn btn-outline" href="<?= e(url('admin/posts.php')) ?>">Cancel</a></p>
</form>
<?php else: $rows = $pdo->query('SELECT id, title, published, created_at FROM posts ORDER BY created_at DESC')->fetchAll(); ?>
<p><a class="btn" href="<?= e(url('admin/posts.php?new=1')) ?>">+ New post</a></p>
<div class="table-wrap"><table><thead><tr><th>Title</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
  <tr><td><?= e($r['title']) ?></td><td><span class="status"><?= $r['published'] ? 'published' : 'draft' ?></span></td><td><?= e(date('j M Y', strtotime($r['created_at']))) ?></td>
    <td class="row-actions"><a class="btn btn-sm btn-outline" href="<?= e(url('admin/posts.php?edit=' . (int)$r['id'])) ?>">Edit</a>
      <form method="post" data-confirm="Delete this post?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Delete</button></form></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; admin_foot();
