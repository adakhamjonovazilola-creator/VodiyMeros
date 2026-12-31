<?php

declare(strict_types=1);

namespace App\Models;

use App\Database;
use PDO;

/**
 * Barcha modellar uchun umumiy (abstrakt) klass.
 * Har bir voris klass o'z jadvalini $table orqali belgilaydi
 * va find / delete / count / exists metodlarini meros qilib oladi.
 */
abstract class Model
{
    protected static string $table;

    protected PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM ' . static::$table . ' WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function exists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM ' . static::$table . ' WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetchColumn() !== false;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM ' . static::$table . ' WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function count(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM ' . static::$table)->fetchColumn();
    }
}
