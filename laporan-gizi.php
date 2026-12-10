<?php
declare(strict_types=1);

require __DIR__ . '/app-bootstrap.php';
$userId = requireAuth();
requireOnboarding($userId);

function formatRupiah(float $value): string
{
    return 'Rp ' . number_format($value, 0, ',', '.');
}

function formatTanggal(DateTimeImmutable $date): string
{
    $bulan = [
        1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
    ];

    return $date->format('j') . ' ' . $bulan[(int) $date->format('n')] . ' ' . $date->format('Y');
}

$timezone = new DateTimeZone('Asia/Jakarta');
$today = new DateTimeImmutable('today', $timezone);
$period = isset($_GET['periode']) && $_GET['periode'] === 'mingguan' ? 'mingguan' : 'harian';
$dateInput = isset($_GET['tanggal']) && is_string($_GET['tanggal']) ? $_GET['tanggal'] : '';
$selectedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $dateInput, $timezone);
$dateErrors = DateTimeImmutable::getLastErrors();

if (
    !$selectedDate
    || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
    || $selectedDate->format('Y-m-d') !== $dateInput
) {
    $selectedDate = $today;
}

if ($period === 'mingguan') {
    $rangeStart = $selectedDate->modify('monday this week');
    $rangeEnd = $rangeStart->modify('+6 days');
} else {
    $rangeStart = $selectedDate;
    $rangeEnd = $selectedDate;
}

$dailyTotals = [];
$databaseError = false;
$membersStatement = $koneksi->prepare(
    'SELECT id, name FROM family_members WHERE user_id = ? ORDER BY id'
);
$membersStatement->bind_param('i', $userId);
$membersStatement->execute();
$members = $membersStatement->get_result()->fetch_all(MYSQLI_ASSOC);
$membersStatement->close();

$selectedMemberId = null;
if (isset($_GET['anggota']) && is_string($_GET['anggota']) && $_GET['anggota'] !== '') {
    $memberIdInput = filter_var($_GET['anggota'], FILTER_VALIDATE_INT);
    if ($memberIdInput !== false && $memberIdInput > 0) {
        foreach ($members as $familyMember) {
            if ((int) $familyMember['id'] === $memberIdInput) {
                $selectedMemberId = $memberIdInput;
                break;
            }
        }
    }
}

try {
    $query = 'SELECT e.meal_date AS meal_date,
                     SUM(e.calories_kcal * c.servings_consumed) AS total_calories,
                     SUM(e.protein_g * c.servings_consumed) AS total_protein,
                     SUM(e.estimated_cost_idr * c.servings_consumed / e.servings) AS total_budget
              FROM meal_entry_consumptions c
              INNER JOIN meal_entries e ON e.id = c.meal_entry_id
              INNER JOIN meal_plans p ON p.id = e.meal_plan_id
              INNER JOIN family_members fm ON fm.id = c.family_member_id
              WHERE p.user_id = ? AND fm.user_id = ?
                AND c.completed_at IS NOT NULL
                AND e.meal_date BETWEEN ? AND ?';
    if ($selectedMemberId !== null) {
        $query .= ' AND fm.id = ?';
    }
    $query .= ' GROUP BY e.meal_date ORDER BY e.meal_date';
    $statement = $koneksi->prepare($query);
    $startValue = $rangeStart->format('Y-m-d');
    $endValue = $rangeEnd->format('Y-m-d');
    if ($selectedMemberId !== null) {
        $statement->bind_param('iissi', $userId, $userId, $startValue, $endValue, $selectedMemberId);
    } else {
        $statement->bind_param('iiss', $userId, $userId, $startValue, $endValue);
    }
    $statement->execute();
    $result = $statement->get_result();
    while ($row = $result->fetch_assoc()) {
        $dailyTotals[$row['meal_date']] = [
            'calories' => (float) $row['total_calories'],
            'protein' => (float) $row['total_protein'],
            'budget' => (float) $row['total_budget'],
        ];
    }
    $statement->close();
} catch (mysqli_sql_exception $exception) {
    error_log('Laporan gizi database error: ' . $exception->getMessage());
    $databaseError = true;
}

$chartData = [];
$totals = ['calories' => 0.0, 'protein' => 0.0, 'budget' => 0.0];
$dayNames = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
$day = $rangeStart;

while ($day <= $rangeEnd) {
    $key = $day->format('Y-m-d');
    $values = $dailyTotals[$key] ?? ['calories' => 0.0, 'protein' => 0.0, 'budget' => 0.0];
    $totals['calories'] += $values['calories'];
    $totals['protein'] += $values['protein'];
    $totals['budget'] += $values['budget'];
    $chartData[] = [
        'label' => $dayNames[(int) $day->format('N') - 1] . ' ' . $day->format('j'),
        'calories' => $values['calories'],
        'protein' => $values['protein'],
        'budget' => $values['budget'],
    ];
    $day = $day->modify('+1 day');
}

$hasData = count($dailyTotals) > 0;
$rangeLabel = $period === 'mingguan'
    ? formatTanggal($rangeStart) . ' – ' . formatTanggal($rangeEnd)
    : formatTanggal($rangeStart);
