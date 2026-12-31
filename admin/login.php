<?php

declare(strict_types=1);

require __DIR__ . '/includes/admin.php';

use App\Auth;
use App\Csrf;
use App\Models\Admin;
use App\Response;

if ((new Admin())->count() === 0) {
    Response::redirect('setup.php');
}
if (Auth::check()) {
    Response::redirect('index.php');
}

$error = '';
$username = '';

if (is_post()) {
    verify_csrf_or_redirect('login.php');
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $wait = Auth::lockoutRemaining();
    if ($wait > 0) {
        $error = "Juda ko‘p noto‘g‘ri urinish. {$wait} soniyadan keyin qayta urinib ko‘ring.";
    } elseif ($username === '' || $password === '') {
        $error = 'Login va parolni kiriting.';
    } elseif (Auth::attempt($username, $password)) {
        Response::redirect('index.php');
    } else {
        $error = 'Login yoki parol noto‘g‘ri.';
    }
}

render_header('Kirish');
?>
<section class="auth-card card">
  <p class="eyebrow">MEROS · ADMIN</p>
  <h1>Admin panelga kirish</h1>
  <?php if ($error !== ''): ?>
    <div class="flash flash-error" role="alert"><?= e($error) ?></div>
  <?php endif; ?>
  <form method="post" class="form" novalidate>
    <?= Csrf::field() ?>
    <label>Login
      <input name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus>
    </label>
    <label>Parol
      <input type="password" name="password" autocomplete="current-password" required>
    </label>
    <button type="submit" class="btn">Kirish</button>
  </form>
  <p class="muted small"><a href="../index.html">← Saytga qaytish</a></p>
</section>
<?php render_footer();
