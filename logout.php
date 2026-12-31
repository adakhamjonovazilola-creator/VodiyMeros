<?php

declare(strict_types=1);

require __DIR__ . '/includes/admin.php';

use App\Auth;
use App\Csrf;
use App\Response;

// Chiqish faqat CSRF tokenli POST orqali: begona sayt havolasi sizni tizimdan chiqarib yubora olmaydi
if (is_post() && Csrf::verify($_POST['_csrf'] ?? null)) {
    Auth::logout();
    Response::redirect('login.php');
}

Response::redirect('index.php');
