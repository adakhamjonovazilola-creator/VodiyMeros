<?php
/**
 * Turistik obyektlar CRUD:
 *   GET  attractions.php[?region_id=6]       — ro'yxat (hudud bo'yicha filtr)
 *   GET  attractions.php?action=create       — qo'shish formasi
 *   GET  attractions.php?action=edit&id=12   — tahrirlash formasi
 *   POST attractions.php  action=save        — saqlash
 *   POST attractions.php  action=delete      — o'chirish
 */

declare(strict_types=1);

require __DIR__ . '/includes/admin.php';

use App\Auth;
use App\Csrf;
use App\Models\Attraction;
use App\Models\Category;
use App\Models\Region;
use App\Response;
use App\Session;
use App\Validator;

Auth::requireLogin();

$attractions = new Attraction();
$regionOptions = (new Region())->options();
$categoryOptions = (new Category())->options();

$action = (string) ($_GET['action'] ?? $_POST['action'] ?? 'list');
$errors = [];
$form = null;

/** Saqlash/o'chirishdan keyin qaytiladigan ro'yxat manzili (hudud filtri saqlanadi). */
$backUrl = static function (?int $regionId = null): string {
    return 'attractions.php' . ($regionId ? '?region_id=' . $regionId : '');
};

if (is_post()) {
    verify_csrf_or_redirect('attractions.php');
    $id = (int) ($_POST['id'] ?? 0);
    $returnRegion = (int) ($_POST['return_region_id'] ?? 0) ?: null;

    if ($action === 'delete') {
        $item = $attractions->find($id);
        if ($item !== null && $attractions->delete($id)) {
            Session::flash('success', "“{$item['name']}” obyekti o‘chirildi.");
        } else {
            Session::flash('error', 'Obyekt topilmadi yoki allaqachon o‘chirilgan.');
        }
        Response::redirect($backUrl($returnRegion));
    }

    if ($action === 'save') {
        if ($id > 0 && !$attractions->exists($id)) {
            Session::flash('error', 'Tahrirlanayotgan obyekt topilmadi.');
            Response::redirect($backUrl($returnRegion));
        }

        $v = new Validator($_POST);
        $v->required('region_id', 'Hudud')->in('region_id', 'Hudud', array_map('strval', array_keys($regionOptions)))
          ->required('category_id', 'Tur')->in('category_id', 'Tur', array_map('strval', array_keys($categoryOptions)))
          ->required('name', 'Obyekt nomi')->length('name', 'Obyekt nomi', 2, 150)
          ->length('description', 'Tavsif', 5, 1000);

        if (!$v->hasError('name') && !$v->hasError('region_id')
            && $attractions->nameExistsInRegion($v->get('name'), (int) $v->get('region_id'), $id ?: null)) {
            $v->addError('name', 'Bu hududda shunday nomli obyekt allaqachon bor.');
        }

        $data = [
            'region_id'   => $v->get('region_id'),
            'category_id' => $v->get('category_id'),
            'name'        => $v->get('name'),
            'description' => $v->get('description'),
        ];

        if (!$v->fails()) {
            if ($id > 0) {
                $attractions->update($id, $data);
                Session::flash('success', "“{$data['name']}” obyekti yangilandi.");
            } else {
                $attractions->create($data);
                Session::flash('success', "“{$data['name']}” obyekti qo‘shildi.");
            }
            Response::redirect($backUrl($returnRegion ?? (int) $data['region_id']));
        }

        $errors = $v->errors();
        $form = $data + ['id' => $id];
        $action = $id > 0 ? 'edit' : 'create';
    }
}

if ($form === null && $action === 'edit') {
    $form = $attractions->find((int) ($_GET['id'] ?? 0));
    if ($form === null) {
        Session::flash('error', 'Obyekt topilmadi.');
        Response::redirect('attractions.php');
    }
}
if ($form === null && $action === 'create') {
    $form = [
        'id'          => 0,
        'region_id'   => (string) ($_GET['region_id'] ?? ''),
        'category_id' => '',
        'name'        => '',
        'description' => '',
    ];
}

/* ------------------------------ Forma ------------------------------ */
if ($form !== null):
    $isEdit = (int) $form['id'] > 0;
    if ($regionOptions === []) {
        Session::flash('error', 'Avval kamida bitta hudud qo‘shing — obyekt hududga biriktiriladi.');
        Response::redirect('regions.php?action=create');
    }
    render_header($isEdit ? 'Obyektni tahrirlash' : 'Yangi obyekt', 'attractions');
    ?>
<div class="page-head">
  <div>
    <p class="eyebrow"><a href="attractions.php">OBYEKTLAR</a> / <?= $isEdit ? 'TAHRIRLASH' : 'YANGI' ?></p>
    <h1><?= $isEdit ? e($form['name']) : 'Yangi turistik obyekt' ?></h1>
  </div>
