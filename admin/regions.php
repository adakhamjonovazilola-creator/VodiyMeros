<?php
/**
 * Hududlar CRUD:
 *   GET  regions.php                    — ro'yxat
 *   GET  regions.php?action=create      — qo'shish formasi
 *   GET  regions.php?action=edit&id=5   — tahrirlash formasi
 *   POST regions.php  action=save       — saqlash (yangi yoki mavjud)
 *   POST regions.php  action=delete     — o'chirish
 */

declare(strict_types=1);

require __DIR__ . '/includes/admin.php';

use App\Auth;
use App\Csrf;
use App\Models\Region;
use App\Response;
use App\Session;
use App\Validator;

Auth::requireLogin();

$regions = new Region();
$action = (string) ($_GET['action'] ?? $_POST['action'] ?? 'list');
$errors = [];
$form = null;

if (is_post()) {
    verify_csrf_or_redirect('regions.php');
    $id = (int) ($_POST['id'] ?? 0);

    if ($action === 'delete') {
        $region = $regions->find($id);
        if ($region !== null && $regions->delete($id)) {
            Session::flash('success', "“{$region['name']}” hududi va uning obyektlari o‘chirildi.");
        } else {
            Session::flash('error', 'Hudud topilmadi yoki allaqachon o‘chirilgan.');
        }
        Response::redirect('regions.php');
    }

    if ($action === 'save') {
        if ($id > 0 && !$regions->exists($id)) {
            Session::flash('error', 'Tahrirlanayotgan hudud topilmadi.');
            Response::redirect('regions.php');
        }

        $v = new Validator($_POST);
        $v->required('name', 'Hudud nomi')->length('name', 'Hudud nomi', 2, 100)
          ->required('city', 'Markaz shahri')->length('city', 'Markaz shahri', 2, 60)
          ->required('description', 'Tavsif')->length('description', 'Tavsif', 10, 1000)
          ->required('image_url', 'Rasm manzili')->length('image_url', 'Rasm manzili', 10, 500)->url('image_url', 'Rasm manzili')
          ->length('image_alt', 'Rasm tavsifi', 3, 150)
          ->length('image_tag', 'Rasm yorlig‘i', 2, 40)
          ->integer('sort_order', 'Tartib raqami', 0, 9999);

        if (!$v->hasError('name') && $regions->nameExists($v->get('name'), $id ?: null)) {
            $v->addError('name', 'Bunday nomli hudud allaqachon mavjud.');
        }

        $data = [];
        foreach (Region::FIELDS as $field) {
            $data[$field] = $v->get($field);
        }
        $data['sort_order'] = $data['sort_order'] === '' ? 0 : $data['sort_order'];

        if (!$v->fails()) {
            if ($id > 0) {
                $regions->update($id, $data);
                Session::flash('success', "“{$data['name']}” hududi yangilandi.");
            } else {
                $regions->create($data);
                Session::flash('success', "“{$data['name']}” hududi qo‘shildi.");
            }
            Response::redirect('regions.php');
        }

        // Xato bo'lsa, forma kiritilgan qiymatlar bilan qayta ko'rsatiladi
        $errors = $v->errors();
        $form = $data + ['id' => $id];
        $action = $id > 0 ? 'edit' : 'create';
    }
}

if ($form === null && $action === 'edit') {
    $form = $regions->find((int) ($_GET['id'] ?? 0));
    if ($form === null) {
        Session::flash('error', 'Hudud topilmadi.');
        Response::redirect('regions.php');
    }
}
if ($form === null && $action === 'create') {
    $form = array_merge(array_fill_keys(Region::FIELDS, ''), ['id' => 0, 'sort_order' => $regions->count() + 1]);
}

/* ------------------------------ Forma ------------------------------ */
if ($form !== null):
    $isEdit = (int) $form['id'] > 0;
    render_header($isEdit ? 'Hududni tahrirlash' : 'Yangi hudud', 'regions');
    ?>
<div class="page-head">
  <div>
    <p class="eyebrow"><a href="regions.php">HUDUDLAR</a> / <?= $isEdit ? 'TAHRIRLASH' : 'YANGI' ?></p>
    <h1><?= $isEdit ? e($form['name']) : 'Yangi hudud qo‘shish' ?></h1>
  </div>
</div>

