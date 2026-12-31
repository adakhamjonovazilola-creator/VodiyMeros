<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Aloqa formasi orqali kelgan so'rovlar.
 */
final class ContactRequest extends Model
{
    protected static string $table = 'contact_requests';

    public const STATUSES = [
        'new'      => 'Yangi',
        'read'     => 'O‘qilgan',
        'answered' => 'Javob berilgan',
    ];

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO contact_requests (region_id, name, email, message, ip_address)
             VALUES (:region_id, :name, :email, :message, :ip_address)'
        );
        $stmt->execute([
            'region_id'  => $data['region_id'] ?? null,
            'name'       => $data['name'],
            'email'      => $data['email'],
            'message'    => $data['message'],
            'ip_address' => $data['ip_address'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    /** Ro'yxat (eng yangisi birinchi), ixtiyoriy holat bo'yicha filtr va limit bilan. */
    public function all(?string $status = null, ?int $limit = null): array
    {
        $sql = 'SELECT m.*, r.name AS region_name
                FROM contact_requests m
                LEFT JOIN regions r ON r.id = m.region_id';
        $params = [];
        if ($status !== null) {
            $sql .= ' WHERE m.status = :status';
            $params['status'] = $status;
        }
        $sql .= ' ORDER BY m.created_at DESC, m.id DESC';
        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(1, $limit);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function updateStatus(int $id, string $status): bool
    {
        if (!array_key_exists($status, self::STATUSES)) {
            return false;
        }
        $stmt = $this->db->prepare('UPDATE contact_requests SET status = :status WHERE id = :id');
        $stmt->execute(['status' => $status, 'id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /** Holatlar bo'yicha sonlar: ['new' => 3, 'read' => 1, 'answered' => 0] */
    public function countByStatus(): array
    {
        $counts = array_fill_keys(array_keys(self::STATUSES), 0);
        $rows = $this->db->query('SELECT status, COUNT(*) AS total FROM contact_requests GROUP BY status')->fetchAll();
        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        return $counts;
    }
}
