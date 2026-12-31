<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Obyekt turlari: tarixiy, tabiat, madaniyat.
 */
final class Category extends Model
{
    protected static string $table = 'categories';

    public function all(): array
    {
        return $this->db->query('SELECT id, slug, name FROM categories ORDER BY sort_order, id')->fetchAll();
    }

    /** Saytdagi filtr tugmalari uchun: har bir turda nechta hudud borligi bilan. */
    public function allWithRegionCounts(): array
    {
        $rows = $this->db->query(
            'SELECT c.id, c.slug, c.name, COUNT(DISTINCT a.region_id) AS region_count
             FROM categories c
             LEFT JOIN attractions a ON a.category_id = c.id
             GROUP BY c.id, c.slug, c.name, c.sort_order
             ORDER BY c.sort_order, c.id'
        )->fetchAll();

        return array_map(static function (array $row): array {
            $row['id'] = (int) $row['id'];
            $row['region_count'] = (int) $row['region_count'];
            return $row;
        }, $rows);
    }

    /** Select uchun: [id => nom] */
    public function options(): array
    {
        return array_column($this->all(), 'name', 'id');
    }
}