$chartJson = json_encode(
    $chartData,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
);
$pageTitle = 'Laporan Gizi';
$activeNav = 'laporan';
require __DIR__ . '/includes/app-header.php';
?>
<div class="report-page">
      <section class="report-heading" aria-labelledby="page-title">
        <p class="eyebrow">Pantau kebiasaan makanmu</p>
        <h1 id="page-title">Laporan Gizi <?= $period === 'mingguan' ? 'Mingguan' : 'Harian' ?></h1>
        <p>Ringkasan kalori, protein, dan perkiraan biaya dari menu yang sudah ditandai selesai.</p>
      </section>

      <section class="report-panel" aria-label="Pengaturan laporan">
        <div class="period-switch" role="group" aria-label="Pilih periode laporan">
          <a class="<?= $period === 'harian' ? 'is-active' : '' ?>"
             href="?periode=harian&amp;tanggal=<?= e($selectedDate->format('Y-m-d')) ?><?= $selectedMemberId !== null ? '&amp;anggota=' . $selectedMemberId : '' ?>"
             <?= $period === 'harian' ? 'aria-current="page"' : '' ?>>Harian</a>
          <a class="<?= $period === 'mingguan' ? 'is-active' : '' ?>"
             href="?periode=mingguan&amp;tanggal=<?= e($selectedDate->format('Y-m-d')) ?><?= $selectedMemberId !== null ? '&amp;anggota=' . $selectedMemberId : '' ?>"
             <?= $period === 'mingguan' ? 'aria-current="page"' : '' ?>>Mingguan</a>
        </div>

        <form class="date-filter" method="get" action="laporan-gizi.php">
          <input type="hidden" name="periode" value="<?= e($period) ?>">
          <label for="anggota">Anggota</label>
          <select id="anggota" name="anggota">
            <option value="">Semua keluarga</option>
            <?php foreach ($members as $familyMember): ?>
              <option value="<?= (int) $familyMember['id'] ?>" <?= $selectedMemberId === (int) $familyMember['id'] ? 'selected' : '' ?>>
                <?= e($familyMember['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <label for="tanggal">Pilih tanggal</label>
          <input id="tanggal" name="tanggal" type="date"
                 value="<?= e($selectedDate->format('Y-m-d')) ?>">
          <button type="submit">Tampilkan</button>
        </form>

        <p class="range-label">Periode laporan: <strong><?= e($rangeLabel) ?></strong></p>
      </section>

      <?php if ($databaseError): ?>
        <section class="empty-state error-state" role="alert">
          <span class="empty-icon" aria-hidden="true">!</span>
          <h2>Laporan belum dapat dimuat</h2>
          <p>Terjadi kendala saat mengambil data. Periksa koneksi database lalu coba lagi.</p>
        </section>
      <?php elseif (!$hasData): ?>
        <section class="empty-state" aria-labelledby="empty-title">
          <span class="empty-icon" aria-hidden="true">
            <svg viewBox="0 0 48 48" width="38" height="38" fill="none" stroke="currentColor"
              stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <path d="M8 24h32M12 24a12 12 0 0 0 24 0M16 17c0-3 2-5 5-6M27 16c1-3 3-4 6-4"/>
              <path d="M13 34h22"/>
            </svg>
          </span>
          <h2 id="empty-title">Belum ada data gizi</h2>
          <p>
            Belum ada menu selesai pada periode ini. Tandai menu sebagai selesai untuk mulai melihat ringkasan gizimu.
          </p>
        </section>
      <?php else: ?>
        <section class="summary-grid" aria-label="Ringkasan nutrisi dan biaya">
          <article class="summary-card">
            <span class="summary-icon calories-icon" aria-hidden="true">K</span>
            <p>Total kalori</p>
            <strong><?= number_format($totals['calories'], 0, ',', '.') ?><small> kkal</small></strong>
          </article>
          <article class="summary-card">
            <span class="summary-icon protein-icon" aria-hidden="true">P</span>
            <p>Total protein</p>
            <strong><?= number_format($totals['protein'], 1, ',', '.') ?><small> g</small></strong>
          </article>
          <article class="summary-card">
            <span class="summary-icon budget-icon" aria-hidden="true">Rp</span>
            <p>Perkiraan biaya</p>
            <strong><?= e(formatRupiah($totals['budget'])) ?></strong>
          </article>
        </section>

        <section class="chart-panel" aria-labelledby="chart-title">
          <div class="chart-heading">
            <div>
              <h2 id="chart-title">Grafik asupan</h2>
              <p>Ringkasan per <?= $period === 'mingguan' ? 'hari' : 'tanggal' ?> pada periode ini.</p>
            </div>
            <label class="chart-select-label" for="metric">Tampilkan
              <select id="metric">
                <option value="calories">Kalori (kkal)</option>
                <option value="protein">Protein (g)</option>
                <option value="budget">Biaya (Rp)</option>
              </select>
            </label>
          </div>
          <div id="report-chart" class="chart" role="img" aria-label="Grafik laporan gizi"></div>
          <p class="chart-note">Nilai dihitung dari menu yang ditandai selesai.</p>
        </section>
      <?php endif; ?>
<script id="chart-data" type="application/json"><?= $chartJson ?></script>
<script src="laporan-gizi.js"></script>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