<form method="post" action="regions.php" class="card form form-grid" novalidate>
  <?= Csrf::field() ?>
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

  <label>Hudud nomi *
    <input name="name" value="<?= e($form['name']) ?>" maxlength="100" required placeholder="Masalan: Samarqand viloyati"<?= invalid_attr($errors, 'name') ?>>
    <?= field_error($errors, 'name') ?>
  </label>
  <label>Markaz shahri *
    <input name="city" value="<?= e($form['city']) ?>" maxlength="60" required placeholder="Masalan: Samarqand"<?= invalid_attr($errors, 'city') ?>>
    <?= field_error($errors, 'city') ?>
  </label>
  <label class="span-2">Tavsif *
    <textarea name="description" rows="4" maxlength="1000" required<?= invalid_attr($errors, 'description') ?>><?= e($form['description']) ?></textarea>
    <?= field_error($errors, 'description') ?>
  </label>
  <label class="span-2">Rasm manzili (URL) *
    <input type="url" name="image_url" value="<?= e($form['image_url']) ?>" maxlength="500" required placeholder="https://commons.wikimedia.org/wiki/Special:FilePath/..."<?= invalid_attr($errors, 'image_url') ?>>
    <?= field_error($errors, 'image_url') ?>
  </label>
  <?php if ($form['image_url'] !== '' && !isset($errors['image_url'])): ?>
    <figure class="span-2 preview"><img src="<?= e(sized_image($form['image_url'], 800)) ?>" alt="<?= e($form['image_alt']) ?>"></figure>
  <?php endif; ?>
  <label>Rasm tavsifi (alt)
    <input name="image_alt" value="<?= e($form['image_alt']) ?>" maxlength="150" placeholder="Samarqand — Registon maydoni"<?= invalid_attr($errors, 'image_alt') ?>>
    <?= field_error($errors, 'image_alt') ?>
  </label>
  <label>Rasm ustidagi yorliq
    <input name="image_tag" value="<?= e($form['image_tag']) ?>" maxlength="40" placeholder="UNESCO merosi"<?= invalid_attr($errors, 'image_tag') ?>>
    <?= field_error($errors, 'image_tag') ?>
  </label>
  <label>Tartib raqami
    <input type="number" name="sort_order" value="<?= e($form['sort_order']) ?>" min="0" max="9999"<?= invalid_attr($errors, 'sort_order') ?>>
    <?= field_error($errors, 'sort_order') ?>
  </label>

  <div class="span-2 form-actions">
    <button type="submit" class="btn"><?= $isEdit ? 'O‘zgarishlarni saqlash' : 'Hududni qo‘shish' ?></button>
    <a class="btn btn-ghost" href="regions.php">Bekor qilish</a>
  </div>
</form>
<?php
    render_footer();
    exit;
endif;

/* ------------------------------ Ro'yxat ------------------------------ */
$list = $regions->allWithStats();
render_header('Hududlar', 'regions');
?>
<div class="page-head">
  <div>
    <p class="eyebrow">HUDUDLAR</p>
    <h1>Hududlar <span class="muted">(<?= count($list) ?>)</span></h1>
  </div>
  <div class="actions"><a class="btn" href="regions.php?action=create">+ Hudud qo‘shish</a></div>
</div>

<div class="card table-wrap">
  <table class="table">
    <thead>
      <tr><th>#</th><th>Rasm</th><th>Hudud</th><th>Markaz</th><th>Obyektlar</th><th class="right">Amallar</th></tr>
    </thead>
    <tbody>
    <?php if ($list === []): ?>
      <tr><td colspan="6" class="muted">Hududlar yo‘q. “+ Hudud qo‘shish” tugmasini bosing.</td></tr>
    <?php endif; ?>
    <?php foreach ($list as $r): ?>
      <tr>
        <td><?= (int) $r['sort_order'] ?></td>
        <td><img class="thumb" src="<?= e(sized_image($r['image_url'], 160)) ?>" alt="" loading="lazy"></td>
        <td><b><?= e($r['name']) ?></b><br><small class="muted"><?= e(mb_strimwidth($r['description'], 0, 80, '…')) ?></small></td>
        <td><?= e($r['city']) ?></td>
        <td><a href="attractions.php?region_id=<?= (int) $r['id'] ?>"><?= (int) $r['attraction_count'] ?> ta</a></td>
        <td class="right nowrap">
          <a class="btn btn-small btn-ghost" href="regions.php?action=edit&amp;id=<?= (int) $r['id'] ?>">Tahrirlash</a>
          <form method="post" action="regions.php" class="inline" data-confirm="“<?= e($r['name']) ?>” hududi va uning <?= (int) $r['attraction_count'] ?> ta obyekti o‘chirilsinmi?">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <button type="submit" class="btn btn-small btn-danger">O‘chirish</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php render_footer();
