<?php

declare(strict_types=1);

namespace App;

use App\Models\Admin;

/**
 * Administrator autentifikatsiyasi (sessiyaga asoslangan).
 */
final class Auth
{
    private const SESSION_KEY = 'admin';
    private const ATTEMPTS_KEY = 'login_attempts';

    public static function attempt(string $username, string $password): bool
    {
        $admins = new Admin();
        $admin = $admins->findByUsername($username);

        if ($admin === null || !password_verify($password, $admin['password_hash'])) {
            self::registerFailedAttempt();
            return false;
        }

        if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
            $admins->updatePassword((int) $admin['id'], $password);
        }

        // Sessiya fiksatsiyasi hujumidan himoya: kirishdan keyin yangi sessiya ID
        Session::regenerate();
        Session::set(self::SESSION_KEY, [
            'id'        => (int) $admin['id'],
            'username'  => $admin['username'],
            'full_name' => $admin['full_name'],
        ]);
        Session::remove(self::ATTEMPTS_KEY);
        $admins->touchLastLogin((int) $admin['id']);

        return true;
    }

    public static function check(): bool
    {
        return is_array(Session::get(self::SESSION_KEY));
    }

    public static function user(): ?array
    {
        $user = Session::get(self::SESSION_KEY);
        return is_array($user) ? $user : null;
    }

    /** Admin sahifalar boshida chaqiriladi: kirmagan foydalanuvchini login sahifasiga yuboradi. */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            Response::redirect('login.php');
        }
    }

    public static function logout(): void
    {
        Session::destroy();
    }

    /** Ko'p marta noto'g'ri parol kiritilsa, necha soniya kutish kerakligini qaytaradi (0 = bloklanmagan). */
    public static function lockoutRemaining(): int
    {
        $attempts = Session::get(self::ATTEMPTS_KEY, ['count' => 0, 'last' => 0]);
        $max = (int) Config::get('app.login_max_attempts', 5);
        $lockout = (int) Config::get('app.login_lockout_seconds', 60);

        if ($attempts['count'] < $max) {
            return 0;
        }
        $remaining = $lockout - (time() - $attempts['last']);
        if ($remaining <= 0) {
            Session::remove(self::ATTEMPTS_KEY);
            return 0;
        }
        return $remaining;
    }

    private static function registerFailedAttempt(): void
    {
        $attempts = Session::get(self::ATTEMPTS_KEY, ['count' => 0, 'last' => 0]);
        Session::set(self::ATTEMPTS_KEY, ['count' => $attempts['count'] + 1, 'last' => time()]);
    }
}