</div>

<form method="post" action="attractions.php" class="card form form-grid" novalidate>
  <?= Csrf::field() ?>
  <input type="hidden" name="action" value="save">
  <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
  <input type="hidden" name="return_region_id" value="<?= (int) ($_GET['region_id'] ?? $_POST['return_region_id'] ?? 0) ?>">

  <label>Hudud *
    <select name="region_id" required<?= invalid_attr($errors, 'region_id') ?>>
      <option value="">— Hududni tanlang —</option>
      <?php foreach ($regionOptions as $value => $label): ?>
        <option value="<?= (int) $value ?>"<?= (string) $value === (string) $form['region_id'] ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <?= field_error($errors, 'region_id') ?>
  </label>
  <label>Tur *
    <select name="category_id" required<?= invalid_attr($errors, 'category_id') ?>>
      <option value="">— Turni tanlang —</option>
      <?php foreach ($categoryOptions as $value => $label): ?>
        <option value="<?= (int) $value ?>"<?= (string) $value === (string) $form['category_id'] ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <?= field_error($errors, 'category_id') ?>
  </label>
  <label class="span-2">Obyekt nomi *
    <input name="name" value="<?= e($form['name']) ?>" maxlength="150" required placeholder="Masalan: Registon"<?= invalid_attr($errors, 'name') ?>>
    <?= field_error($errors, 'name') ?>
  </label>
  <label class="span-2"><span>Tavsif <span class="muted">(ixtiyoriy)</span></span>
    <textarea name="description" rows="4" maxlength="1000"<?= invalid_attr($errors, 'description') ?>><?= e($form['description'] ?? '') ?></textarea>
    <?= field_error($errors, 'description') ?>
  </label>

  <div class="span-2 form-actions">
    <button type="submit" class="btn"><?= $isEdit ? 'O‘zgarishlarni saqlash' : 'Obyektni qo‘shish' ?></button>
    <a class="btn btn-ghost" href="attractions.php">Bekor qilish</a>
  </div>
</form>
<?php
    render_footer();
    exit;
endif;

/* ------------------------------ Ro'yxat ------------------------------ */
$filterRegion = (int) ($_GET['region_id'] ?? 0);
if ($filterRegion > 0 && !isset($regionOptions[$filterRegion])) {
    $filterRegion = 0;
}
$list = $attractions->allWithRelations($filterRegion ?: null);

render_header('Turistik obyektlar', 'attractions');
?>
<div class="page-head">
  <div>
    <p class="eyebrow">TURISTIK OBYEKTLAR</p>
    <h1>Obyektlar <span class="muted">(<?= count($list) ?>)</span></h1>
  </div>
  <div class="actions">
    <a class="btn" href="attractions.php?action=create<?= $filterRegion ? '&amp;region_id=' . $filterRegion : '' ?>">+ Obyekt qo‘shish</a>
  </div>
</div>

<form method="get" class="filter-bar" data-autosubmit>
  <label>Hudud bo‘yicha:
    <select name="region_id">
      <option value="">Barcha hududlar</option>
      <?php foreach ($regionOptions as $value => $label): ?>
        <option value="<?= (int) $value ?>"<?= (int) $value === $filterRegion ? ' selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <noscript><button type="submit" class="btn btn-small">Ko‘rsatish</button></noscript>
</form>

<div class="card table-wrap">
  <table class="table">
    <thead>
      <tr><th>Obyekt</th><th>Hudud</th><th>Tur</th><th class="right">Amallar</th></tr>
    </thead>
    <tbody>
    <?php if ($list === []): ?>
      <tr><td colspan="4" class="muted">Obyektlar topilmadi.</td></tr>
    <?php endif; ?>
    <?php foreach ($list as $a): ?>
      <tr>
        <td><b><?= e($a['name']) ?></b><?php if (!empty($a['description'])): ?><br><small class="muted"><?= e(mb_strimwidth($a['description'], 0, 90, '…')) ?></small><?php endif; ?></td>
        <td><?= e($a['region_name']) ?></td>
        <td><span class="tag tag-<?= e($a['category_slug']) ?>"><?= e($a['category_name']) ?></span></td>
        <td class="right nowrap">
          <a class="btn btn-small btn-ghost" href="attractions.php?action=edit&amp;id=<?= (int) $a['id'] ?><?= $filterRegion ? '&amp;region_id=' . $filterRegion : '' ?>">Tahrirlash</a>
          <form method="post" action="attractions.php" class="inline" data-confirm="“<?= e($a['name']) ?>” obyekti o‘chirilsinmi?">
            <?= Csrf::field() ?>
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
            <input type="hidden" name="return_region_id" value="<?= $filterRegion ?>">
            <button type="submit" class="btn btn-small btn-danger">O‘chirish</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php render_footer();
