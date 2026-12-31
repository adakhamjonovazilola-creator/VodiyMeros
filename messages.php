<?php
/**
 * Aloqa so'rovlari:
 *   GET  messages.php[?status=new]   — ro'yxat (holat bo'yicha filtr)
 *   POST messages.php action=status  — holatni o'zgartirish (yangi / o'qilgan / javob berilgan)
 *   POST messages.php action=delete  — o'chirish
 */

declare(strict_types=1);

require __DIR__ . '/includes/admin.php';

use App\Auth;
use App\Csrf;
use App\Models\ContactRequest;
use App\Response;
use App\Session;

Auth::requireLogin();

$messages = new ContactRequest();
$status = (string) ($_GET['status'] ?? '');
if (!array_key_exists($status, ContactRequest::STATUSES)) {
    $status = '';
}
$listUrl = 'messages.php' . ($status !== '' ? '?status=' . $status : '');

if (is_post()) {
    verify_csrf_or_redirect($listUrl);
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'status') {
        $newStatus = (string) ($_POST['status'] ?? '');
        if ($messages->updateStatus($id, $newStatus)) {
            Session::flash('success', 'Xabar holati “' . ContactRequest::STATUSES[$newStatus] . '” ga o‘zgartirildi.');
        } elseif (!array_key_exists($newStatus, ContactRequest::STATUSES)) {
            Session::flash('error', 'Noto‘g‘ri holat tanlandi.');
        }
    } elseif ($action === 'delete') {
        if ($messages->delete($id)) {
            Session::flash('success', 'Xabar o‘chirildi.');
        } else {
            Session::flash('error', 'Xabar topilmadi yoki allaqachon o‘chirilgan.');
        }
    }
    Response::redirect($listUrl);
}

$counts = $messages->countByStatus();
$list = $messages->all($status !== '' ? $status : null);

render_header('Xabarlar', 'messages');
?>
<div class="page-head">
  <div>
    <p class="eyebrow">ALOQA SO‘ROVLARI</p>
    <h1>Xabarlar <span class="muted">(<?= count($list) ?>)</span></h1>
  </div>
</div>

<nav class="tabs" aria-label="Holat bo‘yicha filtr">
  <a href="messages.php"<?= $status === '' ? ' class="active"' : '' ?>>Barchasi <span><?= array_sum($counts) ?></span></a>
  <?php foreach (ContactRequest::STATUSES as $key => $label): ?>
    <a href="messages.php?status=<?= e($key) ?>"<?= $status === $key ? ' class="active"' : '' ?>><?= e($label) ?> <span><?= $counts[$key] ?></span></a>
  <?php endforeach; ?>
</nav>

<?php if ($list === []): ?>
  <div class="card"><p class="muted">Bu bo‘limda xabar yo‘q.</p></div>
<?php endif; ?>

<?php foreach ($list as $m): ?>
  <article class="card message<?= $m['status'] === 'new' ? ' is-new' : '' ?>">
    <header>
      <div>
        <b><?= e($m['name']) ?></b>
        <a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a>
        <?php if ($m['region_name']): ?><span class="tag"><?= e($m['region_name']) ?></span><?php endif; ?>
      </div>
      <small class="muted"><?= format_date($m['created_at']) ?></small>
    </header>
    <p><?= nl2br(e($m['message'])) ?></p>
    <footer>
      <form method="post" action="<?= e($listUrl) ?>" class="inline" data-autosubmit>
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="status">
        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
        <label class="inline-label">Holati:
          <select name="status">
            <?php foreach (ContactRequest::STATUSES as $key => $label): ?>
              <option value="<?= e($key) ?>"<?= $m['status'] === $key ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <noscript><button type="submit" class="btn btn-small">Saqlash</button></noscript>
      </form>
      <form method="post" action="<?= e($listUrl) ?>" class="inline" data-confirm="<?= e($m['name']) ?> yuborgan xabar o‘chirilsinmi?">
        <?= Csrf::field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
        <button type="submit" class="btn btn-small btn-danger">O‘chirish</button>
      </form>
    </footer>
  </article>
<?php endforeach; ?>
<?php render_footer();
