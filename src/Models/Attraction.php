<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Turistik obyektlar modeli (masalan: Registon, Chorvoq suv ombori).
 */
final class Attraction extends Model
{
    protected static string $table = 'attractions';

    /** Admin ro'yxati: hudud va tur nomlari bilan, ixtiyoriy hudud bo'yicha filtr. */
    public function allWithRelations(?int $regionId = null): array
    {
        $sql = 'SELECT a.*, r.name AS region_name, c.name AS category_name, c.slug AS category_slug
                FROM attractions a
                JOIN regions r ON r.id = a.region_id
                JOIN categories c ON c.id = a.category_id';
        $params = [];
        if ($regionId !== null) {
            $sql .= ' WHERE a.region_id = :region_id';
            $params['region_id'] = $regionId;
        }
        $sql .= ' ORDER BY r.sort_order, r.id, a.name';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Bitta hududda bir xil nomli ikkita obyekt bo'lmasligi kerak. */
    public function nameExistsInRegion(string $name, int $regionId, ?int $exceptId = null): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM attractions WHERE name = :name AND region_id = :region_id AND id <> :id'
        );
        $stmt->execute(['name' => $name, 'region_id' => $regionId, 'id' => $exceptId ?? 0]);
        return $stmt->fetchColumn() !== false;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO attractions (region_id, category_id, name, description)
             VALUES (:region_id, :category_id, :name, :description)'
        );
        $stmt->execute($this->only($data));
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE attractions
             SET region_id = :region_id, category_id = :category_id, name = :name, description = :description
             WHERE id = :id'
        );
        $stmt->execute($this->only($data) + ['id' => $id]);
    }

    private function only(array $data): array
    {
        $description = trim((string) ($data['description'] ?? ''));
        return [
            'region_id'   => (int) $data['region_id'],
            'category_id' => (int) $data['category_id'],
            'name'        => (string) $data['name'],
            'description' => $description === '' ? null : $description,
        ];
    }
}
