<?php

declare(strict_types=1);

namespace App;

/**
 * CSRF himoyasi: admin paneldagi har bir POST forma yashirin token bilan yuboriladi.
 */
final class Csrf
{
    private const KEY = '_csrf_token';

    public static function token(): string
    {
        $token = Session::get(self::KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Session::set(self::KEY, $token);
        }
        return $token;
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(self::token()) . '">';
    }

    public static function verify($token): bool
    {
        $expected = Session::get(self::KEY);
        return is_string($token) && is_string($expected) && hash_equals($expected, $token);
    }
}
