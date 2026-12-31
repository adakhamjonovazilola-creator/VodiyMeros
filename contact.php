<?php
/**
 * POST contact.php — aloqa formasi.
 *
 * Ma'lumotlar serverda tekshiriladi (validatsiya) va MySQL dagi contact_requests jadvaliga yoziladi.
 * AJAX so'rovga JSON qaytaradi:
 *   201 {"success":true,  "message":"..."}
 *   422 {"success":false, "message":"...", "errors":{"email":"..."}}
 * JavaScript o'chirilgan brauzerda oddiy forma yuborilsa, natija HTML sahifa sifatida ko'rsatiladi.
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

use App\Config;
use App\Models\ContactRequest;
use App\Models\Region;
use App\Response;
use App\Session;
use App\Validator;

$wantsJson = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
    || strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;

/** Javobni so'rov turiga qarab JSON yoki HTML ko'rinishida qaytaradi. */
$respond = static function (bool $success, string $message, int $status, array $errors = []) use ($wantsJson): void {
    if ($wantsJson) {
        Response::json(['success' => $success, 'message' => $message, 'errors' => (object) $errors], $status);
    }

    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    $title = $success ? 'Xabaringiz yuborildi' : 'Xabar yuborilmadi';
    echo '<!DOCTYPE html><html lang="uz"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<title>' . e($title) . ' — MEROS</title>'
        . '<style>body{font-family:system-ui,sans-serif;background:#f5f5ef;color:#17251f;display:grid;place-items:center;min-height:100vh;margin:0;padding:20px}'
        . 'main{background:#fff;max-width:480px;padding:36px;box-shadow:0 22px 60px #13251b12}'
        . 'h1{font-size:24px;margin:0 0 12px}ul{color:#a23b2a;padding-left:20px}a{color:#173d30;font-weight:600}</style>'
        . '</head><body><main><h1>' . e($title) . '</h1><p>' . e($message) . '</p>';
    if ($errors) {
        echo '<ul>';
        foreach ($errors as $error) {
            echo '<li>' . e($error) . '</li>';
        }
        echo '</ul>';
    }
    echo '<p><a href="index.html#contact">← Saytga qaytish</a></p></main></body></html>';
    exit;
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    $respond(false, 'Bu manzil faqat POST so‘rovini qabul qiladi. Formani saytdagi “Aloqa” bo‘limidan yuboring.', 405);
}

// Spam-botlar uchun "tuzoq" maydon: odam uni ko'rmaydi va to'ldirmaydi
if (trim((string) ($_POST['website'] ?? '')) !== '') {
    $respond(true, 'Rahmat! Xabaringiz qabul qilindi.', 200);
}

// Juda tez-tez yuborishni cheklash
$cooldown = (int) Config::get('app.contact_cooldown', 30);
$lastSentAt = (int) Session::get('contact_last_sent_at', 0);
$wait = $cooldown - (time() - $lastSentAt);
if ($wait > 0) {
    $respond(false, "Siz hozirgina xabar yubordingiz. Iltimos, {$wait} soniyadan keyin qayta urinib ko‘ring.", 429);
}

$validator = new Validator($_POST);
$validator
    ->required('name', 'Ism')->length('name', 'Ism', 2, 100)
    ->required('email', 'Email')->length('email', 'Email', 5, 150)->email('email', 'Email')
    ->required('message', 'Xabar')->length('message', 'Xabar', 10, 2000)
    ->integer('region_id', 'Hudud', 1);

try {
    $regionId = $validator->get('region_id') === '' ? null : (int) $validator->get('region_id');
    if ($regionId !== null && !$validator->hasError('region_id') && !(new Region())->exists($regionId)) {
        $validator->addError('region_id', 'Tanlangan hudud topilmadi.');
    }

    if ($validator->fails()) {
        $respond(false, 'Formada xatolar bor. Iltimos, belgilangan maydonlarni tuzatib, qayta yuboring.', 422, $validator->errors());
    }

    (new ContactRequest())->create([
        'region_id'  => $regionId,
        'name'       => $validator->get('name'),
        'email'      => $validator->get('email'),
        'message'    => $validator->get('message'),
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
    ]);
    Session::set('contact_last_sent_at', time());

    $respond(true, 'Rahmat! Xabaringiz saqlandi. Tez orada siz bilan bog‘lanamiz.', 201);
} catch (Throwable $error) {
    error_log('[MEROS] contact.php: ' . $error->getMessage());
    $respond(false, 'Xabarni saqlab bo‘lmadi: ma’lumotlar bazasiga ulanishda xatolik. XAMPP da MySQL yoqilganini tekshiring.', 500);
}
