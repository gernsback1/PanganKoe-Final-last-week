<?php
declare(strict_types=1);

require __DIR__ . '/app-bootstrap.php';
$userId = requireAuth();
requireOnboarding($userId);
require __DIR__ . '/lib/meal-planning.php';

$timezone = new DateTimeZone('Asia/Jakarta');
$today = new DateTimeImmutable('today', $timezone);
$weekInput = isset($_GET['minggu']) && is_string($_GET['minggu']) ? $_GET['minggu'] : '';
$selectedWeek = DateTimeImmutable::createFromFormat('!Y-m-d', $weekInput, $timezone);
$dateErrors = DateTimeImmutable::getLastErrors();
if (
    !$selectedWeek
    || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
    || $selectedWeek->format('Y-m-d') !== $weekInput
) {
    $selectedWeek = $today;
}
$weekStart = $selectedWeek->modify('monday this week');
$weekEnd = $weekStart->modify('+6 days');
$weekValue = $weekStart->format('Y-m-d');
$errors = [];

$statement = $koneksi->prepare(
    'SELECT weekly_budget_idr FROM user_preferences WHERE user_id = ?'
);
$statement->bind_param('i', $userId);
$statement->execute();
$budget = (int) $statement->get_result()->fetch_assoc()['weekly_budget_idr'];
$statement->close();

$statement = $koneksi->prepare(
    'SELECT id, name FROM family_members WHERE user_id = ? ORDER BY id'
);
$statement->bind_param('i', $userId);
$statement->execute();
$members = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
$statement->close();

$diets = [];
$statement = $koneksi->prepare('SELECT diet_code FROM user_diet_preferences WHERE user_id = ?');
$statement->bind_param('i', $userId);
$statement->execute();
$dietResult = $statement->get_result();
while ($row = $dietResult->fetch_assoc()) {
    $diets[] = $row['diet_code'];
}
$statement->close();
$diets = $diets ?: ['halal'];

$allergens = [];
$statement = $koneksi->prepare('SELECT allergen_name FROM user_allergens WHERE user_id = ?');
$statement->bind_param('i', $userId);
$statement->execute();
$allergenResult = $statement->get_result();
while ($row = $allergenResult->fetch_assoc()) {
    $allergens[] = $row['allergen_name'];
}
$statement->close();

