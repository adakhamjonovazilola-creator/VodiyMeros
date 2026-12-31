<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Administratorlar. Parol hech qachon ochiq holda saqlanmaydi — faqat password_hash().
 */
final class Admin extends Model
{
    protected static string $table = 'admins';

    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM admins WHERE username = :username');
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function create(string $username, string $password, string $fullName = ''): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO admins (username, password_hash, full_name) VALUES (:username, :hash, :full_name)'
        );
        $stmt->execute([
            'username'  => $username,
            'hash'      => password_hash($password, PASSWORD_DEFAULT),
            'full_name' => $fullName,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function updatePassword(int $id, string $password): void
    {
        $stmt = $this->db->prepare('UPDATE admins SET password_hash = :hash WHERE id = :id');
        $stmt->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $id]);
    }

    public function touchLastLogin(int $id): void
    {
        $stmt = $this->db->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
