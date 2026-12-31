<?php
/**
 * GET api/categories.php
 *
 * Saytdagi filtr tugmalari uchun obyekt turlari va har bir turdagi hududlar soni.
 */

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Models\Category;
use App\Response;

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::methodNotAllowed(['GET']);
}

try {
    Response::json([
        'success' => true,
        'data'    => (new Category())->allWithRegionCounts(),
    ]);
} catch (Throwable $error) {
    Response::serverError($error, 'Ma’lumotlar bazasiga ulanib bo‘lmadi. XAMPP da MySQL yoqilganini tekshiring.');
}