$availableRecipes = mealPlanCandidates($koneksi, $diets, $allergens);
$recipesById = [];
foreach ($availableRecipes as $recipe) {
    $recipesById[(int) $recipe['id']] = $recipe;
}
$mealSlots = ['breakfast', 'lunch', 'dinner', 'snack'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $errors[] = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'generate') {
            if (count($availableRecipes) < 4) {
                $errors[] = 'Belum cukup resep yang sesuai dengan alergi dan preferensimu. Ubah preferensi atau tambahkan resep.';
            } else {
                $generated = [];
                $estimatedTotal = 0;
                $dailyBudgetExceeded = false;
                for ($dayIndex = 0; $dayIndex < 7; $dayIndex++) {
                    $mealDate = $weekStart->modify('+' . $dayIndex . ' days')->format('Y-m-d');
                    $dailyCost = 0;
                    foreach ($mealSlots as $slotIndex => $slot) {
                        $recipe = $availableRecipes[($dayIndex * count($mealSlots) + $slotIndex) % count($availableRecipes)];
                        $generated[] = ['date' => $mealDate, 'slot' => $slot, 'recipe' => $recipe];
                        $entryCost = $recipe['estimated_cost_idr'] * count($members);
                        $estimatedTotal += $entryCost;
                        $dailyCost += $entryCost;
                    }
                    $dailyBudgetExceeded = $dailyBudgetExceeded || $dailyCost > $budget / 7;
                }

                if ($estimatedTotal > $budget || $dailyBudgetExceeded) {
                    $errors[] = 'Perkiraan biaya menu (' . number_format($estimatedTotal, 0, ',', '.') .
                        ') melebihi budget mingguan atau alokasi harian (budget ÷ 7). Ubah budget atau preferensi resep.';
                } else {
                    try {
                        $source = 'fallback';
                        $servings = max(1, count($members));
                        persistMealPlan($koneksi, $userId, $weekValue, $budget, $source, $generated, $servings);
                        setFlash('success', 'Rencana 7 hari berhasil dibuat dengan resep lokal yang sesuai preferensimu.');
                        redirectTo('planner.php?minggu=' . rawurlencode($weekValue));
                    } catch (mysqli_sql_exception $exception) {
                        error_log('Meal plan generation error: ' . $exception->getMessage());
                        http_response_code(500);
                        $errors[] = 'Rencana menu belum dapat disimpan. Coba lagi setelah memeriksa database.';
                    }
                }
            }
        } elseif ($action === 'save_manual') {
            $manualSelections = $_POST['manual_meals'] ?? null;
            if (!is_array($manualSelections)) {
                $errors[] = 'Pilihan menu tidak valid. Muat ulang halaman lalu coba lagi.';
            } else {
                $generated = [];
                $estimatedTotal = 0;
                $invalidSelection = false;
                $servings = max(1, count($members));

                for ($dayIndex = 0; $dayIndex < 7; $dayIndex++) {
                    $daySelections = $manualSelections[$dayIndex] ?? [];
                    if (!is_array($daySelections)) {
                        $invalidSelection = true;
                        break;
                    }

                    foreach ($mealSlots as $slot) {
                        $rawRecipeId = $daySelections[$slot] ?? '';
                        if ($rawRecipeId === '' || $rawRecipeId === '0') {
                            continue;
                        }
                        if (!is_string($rawRecipeId)) {
                            $invalidSelection = true;
                            break 2;
                        }
                        $recipeId = filter_var($rawRecipeId, FILTER_VALIDATE_INT);
                        if ($recipeId === false || !isset($recipesById[$recipeId])) {
                            $invalidSelection = true;
                            break 2;
                        }

                        $recipe = $recipesById[$recipeId];
                        $mealDate = $weekStart->modify('+' . $dayIndex . ' days')->format('Y-m-d');
                        $generated[] = ['date' => $mealDate, 'slot' => $slot, 'recipe' => $recipe];
                        $estimatedTotal += $recipe['estimated_cost_idr'] * $servings;
                    }
                }

                if ($invalidSelection) {
                    $errors[] = 'Ada pilihan resep yang tidak valid atau tidak sesuai preferensimu. Periksa kembali menu.';
                } elseif (!$generated) {
                    $errors[] = 'Pilih setidaknya satu menu untuk disimpan.';
                } elseif ($estimatedTotal > $budget) {
                    $errors[] = 'Estimasi biaya menu (' . number_format($estimatedTotal, 0, ',', '.') .
                        ') melebihi budget mingguan. Pilih menu lain atau sesuaikan budget.';
                } else {
                    try {
                        $source = 'manual';
                        persistMealPlan($koneksi, $userId, $weekValue, $budget, $source, $generated, $servings);
                        setFlash('success', 'Rencana menu pilihanmu berhasil disimpan.');
                        redirectTo('planner.php?minggu=' . rawurlencode($weekValue));
                    } catch (mysqli_sql_exception $exception) {
                        error_log('Manual meal plan save error: ' . $exception->getMessage());
                        http_response_code(500);
                        $errors[] = 'Rencana menu belum dapat disimpan. Coba lagi setelah memeriksa database.';
                    }
                }
            }
        } elseif ($action === 'complete') {
            $mealId = filter_var($_POST['meal_id'] ?? null, FILTER_VALIDATE_INT);
            $memberId = filter_var($_POST['member_id'] ?? null, FILTER_VALIDATE_INT);
            if ($mealId === false || $memberId === false || $mealId < 1 || $memberId < 1) {
                $errors[] = 'Pilih menu dan anggota keluarga yang valid.';
            } else {
                $koneksi->begin_transaction();
                try {
                    $statement = $koneksi->prepare(
                        'SELECT e.id
                         FROM meal_entries e
                         INNER JOIN meal_plans p ON p.id = e.meal_plan_id
                         INNER JOIN family_members fm ON fm.id = ? AND fm.user_id = p.user_id
                         WHERE e.id = ? AND p.user_id = ? AND p.week_start = ? AND p.status = \'active\'
                         FOR UPDATE'
                    );
                    $statement->bind_param('iiis', $memberId, $mealId, $userId, $weekValue);
                    $statement->execute();
                    $ownedMeal = $statement->get_result()->fetch_assoc();
                    $statement->close();
                    if (!$ownedMeal) {
                        $koneksi->rollback();
                        $errors[] = 'Menu atau profil keluarga tidak ditemukan.';
                    } else {
                        $statement = $koneksi->prepare(
                            'SELECT meal_entry_id FROM meal_entry_consumptions
                             WHERE meal_entry_id = ? AND family_member_id = ? FOR UPDATE'
                        );
                        $statement->bind_param('ii', $mealId, $memberId);
                        $statement->execute();
                        $alreadyComplete = (bool) $statement->get_result()->fetch_assoc();
                        $statement->close();

                        if ($alreadyComplete) {
                            $statement = $koneksi->prepare(
                                'DELETE FROM meal_entry_consumptions WHERE meal_entry_id = ? AND family_member_id = ?'
                            );
                            $statement->bind_param('ii', $mealId, $memberId);
                            $statement->execute();
                            $statement->close();
                        } else {
                            $statement = $koneksi->prepare(
                                'INSERT INTO meal_entry_consumptions
                                   (meal_entry_id, family_member_id, servings_consumed, completed_at)
                                 VALUES (?, ?, 1, CURRENT_TIMESTAMP)'
                            );
                            $statement->bind_param('ii', $mealId, $memberId);
                            $statement->execute();
                            $statement->close();
                        }

                        $statement = $koneksi->prepare(
                            'UPDATE meal_entries SET completed_at =
                               IF(EXISTS (SELECT 1 FROM meal_entry_consumptions WHERE meal_entry_id = ?),
                                  COALESCE(completed_at, CURRENT_TIMESTAMP), NULL)
                             WHERE id = ?'
                        );
                        $statement->bind_param('ii', $mealId, $mealId);
                        $statement->execute();
                        $statement->close();
                        $koneksi->commit();
                        setFlash('success', $alreadyComplete ? 'Catatan makan dibatalkan.' : 'Menu ditandai selesai.');
                        redirectTo('planner.php?minggu=' . rawurlencode($weekValue));
                    }
                } catch (mysqli_sql_exception $exception) {
                    $koneksi->rollback();
                    error_log('Meal completion update error: ' . $exception->getMessage());
                    http_response_code(500);
                    $errors[] = 'Status menu belum dapat diperbarui. Coba lagi.';
                }
            }
        } else {
            $errors[] = 'Aksi tidak dikenali.';
        }
    }
}

