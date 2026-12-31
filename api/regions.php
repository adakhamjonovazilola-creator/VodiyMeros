<?php
/**
 * GET api/regions.php?q=qidiruv&category=nature
 *
 * Hududlar ro'yxatini MySQL dan JSON ko'rinishida qaytaradi.
 *   q         — ixtiyoriy qidiruv matni (hudud, shahar, tavsif, obyekt nomi)
 *   category  — ixtiyoriy tur: history | nature | culture (yoki "all")
 */

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Models\Attraction;
use App\Models\Region;
use App\Response;

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::methodNotAllowed(['GET']);
}

$query = trim((string) ($_GET['q'] ?? ''));
$query = mb_substr($query, 0, 100);

$category = trim((string) ($_GET['category'] ?? ''));
if ($category === 'all') {
    $category = '';
}
if ($category !== '' && !preg_match('/^[a-z0-9-]{1,30}$/', $category)) {
    Response::json(['success' => false, 'message' => 'Noto‘g‘ri tur (category) qiymati.'], 422);
}

try {
    $regions = new Region();
    $items = $regions->search($query, $category);

    Response::json([
        'success' => true,
        'data'    => $items,
        'meta'    => [
            'count'             => count($items),
            'total_regions'     => $regions->count(),
            'total_attractions' => (new Attraction())->count(),
            'query'             => $query,
            'category'          => $category === '' ? 'all' : $category,
        ],
    ]);
} catch (Throwable $error) {
    Response::serverError($error, 'Ma’lumotlar bazasiga ulanib bo‘lmadi. XAMPP da MySQL yoqilganini va vodiy_meros bazasi import qilinganini tekshiring.');
}
