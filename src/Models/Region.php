<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Hududlar (viloyatlar) modeli.
 */
final class Region extends Model
{
    protected static string $table = 'regions';

    /** Admin formasidan keladigan maydonlar */
    public const FIELDS = ['name', 'city', 'description', 'image_url', 'image_alt', 'image_tag', 'sort_order'];

    /**
     * Saytdagi ro'yxat uchun qidiruv va filtr.
     * Qidiruv: hudud nomi, markaz shahri, tavsif va obyekt nomlari bo'yicha.
     * Filtr: hududda shu turdagi (masalan, "nature") kamida bitta obyekt bo'lsa.
     * Har bir hududga uning obyektlari va turlari biriktiriladi.
     */
    public function search(string $query = '', string $categorySlug = ''): array
    {
        $where = [];
        $params = [];

        if ($query !== '') {
            $like = '%' . self::likePattern($query) . '%';
            $where[] = '(r.name LIKE :q1 OR r.city LIKE :q2 OR r.description LIKE :q3
                        OR EXISTS (SELECT 1 FROM attractions a WHERE a.region_id = r.id AND a.name LIKE :q4))';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
        }

        if ($categorySlug !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM attractions a2
                                JOIN categories c2 ON c2.id = a2.category_id
                                WHERE a2.region_id = r.id AND c2.slug = :category)';
            $params['category'] = $categorySlug;
        }

        $sql = 'SELECT r.id, r.name, r.city, r.description, r.image_url, r.image_alt, r.image_tag, r.sort_order
                FROM regions r'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY r.sort_order, r.id';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $regions = $stmt->fetchAll();

        return $this->attachAttractions($regions);
    }

    /** Admin panel ro'yxati: har bir hududdagi obyektlar soni bilan. */
    public function allWithStats(): array
    {
        return $this->db->query(
            'SELECT r.*, COUNT(a.id) AS attraction_count
             FROM regions r
             LEFT JOIN attractions a ON a.region_id = r.id
             GROUP BY r.id
             ORDER BY r.sort_order, r.id'
        )->fetchAll();
    }

    /** Select uchun: [id => nom] */
    public function options(): array
    {
        $rows = $this->db->query('SELECT id, name FROM regions ORDER BY sort_order, id')->fetchAll();
        return array_column($rows, 'name', 'id');
    }

    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM regions WHERE name = :name AND id <> :id');
        $stmt->execute(['name' => $name, 'id' => $exceptId ?? 0]);
        return $stmt->fetchColumn() !== false;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO regions (name, city, description, image_url, image_alt, image_tag, sort_order)
             VALUES (:name, :city, :description, :image_url, :image_alt, :image_tag, :sort_order)'
        );
        $stmt->execute($this->only($data));
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE regions
             SET name = :name, city = :city, description = :description, image_url = :image_url,
                 image_alt = :image_alt, image_tag = :image_tag, sort_order = :sort_order
             WHERE id = :id'
        );
        $stmt->execute($this->only($data) + ['id' => $id]);
    }

    private function only(array $data): array
    {
        $values = [];
        foreach (self::FIELDS as $field) {
            $values[$field] = $data[$field] ?? '';
        }
        $values['sort_order'] = (int) $values['sort_order'];
        return $values;
    }

    private function attachAttractions(array $regions): array
    {
        if ($regions === []) {
            return [];
        }

        $ids = array_map('intval', array_column($regions, 'id'));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "SELECT a.id, a.region_id, a.name, a.description, c.slug AS category, c.name AS category_name
             FROM attractions a
             JOIN categories c ON c.id = a.category_id
             WHERE a.region_id IN ($placeholders)
             ORDER BY a.id"
        );
        $stmt->execute($ids);

        $byRegion = [];
        foreach ($stmt->fetchAll() as $row) {
            $byRegion[(int) $row['region_id']][] = [
                'id'            => (int) $row['id'],
                'name'          => $row['name'],
                'description'   => $row['description'],
                'category'      => $row['category'],
                'category_name' => $row['category_name'],
            ];
        }

        foreach ($regions as &$region) {
            $region['id'] = (int) $region['id'];
            $region['sort_order'] = (int) $region['sort_order'];
            $region['attractions'] = $byRegion[$region['id']] ?? [];
            $region['categories'] = array_values(array_unique(array_column($region['attractions'], 'category')));
        }
        unset($region);

        return $regions;
    }

    /**
     * Foydalanuvchi matnini LIKE uchun xavfsiz qiladi.
     * % va _ belgilari oddiy belgi sifatida qidiriladi, apostrof turlari (' ` ‘ ’ ʻ ʼ)
     * esa istalgan bitta belgiga mos keladi — "Farg'ona" yozilsa ham "Farg‘ona" topiladi.
     */
    private static function likePattern(string $query): string
    {
        $escaped = addcslashes($query, '\\%_');
        return str_replace(["'", '`', '‘', '’', 'ʻ', 'ʼ'], '_', $escaped);
    }
}
