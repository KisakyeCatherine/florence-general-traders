<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
require_admin();
ensure_hero_slides();
$pdo = db();

function slider_link_is_valid(string $link): bool
{
    if ($link === '' || strlen($link) > 255 || preg_match('/[\x00-\x20\x7f]/', $link)) return false;
    if (preg_match('/^https?:\/\//i', $link)) return filter_var($link, FILTER_VALIDATE_URL) !== false;
    return preg_match('/^(?!\/{2})[a-zA-Z0-9\/][a-zA-Z0-9._~\/?#=&%-]*$/', $link) === 1
        && !preg_match('#(^|/)\.\.?(/|$)#', $link);
}

$action = admin_action();
if ($action === 'save') {
    $id = (int)($_POST['id'] ?? 0);
    $title = post('title', 180);
    $description = post('description', 2000);
    $imageAlt = post('image_alt', 180);
    $buttonText = post('button_text', 80);
    $buttonLink = post('button_link', 255);
    $secondaryText = post('secondary_button_text', 80);
    $secondaryLink = post('secondary_button_link', 255);
    $order = max(0, (int)($_POST['display_order'] ?? 0));
    $active = isset($_POST['active']) ? 1 : 0;
    $existing = null;
    if ($id > 0) {
        $st = $pdo->prepare('SELECT * FROM hero_slides WHERE id = ?');
        $st->execute([$id]);
        $existing = $st->fetch() ?: null;
    }

    if ($title === '' || $description === '' || $imageAlt === '' || $buttonText === '' || !slider_link_is_valid($buttonLink)
        || ($secondaryText !== '' && !slider_link_is_valid($secondaryLink))
        || ($secondaryText === '' && $secondaryLink !== '')) {
        flash('err', 'Enter a heading, description, image description, primary button and valid button link. Optional secondary button text and link must be provided together.');
        redirect('admin/slider.php' . ($id > 0 ? '?edit=' . $id : '?new=1'));
    }
    if ($id > 0 && !$existing) {
        flash('err', 'That slide could not be found.');
        redirect('admin/slider.php');
    }

    try {
        $uploaded = save_slider_upload($_FILES['image'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
        if (!$existing && !$uploaded) throw new RuntimeException('Choose an image for the new slide.');
    } catch (RuntimeException $ex) {
        flash('err', $ex->getMessage());
        redirect('admin/slider.php' . ($id > 0 ? '?edit=' . $id : '?new=1'));
    }

    if ($existing) {
        $filename = $uploaded ?? $existing['image_filename'];
        $pdo->prepare('UPDATE hero_slides SET title = ?, description = ?, image_filename = ?, image_alt = ?, button_text = ?, button_link = ?,
                       secondary_button_text = ?, secondary_button_link = ?, display_order = ?, active = ? WHERE id = ?')
            ->execute([$title, $description, $filename, $imageAlt, $buttonText, $buttonLink, $secondaryText, $secondaryLink, $order, $active, $id]);
        if ($uploaded) delete_slider_upload((string)$existing['image_filename'], $id);
        flash('ok', 'Slide updated.');
    } else {
        $pdo->prepare('INSERT INTO hero_slides (title, description, image_filename, image_alt, button_text, button_link, secondary_button_text, secondary_button_link, display_order, active)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
            ->execute([$title, $description, (string)$uploaded, $imageAlt, $buttonText, $buttonLink, $secondaryText, $secondaryLink, $order, $active]);
        flash('ok', 'Slide added.');
    }
    redirect('admin/slider.php');
}

if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    $st = $pdo->prepare('SELECT image_filename FROM hero_slides WHERE id = ?');
    $st->execute([$id]);
    $filename = $st->fetchColumn();
    $pdo->prepare('DELETE FROM hero_slides WHERE id = ?')->execute([$id]);
    if ($filename !== false) delete_slider_upload((string)$filename);
    flash('ok', 'Slide deleted.');
    redirect('admin/slider.php');
}

$editing = null;
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM hero_slides WHERE id = ?');
    $st->execute([(int)$_GET['edit']]);
    $editing = $st->fetch() ?: null;
}
$showForm = $editing !== null || isset($_GET['new']);
$d = $editing ?? ['id' => 0, 'title' => '', 'description' => '', 'image_filename' => '', 'image_alt' => '', 'button_text' => '',
    'button_link' => 'shop', 'secondary_button_text' => '', 'secondary_button_link' => '', 'display_order' => 1, 'active' => 1];

admin_head($showForm ? ($editing ? 'Edit hero slide' : 'Add hero slide') : 'Hero Slider', 'slider');
if ($showForm): ?>
<form method="post" enctype="multipart/form-data" class="form-card stack">
  <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
  <div><label for="title">Slide heading *</label><input id="title" name="title" required maxlength="180" value="<?= e($d['title']) ?>"></div>
  <div><label for="description">Description *</label><textarea id="description" name="description" required maxlength="2000"><?= e($d['description']) ?></textarea></div>
  <div><label for="image_alt">Image description for screen readers *</label><input id="image_alt" name="image_alt" required maxlength="180" value="<?= e($d['image_alt'] ?: $d['title']) ?>"></div>
  <div><label for="image">Slide image (JPG, PNG or WEBP, max 2MB)<?= $d['id'] ? '' : ' *' ?></label>
    <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp"<?= $d['id'] ? '' : ' required' ?>>
    <?php if ($d['image_filename']): ?><p><img class="slider-thumb-large" src="<?= e(slider_image_url($d['image_filename'])) ?>" alt="Current slide image"><span class="meta">Upload a new image to replace it.</span></p><?php endif; ?></div>
  <div class="two">
    <div><label for="button_text">Primary button text *</label><input id="button_text" name="button_text" required maxlength="80" value="<?= e($d['button_text']) ?>"></div>
    <div><label for="button_link">Primary button destination *</label><input id="button_link" name="button_link" required maxlength="255" placeholder="shop or https://example.com" value="<?= e($d['button_link']) ?>"></div>
  </div>
  <div class="two">
    <div><label for="secondary_button_text">Secondary button text</label><input id="secondary_button_text" name="secondary_button_text" maxlength="80" value="<?= e($d['secondary_button_text']) ?>"></div>
    <div><label for="secondary_button_link">Secondary button destination</label><input id="secondary_button_link" name="secondary_button_link" maxlength="255" placeholder="shop or https://example.com" value="<?= e($d['secondary_button_link']) ?>"></div>
  </div>
  <div class="two">
    <div><label for="display_order">Display order</label><input id="display_order" type="number" min="0" name="display_order" value="<?= (int)$d['display_order'] ?>"></div>
    <div><label><input type="checkbox" name="active" value="1" <?= $d['active'] ? 'checked' : '' ?> style="width:auto"> Active (visible on the homepage)</label></div>
  </div>
  <p><button class="btn" type="submit">Save slide</button> <a class="btn btn-outline" href="<?= e(url('admin/slider.php')) ?>">Cancel</a></p>
</form>
<?php else:
    $rows = $pdo->query('SELECT * FROM hero_slides ORDER BY display_order, id')->fetchAll(); ?>
<p><a class="btn" href="<?= e(url('admin/slider.php?new=1')) ?>">+ Add slide</a></p>
<div class="table-wrap"><table>
  <thead><tr><th>Image</th><th>Heading</th><th>Order</th><th>Status</th><th>Actions</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $row): ?>
    <tr>
      <td><img class="slider-thumb" src="<?= e(slider_image_url($row['image_filename'])) ?>" alt=""></td>
      <td><?= e($row['title']) ?></td><td><?= (int)$row['display_order'] ?></td>
      <td><span class="status"><?= $row['active'] ? 'active' : 'hidden' ?></span></td>
      <td class="row-actions"><a class="btn btn-sm btn-outline" href="<?= e(url('admin/slider.php?edit=' . (int)$row['id'])) ?>">Edit</a>
        <form method="post" data-confirm="Delete this slide?"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$row['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Delete</button></form></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5">No slides yet. Add one to feature it on the homepage.</td></tr><?php endif; ?>
  </tbody></table></div>
<?php endif; admin_foot();
