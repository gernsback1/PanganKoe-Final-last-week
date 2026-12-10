<?php
declare(strict_types=1);

require __DIR__ . '/app-bootstrap.php';
$userId = requireAuth();
requireOnboarding($userId);

$statement = $koneksi->prepare('SELECT name FROM users WHERE id = ?');
$statement->bind_param('i', $userId);
$statement->execute();
$userName = (string) $statement->get_result()->fetch_assoc()['name'];
$statement->close();

$today = new DateTimeImmutable('today');
$weekStart = $today->modify('monday this week');
$todayValue = $today->format('Y-m-d');
$weekValue = $weekStart->format('Y-m-d');
$slotLabels = [
    'breakfast' => 'Sarapan',
    'lunch' => 'Makan siang',
    'dinner' => 'Makan malam',
    'snack' => 'Cemilan',
];

$statement = $koneksi->prepare(
    'SELECT e.id, e.title_snapshot, e.slot, e.calories_kcal, e.protein_g, e.completed_at
     FROM meal_entries e
     INNER JOIN meal_plans p ON p.id = e.meal_plan_id
     WHERE p.user_id = ? AND p.week_start = ? AND p.status = \'active\' AND e.meal_date = ?
     ORDER BY FIELD(e.slot, \'breakfast\', \'lunch\', \'dinner\', \'snack\'), e.slot_number'
);
$statement->bind_param('iss', $userId, $weekValue, $todayValue);
$statement->execute();
$todayMeals = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
$statement->close();

$statement = $koneksi->prepare(
    'SELECT weekly_budget_idr FROM user_preferences WHERE user_id = ?'
);
$statement->bind_param('i', $userId);
$statement->execute();
$weeklyBudget = (int) $statement->get_result()->fetch_assoc()['weekly_budget_idr'];
$statement->close();

$hour = (int) date('G');
$greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 19 ? 'Selamat sore' : 'Selamat malam'));
$pageTitle = 'Beranda';
$activeNav = 'beranda';
require __DIR__ . '/includes/app-header.php';
?>
<section class="dashboard-welcome">
  <div>
    <p class="eyebrow"><?= e($greeting) ?></p>
    <h1>Halo, <?= e($userName) ?>!</h1>
    <p>Yuk, jaga pola makan keluarga tetap bergizi dan sesuai anggaran.</p>
  </div>
  <a class="secondary-button" href="onboarding.php?edit=1">Preferensi gizi</a>
</section>

<section class="dashboard-grid" aria-label="Ringkasan">
  <article class="app-card budget-card">
    <p>Budget mingguan</p>
    <strong>Rp <?= number_format($weeklyBudget, 0, ',', '.') ?></strong>
    <a class="text-link" href="onboarding.php?edit=1">Ubah budget</a>
  </article>
  <article class="app-card quick-card">
    <p>Rencana makanmu</p>
    <h2>Atur menu satu minggu</h2>
    <a class="secondary-button" href="planner.php">Buka perencana</a>
  </article>
  <article class="app-card quick-card">
    <p>Pantau asupanmu</p>
    <h2>Lihat laporan gizi</h2>
    <a class="secondary-button" href="laporan-gizi.php">Buka laporan</a>
  </article>
</section>

<section class="app-card today-panel">
  <div class="card-heading">
    <div>
      <p class="eyebrow">Menu hari ini</p>
      <h2><?= e($today->format('d/m/Y')) ?></h2>
    </div>
    <a class="text-link" href="planner.php">Lihat minggu ini</a>
  </div>
  <?php if (!$todayMeals): ?>
    <div class="empty-inline">
      <p>Belum ada menu untuk hari ini.</p>
      <a class="text-link" href="planner.php">Buat rencana menu →</a>
    </div>
  <?php else: ?>
    <div class="meal-list">
      <?php foreach ($todayMeals as $meal): ?>
        <article class="meal-row">
          <div>
            <span class="meal-slot"><?= e($slotLabels[$meal['slot']] ?? 'Menu') ?></span>
            <h3><?= e($meal['title_snapshot']) ?></h3>
            <p><?= number_format((float) $meal['calories_kcal'], 0, ',', '.') ?> kkal ·
              <?= number_format((float) $meal['protein_g'], 1, ',', '.') ?> g protein</p>
          </div>
          <span class="meal-status <?= $meal['completed_at'] ? 'is-complete' : '' ?>">
            <?= $meal['completed_at'] ? 'Selesai' : 'Direncanakan' ?>
          </span>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<section class="disclaimer">
  Informasi gizi dan kebutuhan kalori merupakan perkiraan edukatif, bukan diagnosis atau pengganti saran ahli gizi.
</section>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
