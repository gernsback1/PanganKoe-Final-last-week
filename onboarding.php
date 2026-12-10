<?php
declare(strict_types=1);

require __DIR__ . '/app-bootstrap.php';
$userId = requireAuth();
$isComplete = onboardingComplete($userId);
$editing = isset($_GET['edit']) && $_GET['edit'] === '1';

if ($isComplete && !$editing) {
    redirectTo('beranda.php');
}

$errors = [];
$userStatement = $koneksi->prepare('SELECT name FROM users WHERE id = ?');
$userStatement->bind_param('i', $userId);
$userStatement->execute();
$userName = (string) $userStatement->get_result()->fetch_assoc()['name'];
$userStatement->close();

$memberStatement = $koneksi->prepare(
    'SELECT name, birth_date, gender, height_cm, weight_kg, activity_level
     FROM family_members WHERE user_id = ? ORDER BY id LIMIT 1'
);
$memberStatement->bind_param('i', $userId);
$memberStatement->execute();
$member = $memberStatement->get_result()->fetch_assoc() ?: [];
$memberStatement->close();

$preferenceStatement = $koneksi->prepare(
    'SELECT weekly_budget_idr, default_location_label FROM user_preferences WHERE user_id = ?'
);
$preferenceStatement->bind_param('i', $userId);
$preferenceStatement->execute();
$preferences = $preferenceStatement->get_result()->fetch_assoc() ?: [];
$preferenceStatement->close();

$selectedDiets = [];
$dietStatement = $koneksi->prepare('SELECT diet_code FROM user_diet_preferences WHERE user_id = ?');
$dietStatement->bind_param('i', $userId);
$dietStatement->execute();
$dietResult = $dietStatement->get_result();
while ($row = $dietResult->fetch_assoc()) {
    $selectedDiets[] = $row['diet_code'];
}
$dietStatement->close();
if (!$selectedDiets) {
    $selectedDiets = ['halal'];
}

