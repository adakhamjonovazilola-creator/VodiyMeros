<?php

declare(strict_types=1);

require __DIR__ . '/includes/admin.php';

use App\Auth;
use App\Csrf;
use App\Models\Admin;
use App\Response;
use App\Session;
use App\Validator;

Auth::requireLogin();

$errors = [];

if (is_post()) {
    verify_csrf_or_redirect('password.php');

    $admins = new Admin();
    $admin = $admins->find(Auth::user()['id']);

    $v = new Validator($_POST);
    $v->required('current_password', 'Joriy parol')
      ->required('new_password', 'Yangi parol')->length('new_password', 'Yangi parol', 8, 72)
      ->required('new_password_confirm', 'Parolni takrorlash')
      ->same('new_password_confirm', 'new_password', 'Takrorlangan parol');

    if (!$v->hasError('current_password')
        && ($admin === null || !password_verify($v->get('current_password'), $admin['password_hash']))) {
        $v->addError('current_password', 'Joriy parol noto‘g‘ri.');
    }

    if (!$v->fails()) {
        $admins->updatePassword((int) $admin['id'], $v->get('new_password'));
        Session::regenerate();
        Session::flash('success', 'Parol muvaffaqiyatli o‘zgartirildi.');
        Response::redirect('index.php');
    }
    $errors = $v->errors();
}

render_header('Parolni o‘zgartirish', 'password');
?>
<div class="page-head">
  <div>
    <p class="eyebrow">XAVFSIZLIK</p>
    <h1>Parolni o‘zgartirish</h1>
  </div>
</div>

<form method="post" class="card form narrow" novalidate>
  <?= Csrf::field() ?>
  <label>Joriy parol
    <input type="password" name="current_password" autocomplete="current-password" required<?= invalid_attr($errors, 'current_password') ?>>
    <?= field_error($errors, 'current_password') ?>
  </label>
  <label><span>Yangi parol <span class="muted">(kamida 8 ta belgi)</span></span>
    <input type="password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password" required<?= invalid_attr($errors, 'new_password') ?>>
    <?= field_error($errors, 'new_password') ?>
  </label>
  <label>Yangi parolni takrorlang
    <input type="password" name="new_password_confirm" maxlength="72" autocomplete="new-password" required<?= invalid_attr($errors, 'new_password_confirm') ?>>
    <?= field_error($errors, 'new_password_confirm') ?>
  </label>
  <div class="form-actions"><button type="submit" class="btn">Parolni saqlash</button></div>
</form>
<?php render_footer();
