<?php
/**
 * Admin panelning har bir sahifasi boshida ulanadi:
 * bootstrap, sessiya, umumiy yordamchi funksiyalar va sahifa shabloni (header/footer).
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/src/bootstrap.php';

use App\Auth;
use App\Csrf;
use App\Models\ContactRequest;
use App\Response;
use App\Session;

Session::start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');

// Kutilmagan xato (masalan, MySQL o'chiq) bo'lsa, oq sahifa o'rniga tushunarli xabar
set_exception_handler(static function (Throwable $error): void {
    error_log('[MEROS admin] ' . $error->getMessage());
    http_response_code(500);
    render_header('Xatolik');
    echo '<div class="card"><h1>Server xatosi</h1><p>Ma’lumotlar bazasiga ulanib bo‘lmadi yoki so‘rov bajarilmadi.</p>'
        . '<p class="muted">XAMPP Control Panel’da <b>MySQL</b> yoqilganini va <code>database/vodiy_meros.sql</code> import qilinganini tekshiring.</p>';
    if (App\Config::get('app.debug')) {
        echo '<pre>' . e($error->getMessage()) . '</pre>';
    }
    echo '</div>';
    render_footer();
});

function is_post(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

/** POST so'rovdagi CSRF tokenni tekshiradi; noto'g'ri bo'lsa, xabar bilan orqaga qaytaradi. */
function verify_csrf_or_redirect(string $backUrl): void
{
    if (!Csrf::verify($_POST['_csrf'] ?? null)) {
        Session::flash('error', 'Xavfsizlik tokeni eskirgan. Sahifani yangilab, qayta urinib ko‘ring.');
        Response::redirect($backUrl);
    }
}

function field_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<small class="field-error">' . e($errors[$field]) . '</small>' : '';
}

function invalid_attr(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' aria-invalid="true"' : '';
}

/** Wikimedia "Special:FilePath" rasmini kichraytirilgan holda so'rash (asl fayl bir necha MB bo'lishi mumkin). */
function sized_image(string $url, int $width): string
{
    if (strpos($url, '/Special:FilePath/') === false || preg_match('/[?&]width=/', $url)) {
        return $url;
    }
    return $url . (strpos($url, '?') === false ? '?' : '&') . 'width=' . $width;
}

function format_date(?string $value): string
{
    if ($value === null || $value === '') {
        return '—';
    }
    $time = strtotime($value);
    return $time === false ? e($value) : date('d.m.Y H:i', $time);
}

function render_header(string $title, string $active = ''): void
{
    $user = Auth::user();
    $newMessages = 0;
    if ($user !== null) {
        try {
            $newMessages = (new ContactRequest())->countByStatus()['new'];
        } catch (Throwable $error) {
            $newMessages = 0;
        }
    }

    $links = [
        'dashboard'   => ['index.php', 'Bosh panel'],
        'regions'     => ['regions.php', 'Hududlar'],
        'attractions' => ['attractions.php', 'Obyektlar'],
        'messages'    => ['messages.php', 'Xabarlar'],
        'password'    => ['password.php', 'Parol'],
    ];
    ?>
<!DOCTYPE html>
<html lang="uz">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title) ?> — MEROS admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<header class="admin-topbar">
  <a class="brand" href="index.php"><span class="brand-mark">M</span><span>MEROS<small>ADMIN PANEL</small></span></a>
  <?php if ($user !== null): ?>
    <nav class="admin-nav" aria-label="Admin bo‘limlari">
      <?php foreach ($links as $key => [$href, $label]): ?>
        <a href="<?= e($href) ?>"<?= $key === $active ? ' class="active" aria-current="page"' : '' ?>>
          <?= e($label) ?><?php if ($key === 'messages' && $newMessages > 0): ?> <span class="badge"><?= $newMessages ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="admin-user">
      <a href="../index.html" target="_blank" rel="noopener">Saytni ko‘rish ↗</a>
      <span><?= e($user['full_name'] !== '' ? $user['full_name'] : $user['username']) ?></span>
      <form method="post" action="logout.php"><?= Csrf::field() ?><button type="submit" class="btn-link">Chiqish</button></form>
    </div>
  <?php endif; ?>
</header>
<main class="admin-main">
<?php
    $flash = Session::pullFlash();
    if ($flash !== null) {
        echo '<div class="flash flash-' . e($flash['type']) . '" role="status">' . e($flash['message']) . '</div>';
    }
}

function render_footer(): void
{
    ?>
</main>
<script src="assets/admin.js"></script>
</body>
</html>
<?php
}
