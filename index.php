<?php

declare(strict_types=1);

require __DIR__ . '/includes/admin.php';

use App\Auth;
use App\Models\Attraction;
use App\Models\Category;
use App\Models\ContactRequest;
use App\Models\Region;

Auth::requireLogin();

$messages = new ContactRequest();
$statusCounts = $messages->countByStatus();
$stats = [
    ['Hududlar', (new Region())->count(), 'regions.php'],
    ['Turistik obyektlar', (new Attraction())->count(), 'attractions.php'],
    ['Yangi xabarlar', $statusCounts['new'], 'messages.php?status=new'],
    ['Jami xabarlar', array_sum($statusCounts), 'messages.php'],
];
$categories = (new Category())->allWithRegionCounts();
$latest = $messages->all(null, 5);

render_header('Bosh panel', 'dashboard');
?>
<div class="page-head">
  <div>
    <p class="eyebrow">BOSH PANEL</p>
    <h1>Xush kelibsiz, <?= e(Auth::user()['full_name'] ?: Auth::user()['username']) ?></h1>
  </div>
  <div class="actions">
    <a class="btn" href="regions.php?action=create">+ Hudud qo‘shish</a>
    <a class="btn btn-ghost" href="attractions.php?action=create">+ Obyekt qo‘shish</a>
  </div>
</div>

<div class="stats">
  <?php foreach ($stats as [$label, $value, $href]): ?>
    <a class="stat card" href="<?= e($href) ?>"><b><?= (int) $value ?></b><span><?= e($label) ?></span></a>
  <?php endforeach; ?>
</div>

<div class="grid-2">
  <section class="card">
    <h2>So‘nggi xabarlar</h2>
    <?php if ($latest === []): ?>
      <p class="muted">Hozircha xabar yo‘q. Saytdagi aloqa formasidan yuborilgan xabarlar shu yerda chiqadi.</p>
    <?php else: ?>
      <ul class="message-list">
        <?php foreach ($latest as $m): ?>
          <li>
            <div><b><?= e($m['name']) ?></b> <span class="status status-<?= e($m['status']) ?>"><?= e(ContactRequest::STATUSES[$m['status']]) ?></span></div>
            <p><?= e(mb_strimwidth($m['message'], 0, 120, '…')) ?></p>
            <small class="muted"><?= format_date($m['created_at']) ?><?= $m['region_name'] ? ' · ' . e($m['region_name']) : '' ?></small>
          </li>
        <?php endforeach; ?>
      </ul>
      <a href="messages.php">Barcha xabarlar →</a>
    <?php endif; ?>
  </section>

  <section class="card">
    <h2>Turlar bo‘yicha hududlar</h2>
    <p class="muted small">Saytdagi filtr tugmalari shu ma’lumotdan yasaladi: hududda shu turdagi kamida bitta obyekt bo‘lsa, u filtrda chiqadi.</p>
    <table class="table">
      <thead><tr><th>Tur</th><th>Hududlar soni</th></tr></thead>
      <tbody>
        <?php foreach ($categories as $c): ?>
          <tr><td><?= e($c['name']) ?></td><td><?= (int) $c['region_count'] ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </section>
</div>
<?php render_footer();
