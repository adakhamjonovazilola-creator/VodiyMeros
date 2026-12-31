<?php

declare(strict_types=1);

namespace App;

/**
 * Server tomonidagi validatsiya.
 *
 *   $v = new Validator($_POST);
 *   $v->required('name', 'Ism')->length('name', 'Ism', 2, 100)->email('email', 'Email');
 *   if ($v->fails()) { $errors = $v->errors(); }
 *
 * Har bir maydon uchun faqat birinchi xato saqlanadi.
 * Bo'sh qoldirilgan ixtiyoriy maydonlar faqat required() bilan tekshiriladi.
 */
final class Validator
{
    private array $data = [];
    private array $errors = [];

    public function __construct(array $data)
    {
        foreach ($data as $key => $value) {
            $this->data[$key] = is_string($value) ? trim($value) : $value;
        }
    }

    public function get(string $field, $default = '')
    {
        $value = $this->data[$field] ?? $default;
        return is_string($value) ? $value : $default;
    }

    public function required(string $field, string $label): self
    {
        if ($this->isEmpty($field)) {
            $this->addError($field, "{$label} maydoni to‘ldirilishi shart.");
        }
        return $this;
    }

    public function length(string $field, string $label, int $min, int $max): self
    {
        if ($this->isEmpty($field)) {
            return $this;
        }
        $length = mb_strlen($this->get($field));
        if ($length < $min) {
            $this->addError($field, "{$label} kamida {$min} ta belgidan iborat bo‘lishi kerak.");
        } elseif ($length > $max) {
            $this->addError($field, "{$label} {$max} ta belgidan oshmasligi kerak.");
        }
        return $this;
    }

    public function email(string $field, string $label): self
    {
        if (!$this->isEmpty($field) && filter_var($this->get($field), FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, "{$label} manzili noto‘g‘ri. Masalan: name@example.com");
        }
        return $this;
    }

    /** Faqat http:// yoki https:// bilan boshlanadigan manzillar (javascript: kabi xavfli havolalar o'tmaydi). */
    public function url(string $field, string $label): self
    {
        if ($this->isEmpty($field)) {
            return $this;
        }
        $value = $this->get($field);
        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
        if (filter_var($value, FILTER_VALIDATE_URL) === false || !in_array($scheme, ['http', 'https'], true)) {
            $this->addError($field, "{$label} http:// yoki https:// bilan boshlanadigan to‘g‘ri manzil bo‘lishi kerak.");
        }
        return $this;
    }

    public function integer(string $field, string $label, int $min = 0, int $max = PHP_INT_MAX): self
    {
        if ($this->isEmpty($field)) {
            return $this;
        }
        $options = ['options' => ['min_range' => $min, 'max_range' => $max]];
        if (filter_var($this->get($field), FILTER_VALIDATE_INT, $options) === false) {
            $this->addError($field, "{$label} {$min} va {$max} oralig‘idagi butun son bo‘lishi kerak.");
        }
        return $this;
    }

    public function in(string $field, string $label, array $allowed): self
    {
        if (!$this->isEmpty($field) && !in_array($this->get($field), $allowed, true)) {
            $this->addError($field, "{$label} uchun noto‘g‘ri qiymat tanlandi.");
        }
        return $this;
    }

    public function same(string $field, string $otherField, string $label): self
    {
        if ($this->get($field) !== $this->get($otherField)) {
            $this->addError($field, "{$label} mos kelmadi.");
        }
        return $this;
    }

    public function addError(string $field, string $message): self
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
        return $this;
    }

    public function hasError(string $field): bool
    {
        return isset($this->errors[$field]);
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function errors(): array
    {
        return $this->errors;
    }

    private function isEmpty(string $field): bool
    {
        return $this->get($field) === '';
    }
}
