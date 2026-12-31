<?php

declare(strict_types=1);

namespace App;

use Throwable;

/**
 * Javob qaytarish uchun yordamchi metodlar (JSON va redirect).
 */
final class Response
{
    public static function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /** Server xatosi: tafsilot logga yoziladi, foydalanuvchiga umumiy xabar boradi. */
    public static function serverError(Throwable $error, string $message = 'Serverda xatolik yuz berdi. Keyinroq urinib ko‘ring.'): void
    {
        error_log('[MEROS] ' . get_class($error) . ': ' . $error->getMessage());

        $payload = ['success' => false, 'message' => $message];
        if (Config::get('app.debug')) {
            $payload['debug'] = $error->getMessage();
        }
        self::json($payload, 500);
    }

    public static function redirect(string $url): void
    {
        header('Location: ' . $url, true, 303);
        exit;
    }

    public static function methodNotAllowed(array $allowed): void
    {
        header('Allow: ' . implode(', ', $allowed));
        self::json(['success' => false, 'message' => 'Bu manzil faqat ' . implode(', ', $allowed) . ' so‘rovini qabul qiladi.'], 405);
    }
}