$statement = $koneksi->prepare(
    'SELECT id, status, budget_snapshot_idr
     FROM meal_plans WHERE user_id = ? AND week_start = ? AND status = \'active\' LIMIT 1'
);
$statement->bind_param('is', $userId, $weekValue);
$statement->execute();
$plan = $statement->get_result()->fetch_assoc();
$statement->close();

$entriesByDate = [];
$estimatedPlanCost = 0;
if ($plan) {
    $planId = (int) $plan['id'];
    $statement = $koneksi->prepare(
        'SELECT e.id, e.meal_date, e.slot, e.title_snapshot, e.servings,
                e.calories_kcal, e.protein_g, e.estimated_cost_idr, e.recipe_id,
                r.description, r.instructions, r.prep_minutes, r.cook_minutes,
                r.servings AS recipe_servings,
                GROUP_CONCAT(
                  DISTINCT CONCAT(
                    i.name, \' - \',
                    TRIM(TRAILING \'.\' FROM TRIM(TRAILING \'0\' FROM CAST(ri.quantity AS CHAR))),
                    \' \', ri.unit
                  )
                  ORDER BY i.name SEPARATOR \'||\'
                ) AS ingredients,
                GROUP_CONCAT(DISTINCT c.family_member_id ORDER BY c.family_member_id SEPARATOR \',\') AS completed_members
         FROM meal_entries e
         LEFT JOIN recipes r ON r.id = e.recipe_id
         LEFT JOIN recipe_ingredients ri ON ri.recipe_id = r.id
         LEFT JOIN ingredients i ON i.id = ri.ingredient_id
         LEFT JOIN meal_entry_consumptions c ON c.meal_entry_id = e.id AND c.completed_at IS NOT NULL
         WHERE e.meal_plan_id = ?
         GROUP BY e.id, e.meal_date, e.slot, e.title_snapshot, e.servings,
                  e.calories_kcal, e.protein_g, e.estimated_cost_idr, e.recipe_id,
                  r.description, r.instructions, r.prep_minutes, r.cook_minutes, r.servings
         ORDER BY e.meal_date, FIELD(e.slot, \'breakfast\', \'lunch\', \'dinner\', \'snack\'), e.slot_number'
    );
    $statement->bind_param('i', $planId);
    $statement->execute();
    $result = $statement->get_result();
    while ($entry = $result->fetch_assoc()) {
        $entry['instructions'] = json_decode((string) ($entry['instructions'] ?? '[]'), true) ?: [];
        $entry['ingredients'] = $entry['ingredients'] ? explode('||', $entry['ingredients']) : [];
        $entry['completed_members'] = $entry['completed_members']
            ? array_map('intval', explode(',', $entry['completed_members']))
            : [];
        $estimatedPlanCost += (int) $entry['estimated_cost_idr'] * (int) $entry['servings'];
        $entriesByDate[$entry['meal_date']][] = $entry;
    }
    $statement->close();
}

$currentRecipeByDateSlot = [];
foreach ($entriesByDate as $entryDate => $dailyEntries) {
    foreach ($dailyEntries as $entry) {
        if ($entry['recipe_id'] !== null) {
            $currentRecipeByDateSlot[$entryDate][$entry['slot']] = (int) $entry['recipe_id'];
        }
    }
}
$manualWasSubmitted = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
    && (string) ($_POST['action'] ?? '') === 'save_manual';
$postedManualSelections = $manualWasSubmitted && is_array($_POST['manual_meals'] ?? null)
    ? $_POST['manual_meals']
    : [];
$manualFormOpen = !$plan || $manualWasSubmitted;

$slotLabels = [
    'breakfast' => 'Sarapan',
    'lunch' => 'Makan siang',
    'dinner' => 'Makan malam',
    'snack' => 'Cemilan',
];
$dayLabels = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$pageTitle = 'Rencana Menu';
$activeNav = 'planner';
require __DIR__ . '/includes/app-header.php';
?>
<section class="page-heading">
  <p class="eyebrow">Menu keluarga</p>
  <h1>Rencana makan 7 hari</h1>
  <p>Pilih minggu, susun menu dari resep lokal, lalu catat menu yang benar-benar dimakan.</p>
</section>

<?php foreach ($errors as $error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endforeach; ?>

<section class="planner-toolbar app-card">
  <form method="get" action="planner.php" class="week-picker">
    <label class="form-field">Pilih tanggal dalam minggu
      <input type="date" name="minggu" value="<?= e($weekValue) ?>">
    </label>
    <button class="secondary-button" type="submit">Tampilkan</button>
  </form>
  <div class="week-budget">
    <span>Estimasi menu · budget mingguan</span>
    <strong>Rp <?= number_format($estimatedPlanCost, 0, ',', '.') ?> ·
      Rp <?= number_format((int) ($plan['budget_snapshot_idr'] ?? $budget), 0, ',', '.') ?></strong>
    <?php if ($plan): ?>
      <small><?= number_format($estimatedPlanCost / max(1, (int) $plan['budget_snapshot_idr']) * 100, 0, ',', '.') ?>% budget terpakai</small>
    <?php endif; ?>
  </div>
  <form method="post" action="planner.php?minggu=<?= e($weekValue) ?>">
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <input type="hidden" name="action" value="generate">
    <button class="submit-button" type="submit">
      <?= $plan ? 'Susun ulang menu' : 'Buat menu mingguan' ?>
    </button>
  </form>
</section>

<?php $manualEstimate = 0; ?>
<details class="manual-planner app-card" <?= $manualFormOpen ? 'open' : '' ?>>
  <summary>Personalisasi menu sendiri</summary>
  <p class="manual-planner-intro">
    Pilih atau ganti menu untuk setiap waktu makan. Rekomendasi sudah mengikuti preferensi diet dan alergi;
    menu yang kosong tidak akan dimasukkan ke rencana.
  </p>
  <?php if (!$availableRecipes): ?>
    <p class="manual-planner-empty">
      Belum ada resep yang cocok dengan preferensi dan alergimu. Perbarui preferensi atau tambahkan resep sebelum menyusun menu.
    </p>
  <?php else: ?>
    <?php if ($plan): ?>
      <p class="manual-planner-intro">
        Menyimpan pilihan akan mengganti rencana aktif minggu ini. Riwayat menu yang sudah dicatat tetap tersimpan.
      </p>
    <?php endif; ?>
    <form class="manual-plan-form"
          method="post"
          action="planner.php?minggu=<?= e($weekValue) ?>"
          data-budget="<?= $budget ?>"
          data-servings="<?= max(1, count($members)) ?>">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <input type="hidden" name="action" value="save_manual">
      <div class="manual-plan-grid">
        <?php for ($dayIndex = 0; $dayIndex < 7; $dayIndex++):
          $date = $weekStart->modify('+' . $dayIndex . ' days');
          $dateKey = $date->format('Y-m-d');
          $daySelections = $postedManualSelections[$dayIndex] ?? [];
          if (!is_array($daySelections)) {
              $daySelections = [];
          }
        ?>
          <section class="manual-plan-day">
            <h3><?= e($dayLabels[$dayIndex]) ?>, <?= e($date->format('d M')) ?></h3>
            <?php foreach ($mealSlots as $slotIndex => $slot):
              $suggestion = $availableRecipes[($dayIndex * count($mealSlots) + $slotIndex) % count($availableRecipes)];
              if ($manualWasSubmitted) {
                  $rawSelectedRecipeId = $daySelections[$slot] ?? '';
                  $selectedRecipeId = is_string($rawSelectedRecipeId) && $rawSelectedRecipeId !== ''
                      ? filter_var($rawSelectedRecipeId, FILTER_VALIDATE_INT)
                      : null;
              } elseif ($plan) {
                  $selectedRecipeId = $currentRecipeByDateSlot[$dateKey][$slot] ?? null;
              } else {
                  $selectedRecipeId = null;
              }
              if ($selectedRecipeId === false || $selectedRecipeId === null || !isset($recipesById[$selectedRecipeId])) {
                  $selectedRecipeId = null;
              }
              if ($selectedRecipeId !== null) {
                  $manualEstimate += $recipesById[$selectedRecipeId]['estimated_cost_idr'] * max(1, count($members));
              }
              $fieldId = 'manual-' . $dayIndex . '-' . $slot;
            ?>
              <div class="manual-meal-choice">
                <label for="<?= e($fieldId) ?>"><?= e($slotLabels[$slot]) ?></label>
                <select id="<?= e($fieldId) ?>"
                        name="manual_meals[<?= $dayIndex ?>][<?= e($slot) ?>]"
                        data-manual-recipe>
                  <option value="" data-cost="0" <?= $selectedRecipeId === null ? 'selected' : '' ?>>
                    Tidak direncanakan
                  </option>
                  <?php foreach ($availableRecipes as $recipe): ?>
                    <option value="<?= (int) $recipe['id'] ?>"
                            data-cost="<?= (int) $recipe['estimated_cost_idr'] ?>"
                            <?= $selectedRecipeId === (int) $recipe['id'] ? 'selected' : '' ?>>
                      <?= e($recipe['title']) ?> ·
                      <?= number_format((float) $recipe['calories_kcal'], 0, ',', '.') ?> kkal ·
                      <?= number_format((float) $recipe['protein_g'], 1, ',', '.') ?> g protein ·
                      Rp <?= number_format($recipe['estimated_cost_idr'], 0, ',', '.') ?>/porsi
                    </option>
                  <?php endforeach; ?>
                </select>
                <p class="manual-suggestion">
                  Saran: <?= e($suggestion['title']) ?> ·
                  <?= number_format((float) $suggestion['calories_kcal'], 0, ',', '.') ?> kkal ·
                  <?= number_format((float) $suggestion['protein_g'], 1, ',', '.') ?> g protein
                </p>
                <button class="manual-suggestion-button"
                        type="button"
                        data-use-suggestion
                        data-target="<?= e($fieldId) ?>"
                        data-recipe="<?= (int) $suggestion['id'] ?>">
                  Gunakan saran
                </button>
              </div>
            <?php endforeach; ?>
          </section>
        <?php endfor; ?>
      </div>
      <div class="manual-plan-footer">
        <p id="manual-budget-preview" aria-live="polite">
          Estimasi pilihan: Rp <?= number_format($manualEstimate, 0, ',', '.') ?>
          dari budget mingguan Rp <?= number_format($budget, 0, ',', '.') ?>
          untuk <?= max(1, count($members)) ?> anggota.
        </p>
        <button class="submit-button" type="submit">Simpan rencana pilihan</button>
      </div>
    </form>
  <?php endif; ?>
</details>

<?php if (!$plan): ?>
  <section class="empty-state app-card">
    <h2>Belum ada rencana untuk minggu ini</h2>
    <?php if (!$allergens && !$diets): ?>
      <p>Lengkapi profil preferensi agar rekomendasi sesuai kebutuhanmu.</p>
    <?php endif; ?>
    <p>Rencana akan menggunakan resep seed lokal. Nilai gizi dan biaya masih berupa estimasi.</p>
    <p>Jika resep belum tersedia, impor <code>database/seed.sql</code> setelah skema database.</p>
  </section>
<?php else: ?>
  <p class="planner-notice">
    Biaya menu dan informasi gizi merupakan estimasi awal, belum diverifikasi berdasarkan TKPI atau harga lokal.
  </p>
  <div class="week-grid">
    <?php for ($dayIndex = 0; $dayIndex < 7; $dayIndex++):
      $date = $weekStart->modify('+' . $dayIndex . ' days');
      $dateKey = $date->format('Y-m-d');
      $dailyEntries = $entriesByDate[$dateKey] ?? [];
      $dayCalories = 0.0;
      $dayProtein = 0.0;
      $dayCost = 0;
      foreach ($dailyEntries as $entry) {
          $dayCalories += (float) $entry['calories_kcal'] * (int) $entry['servings'];
          $dayProtein += (float) $entry['protein_g'] * (int) $entry['servings'];
          $dayCost += (int) $entry['estimated_cost_idr'] * (int) $entry['servings'];
      }
    ?>
      <section class="day-card app-card">
        <header class="day-heading">
          <div>
            <p class="eyebrow"><?= e($dayLabels[$dayIndex]) ?></p>
            <h2><?= e($date->format('d M')) ?></h2>
          </div>
          <div class="day-totals">
            <?= number_format($dayCalories, 0, ',', '.') ?> kkal<br>
            <?= number_format($dayProtein, 1, ',', '.') ?> g protein
          </div>
        </header>
        <?php if (!$dailyEntries): ?>
          <p>Belum ada menu.</p>
        <?php else: ?>
          <?php foreach ($dailyEntries as $entry): ?>
            <?php
            $recipeInstructions = $entry['instructions'];
            $isCompleteForAnyMember = count($entry['completed_members']) > 0;
            ?>
            <article class="planner-meal">
              <span class="meal-slot"><?= e($slotLabels[$entry['slot']] ?? 'Menu') ?></span>
              <h3><?= e($entry['title_snapshot']) ?></h3>
              <p><?= number_format((float) $entry['calories_kcal'], 0, ',', '.') ?> kkal per porsi ·
                <?= number_format((float) $entry['protein_g'], 1, ',', '.') ?> g protein ·
                Rp <?= number_format((int) $entry['estimated_cost_idr'], 0, ',', '.') ?></p>
              <?php if ($entry['ingredients'] || $recipeInstructions): ?>
                <details>
                  <summary>Detail resep</summary>
                  <?php if ($entry['ingredients']): ?>
                    <p><strong>Bahan (takaran untuk <?= max(1, (int) ($entry['recipe_servings'] ?? 1)) ?> porsi):</strong></p>
                    <ul class="recipe-ingredients">
                      <?php foreach ($entry['ingredients'] as $ingredient): ?>
                        <li><?= e($ingredient) ?></li>
                      <?php endforeach; ?>
                    </ul>
                  <?php endif; ?>
                  <?php if ($entry['prep_minutes'] !== null || $entry['cook_minutes'] !== null): ?>
                    <p>
                      <strong>Waktu:</strong>
                      persiapan <?= (int) ($entry['prep_minutes'] ?? 0) ?> menit,
                      memasak <?= (int) ($entry['cook_minutes'] ?? 0) ?> menit.
                    </p>
                  <?php endif; ?>
                  <?php if ($recipeInstructions): ?>
                    <ol><?php foreach ($recipeInstructions as $instruction): ?><li><?= e((string) $instruction) ?></li><?php endforeach; ?></ol>
                  <?php endif; ?>
                </details>
              <?php endif; ?>
              <form class="complete-form" method="post" action="planner.php?minggu=<?= e($weekValue) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="action" value="complete">
                <input type="hidden" name="meal_id" value="<?= (int) $entry['id'] ?>">
                <label class="sr-only" for="member-<?= (int) $entry['id'] ?>">Anggota yang makan</label>
                <select id="member-<?= (int) $entry['id'] ?>" name="member_id">
                  <?php foreach ($members as $familyMember): ?>
                    <option value="<?= (int) $familyMember['id'] ?>"><?= e($familyMember['name']) ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="meal-toggle <?= $isCompleteForAnyMember ? 'is-complete' : '' ?>" type="submit">
                  <?= $isCompleteForAnyMember ? 'Catat lagi / batal' : 'Tandai selesai' ?>
                </button>
              </form>
            </article>
          <?php endforeach; ?>
          <p class="day-cost">Estimasi biaya menu hari ini: Rp <?= number_format($dayCost, 0, ',', '.') ?></p>
        <?php endif; ?>
      </section>
    <?php endfor; ?>
  </div>
<?php endif; ?>
<script src="planner.js" defer></script>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
