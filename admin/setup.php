<?php
/**
 * Birinchi administratorni yaratish.
 * Bazada birorta ham admin bo'lmagandagina ishlaydi; admin yaratilgach, bu sahifa yopiladi.
 */

declare(strict_types=1);

require __DIR__ . '/includes/admin.php';

use App\Auth;
use App\Csrf;
use App\Models\Admin;
use App\Response;
use App\Session;
use App\Validator;

$admins = new Admin();
if ($admins->count() > 0) {
    Response::redirect(Auth::check() ? 'index.php' : 'login.php');
}

$errors = [];
$old = ['username' => 'admin', 'full_name' => ''];

if (is_post()) {
    verify_csrf_or_redirect('setup.php');

    $v = new Validator($_POST);
    $v->required('username', 'Login')->length('username', 'Login', 3, 50)
      ->length('full_name', 'Ism-familiya', 2, 100)
      ->required('password', 'Parol')->length('password', 'Parol', 8, 72)
      ->required('password_confirm', 'Parolni takrorlash')
      ->same('password_confirm', 'password', 'Takrorlangan parol');

    if (!$v->hasError('username') && !preg_match('/^[A-Za-z0-9_.-]+$/', $v->get('username'))) {
        $v->addError('username', 'Login faqat lotin harflari, raqamlar va _ . - belgilaridan iborat bo‘lishi mumkin.');
    }

    $old = ['username' => $v->get('username'), 'full_name' => $v->get('full_name')];

    if (!$v->fails()) {
        $admins->create($v->get('username'), $v->get('password'), $v->get('full_name'));
        Auth::attempt($v->get('username'), $v->get('password'));
        Session::flash('success', 'Administrator yaratildi. Admin panelga xush kelibsiz!');
        Response::redirect('index.php');
    }
    $errors = $v->errors();
}

render_header('Birinchi sozlash');
?>
<section class="auth-card card">
  <p class="eyebrow">BIRINCHI SOZLASH</p>
  <h1>Administrator yaratish</h1>
  <p class="muted">Bazada hali administrator yo‘q. Admin panelga kirish uchun login va parol o‘ylab toping.
     Bu sahifa faqat bir marta ochiladi.</p>

  <form method="post" class="form" novalidate>
    <?= Csrf::field() ?>
    <label>Login
      <input name="username" value="<?= e($old['username']) ?>" maxlength="50" autocomplete="username" required<?= invalid_attr($errors, 'username') ?>>
      <?= field_error($errors, 'username') ?>
    </label>
    <label><span>Ism-familiya <span class="muted">(ixtiyoriy)</span></span>
      <input name="full_name" value="<?= e($old['full_name']) ?>" maxlength="100"<?= invalid_attr($errors, 'full_name') ?>>
      <?= field_error($errors, 'full_name') ?>
    </label>
    <label><span>Parol <span class="muted">(kamida 8 ta belgi)</span></span>
      <input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required<?= invalid_attr($errors, 'password') ?>>
      <?= field_error($errors, 'password') ?>
    </label>
    <label>Parolni takrorlang
      <input type="password" name="password_confirm" maxlength="72" autocomplete="new-password" required<?= invalid_attr($errors, 'password_confirm') ?>>
      <?= field_error($errors, 'password_confirm') ?>
    </label>
    <button type="submit" class="btn">Yaratish va kirish</button>
  </form>
</section>
<?php render_footer();