$allergenNames = [];
$allergenStatement = $koneksi->prepare(
    'SELECT allergen_name FROM user_allergens WHERE user_id = ? ORDER BY allergen_name'
);
$allergenStatement->bind_param('i', $userId);
$allergenStatement->execute();
$allergenResult = $allergenStatement->get_result();
while ($row = $allergenResult->fetch_assoc()) {
    $allergenNames[] = $row['allergen_name'];
}
$allergenStatement->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $errors[] = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } else {
        $memberName = trim((string) ($_POST['member_name'] ?? ''));
        $birthDate = trim((string) ($_POST['birth_date'] ?? ''));
        $gender = (string) ($_POST['gender'] ?? 'unspecified');
        $height = trim((string) ($_POST['height_cm'] ?? ''));
        $weight = trim((string) ($_POST['weight_kg'] ?? ''));
        $activity = (string) ($_POST['activity_level'] ?? 'sedentary');
        $budget = filter_var($_POST['weekly_budget_idr'] ?? null, FILTER_VALIDATE_INT);
        $location = trim((string) ($_POST['location'] ?? ''));
        $dietInput = $_POST['diets'] ?? [];
        $allowedDiets = ['halal', 'vegetarian', 'vegan', 'low_sodium', 'low_sugar', 'low_calorie'];
        $allowedGenders = ['female', 'male', 'other', 'unspecified'];
        $allowedActivity = ['sedentary', 'light', 'moderate', 'very_active'];

        if (mb_strlen($memberName) < 2 || mb_strlen($memberName) > 120) {
            $errors[] = 'Nama anggota keluarga harus terdiri dari 2–120 karakter.';
        }
        if (!in_array($gender, $allowedGenders, true)) {
            $errors[] = 'Pilih jenis kelamin yang tersedia.';
        }
        if (!in_array($activity, $allowedActivity, true)) {
            $errors[] = 'Pilih tingkat aktivitas yang tersedia.';
        }
        if ($birthDate !== '') {
            $birthDateObject = DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
            $dateErrors = DateTimeImmutable::getLastErrors();
            if (
                !$birthDateObject
                || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))
                || $birthDateObject->format('Y-m-d') !== $birthDate
                || $birthDateObject > new DateTimeImmutable('today')
                || $birthDateObject < (new DateTimeImmutable('today'))->modify('-120 years')
            ) {
                $errors[] = 'Masukkan tanggal lahir yang valid.';
            }
        }
        if (($height === '') !== ($weight === '')) {
            $errors[] = 'Tinggi dan berat harus diisi bersama atau dibiarkan kosong.';
        } elseif ($height !== '' && (
            !is_numeric($height) || (float) $height < 30 || (float) $height > 250
            || !is_numeric($weight) || (float) $weight < 2 || (float) $weight > 400
        )) {
            $errors[] = 'Periksa kembali tinggi (30–250 cm) dan berat (2–400 kg).';
        }
        if ($budget === false) {
            $errors[] = 'Masukkan anggaran dalam angka.';
            $budget = 1000000;
        } else {
            $budget = max(300000, min(2000000, $budget));
        }
        if (mb_strlen($location) > 191) {
            $errors[] = 'Nama lokasi maksimal 191 karakter.';
        }
        if (!is_array($dietInput)) {
            $dietInput = [];
        }
        $diets = array_values(array_intersect($allowedDiets, $dietInput));
        if (!$diets) {
            $diets = ['halal'];
        }
        $diets = array_values(array_unique(array_merge(['halal'], $diets)));

        $allergenInput = preg_split('/[,;\r\n]+/u', (string) ($_POST['allergens'] ?? '')) ?: [];
        $allergens = [];
        foreach ($allergenInput as $allergen) {
            $allergen = trim($allergen);
            if ($allergen === '') {
                continue;
            }
            if (mb_strlen($allergen) > 120) {
                $errors[] = 'Nama alergi maksimal 120 karakter.';
                continue;
            }
            $allergens[mb_strtolower($allergen)] = $allergen;
        }
        if (count($allergens) > 20) {
            $errors[] = 'Masukkan maksimal 20 jenis alergi.';
        }

        if (!$errors) {
            try {
                $koneksi->begin_transaction();

                $timezone = 'Asia/Jakarta';
                $statement = $koneksi->prepare(
                    'INSERT INTO user_preferences (user_id, weekly_budget_idr, default_location_label, timezone)
                     VALUES (?, ?, NULLIF(?, \'\'), ?)
                     ON DUPLICATE KEY UPDATE weekly_budget_idr = VALUES(weekly_budget_idr),
                       default_location_label = VALUES(default_location_label), timezone = VALUES(timezone)'
                );
                $statement->bind_param('iiss', $userId, $budget, $location, $timezone);
                $statement->execute();
                $statement->close();

                $existingMember = $koneksi->prepare(
                    'SELECT id FROM family_members WHERE user_id = ? ORDER BY id LIMIT 1'
                );
                $existingMember->bind_param('i', $userId);
                $existingMember->execute();
                $memberRow = $existingMember->get_result()->fetch_assoc();
                $existingMember->close();

                $birthValue = $birthDate;
                $heightValue = $height;
                $weightValue = $weight;
                if ($memberRow) {
                    $memberId = (int) $memberRow['id'];
                    $statement = $koneksi->prepare(
                        'UPDATE family_members
                         SET name = ?, birth_date = NULLIF(?, \'\'), gender = ?,
                             height_cm = NULLIF(?, \'\'), weight_kg = NULLIF(?, \'\'), activity_level = ?
                         WHERE id = ? AND user_id = ?'
                    );
                    $statement->bind_param(
                        'ssssssii',
                        $memberName,
                        $birthValue,
                        $gender,
                        $heightValue,
                        $weightValue,
                        $activity,
                        $memberId,
                        $userId
                    );
                } else {
                    $statement = $koneksi->prepare(
                        'INSERT INTO family_members
                           (user_id, name, birth_date, gender, height_cm, weight_kg, activity_level)
                         VALUES (?, ?, NULLIF(?, \'\'), ?, NULLIF(?, \'\'), NULLIF(?, \'\'), ?)'
                    );
                    $statement->bind_param(
                        'issssss',
                        $userId,
                        $memberName,
                        $birthValue,
                        $gender,
                        $heightValue,
                        $weightValue,
                        $activity
                    );
                }
                $statement->execute();
                $statement->close();

                $statement = $koneksi->prepare('DELETE FROM user_diet_preferences WHERE user_id = ?');
                $statement->bind_param('i', $userId);
                $statement->execute();
                $statement->close();
                $statement = $koneksi->prepare(
                    'INSERT INTO user_diet_preferences (user_id, diet_code) VALUES (?, ?)'
                );
                foreach ($diets as $diet) {
                    $statement->bind_param('is', $userId, $diet);
                    $statement->execute();
                }
                $statement->close();

                $statement = $koneksi->prepare('DELETE FROM user_allergens WHERE user_id = ?');
                $statement->bind_param('i', $userId);
                $statement->execute();
                $statement->close();
                $statement = $koneksi->prepare(
                    'INSERT INTO user_allergens (user_id, allergen_name, normalized_name) VALUES (?, ?, ?)'
                );
                foreach ($allergens as $normalized => $allergen) {
                    $statement->bind_param('iss', $userId, $allergen, $normalized);
                    $statement->execute();
                }
                $statement->close();

                $koneksi->commit();
                setFlash('success', 'Profil gizi berhasil disimpan.');
                redirectTo('beranda.php');
            } catch (mysqli_sql_exception $exception) {
                $koneksi->rollback();
                error_log('Onboarding database error: ' . $exception->getMessage());
                http_response_code(500);
                $errors[] = 'Profil belum dapat disimpan. Periksa koneksi database lalu coba lagi.';
            }
        }
    }

    $member = [
        'name' => $memberName ?? '',
        'birth_date' => $birthDate ?? '',
        'gender' => $gender ?? 'unspecified',
        'height_cm' => $height ?? '',
        'weight_kg' => $weight ?? '',
        'activity_level' => $activity ?? 'sedentary',
    ];
    $preferences = [
        'weekly_budget_idr' => $budget ?? 1000000,
        'default_location_label' => $location ?? '',
    ];
    $selectedDiets = $diets ?? ['halal'];
    $allergenNames = isset($allergens) ? array_values($allergens) : [];
}

$pageTitle = $editing ? 'Preferensi gizi' : 'Atur profil gizi';
$activeNav = 'keluarga';
require __DIR__ . '/includes/app-header.php';
?>
<section class="page-heading">
  <p class="eyebrow"><?= $editing ? 'Preferensi keluarga' : 'Langkah pertama' ?></p>
  <h1><?= $editing ? 'Ubah profil gizi' : 'Kenali kebutuhan keluargamu' ?></h1>
  <p>Data kesehatan digunakan untuk menyesuaikan rekomendasi. Perkiraan gizi bukan pengganti saran tenaga kesehatan.</p>
</section>

<form class="app-card form-card" method="post" action="onboarding.php<?= $editing ? '?edit=1' : '' ?>">
  <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
  <?php foreach ($errors as $error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endforeach; ?>

  <fieldset class="form-section">
    <legend>Profil utama</legend>
    <div class="form-grid">
      <label class="form-field">Nama anggota keluarga
        <input name="member_name" required maxlength="120" value="<?= e((string) ($member['name'] ?? $userName)) ?>">
      </label>
      <label class="form-field">Tanggal lahir (opsional)
        <input id="birth-date" type="date" name="birth_date" max="<?= date('Y-m-d') ?>"
               value="<?= e((string) ($member['birth_date'] ?? '')) ?>">
      </label>
      <label class="form-field">Jenis kelamin
        <select id="member-gender" name="gender">
          <?php foreach (['unspecified' => 'Pilih nanti', 'female' => 'Perempuan', 'male' => 'Laki-laki', 'other' => 'Lainnya'] as $value => $label): ?>
            <option value="<?= e($value) ?>" <?= ($member['gender'] ?? 'unspecified') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label class="form-field">Tinggi badan (cm, opsional)
        <input id="member-height" type="number" name="height_cm" min="30" max="250" step="0.1"
               value="<?= e((string) ($member['height_cm'] ?? '')) ?>">
      </label>
      <label class="form-field">Berat badan (kg, opsional)
        <input id="member-weight" type="number" name="weight_kg" min="2" max="400" step="0.1"
               value="<?= e((string) ($member['weight_kg'] ?? '')) ?>">
      </label>
      <label class="form-field">Tingkat aktivitas
        <select id="member-activity" name="activity_level">
          <?php foreach (['sedentary' => 'Pasif', 'light' => 'Ringan · 1–3×/minggu', 'moderate' => 'Aktif · 3–5×/minggu', 'very_active' => 'Sangat aktif'] as $value => $label): ?>
            <option value="<?= e($value) ?>" <?= ($member['activity_level'] ?? 'sedentary') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
  </fieldset>

  <fieldset class="form-section">
    <legend>Pola makan & alergi</legend>
    <div class="diet-grid">
      <?php
      $dietLabels = [
          'halal' => 'Halal',
          'vegetarian' => 'Vegetarian',
          'vegan' => 'Vegan',
          'low_sodium' => 'Rendah garam',
          'low_sugar' => 'Rendah gula',
          'low_calorie' => 'Rendah kalori',
      ];
      foreach ($dietLabels as $code => $label):
      ?>
        <label class="check-card">
          <input type="checkbox" name="diets[]" value="<?= e($code) ?>"
                 <?= in_array($code, $selectedDiets, true) ? 'checked' : '' ?>>
          <span><?= e($label) ?></span>
        </label>
      <?php endforeach; ?>
    </div>
    <label class="form-field">Alergi makanan (pisahkan dengan koma)
      <textarea name="allergens" rows="3" maxlength="2500"
                placeholder="Contoh: kacang, udang, susu"><?= e(implode(', ', $allergenNames)) ?></textarea>
      <small>Alergi yang dicantumkan akan mengecualikan resep yang mengandung nama bahan tersebut.</small>
    </label>
  </fieldset>

  <fieldset class="form-section">
    <legend>Anggaran & lokasi</legend>
    <div class="form-grid">
      <label class="form-field">Budget mingguan (Rp 300.000–Rp 2.000.000)
        <input id="weekly-budget" type="number" name="weekly_budget_idr" step="1" inputmode="numeric"
               required value="<?= e((string) ($preferences['weekly_budget_idr'] ?? 1000000)) ?>">
        <small id="budget-category">Nilai di luar rentang otomatis disesuaikan.</small>
      </label>
      <label class="form-field">Kota/lokasi (opsional)
        <input name="location" maxlength="191" placeholder="Contoh: Mampang, Jakarta Selatan"
               value="<?= e((string) ($preferences['default_location_label'] ?? '')) ?>">
      </label>
    </div>
  </fieldset>

  <div class="calorie-estimate" id="calorie-estimate" role="status" aria-live="polite">
    Isi tanggal lahir, jenis kelamin, tinggi, dan berat untuk melihat estimasi kebutuhan energi dewasa.
  </div>

  <div class="form-actions">
    <button class="submit-button" type="submit"><?= $editing ? 'Simpan perubahan' : 'Simpan & lanjutkan' ?></button>
    <?php if ($editing): ?><a class="text-link" href="beranda.php">Batal</a><?php endif; ?>
  </div>
</form>
<script src="onboarding.js" defer></script>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
