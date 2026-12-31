<?php
/**
 * Har bir PHP sahifa boshida ulanadigan fayl:
 * klasslarni avtomatik yuklash, sozlamalar va yordamchi funksiyalar.
 */

declare(strict_types=1);

mb_internal_encoding('UTF-8');
date_default_timezone_set('Asia/Tashkent');

// App\Models\Region  →  src/Models/Region.php
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

App\Config::load(dirname(__DIR__) . '/config/config.php');

// Xatolar foydalanuvchiga emas, server logiga yoziladi
ini_set('display_errors', App\Config::get('app.debug') ? '1' : '0');
ini_set('log_errors', '1');

/** HTML ichida xavfsiz chiqarish (XSS dan himoya). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
