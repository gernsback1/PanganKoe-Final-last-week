<?php
declare(strict_types=1);

require __DIR__ . '/app-bootstrap.php';
$userId = requireAuth();
requireOnboarding($userId);

$errors = [];
$formValues = null;
$allowedGenders = ['female', 'male', 'other', 'unspecified'];
$allowedActivity = ['sedentary', 'light', 'moderate', 'very_active'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        $errors[] = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $memberId = filter_var($_POST['member_id'] ?? 0, FILTER_VALIDATE_INT);

        if ($action === 'delete' && $memberId !== false && $memberId > 0) {
            $countStatement = $koneksi->prepare('SELECT COUNT(*) AS total FROM family_members WHERE user_id = ?');
            $countStatement->bind_param('i', $userId);
            $countStatement->execute();
            $totalMembers = (int) $countStatement->get_result()->fetch_assoc()['total'];
            $countStatement->close();

            if ($totalMembers <= 1) {
                $errors[] = 'Profil keluarga utama harus tetap tersedia.';
            } else {
                $statement = $koneksi->prepare('DELETE FROM family_members WHERE id = ? AND user_id = ?');
                $statement->bind_param('ii', $memberId, $userId);
                $statement->execute();
                $statement->close();
                setFlash('success', 'Anggota keluarga berhasil dihapus.');
                redirectTo('keluarga.php');
            }
        } elseif ($action === 'save') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $birthDate = trim((string) ($_POST['birth_date'] ?? ''));
            $gender = (string) ($_POST['gender'] ?? 'unspecified');
            $height = trim((string) ($_POST['height_cm'] ?? ''));
            $weight = trim((string) ($_POST['weight_kg'] ?? ''));
            $activity = (string) ($_POST['activity_level'] ?? 'sedentary');
            $formValues = [
                'id' => $memberId !== false ? $memberId : 0,
                'name' => $name,
                'birth_date' => $birthDate,
                'gender' => $gender,
                'height_cm' => $height,
                'weight_kg' => $weight,
                'activity_level' => $activity,
            ];

            if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
                $errors[] = 'Nama harus terdiri dari 2–120 karakter.';
            }
            if (!in_array($gender, $allowedGenders, true) || !in_array($activity, $allowedActivity, true)) {
                $errors[] = 'Pilih jenis kelamin dan aktivitas yang tersedia.';
            }
            if ($birthDate !== '') {
                $birth = DateTimeImmutable::createFromFormat('!Y-m-d', $birthDate);
                $dateErrors = DateTimeImmutable::getLastErrors();
                if (!$birth || ($dateErrors !== false && ($dateErrors['warning_count'] || $dateErrors['error_count']))
                    || $birth->format('Y-m-d') !== $birthDate || $birth > new DateTimeImmutable('today')) {
                    $errors[] = 'Tanggal lahir tidak valid.';
                }
            }
            if (($height === '') !== ($weight === '')) {
                $errors[] = 'Tinggi dan berat harus diisi bersama atau dibiarkan kosong.';
            } elseif ($height !== '' && (
                !is_numeric($height) || (float) $height < 30 || (float) $height > 250
                || !is_numeric($weight) || (float) $weight < 2 || (float) $weight > 400
            )) {
                $errors[] = 'Periksa kembali tinggi dan berat.';
            }

            if (!$errors) {
                $birthValue = $birthDate;
                $heightValue = $height;
                $weightValue = $weight;
                if ($memberId !== false && $memberId > 0) {
                    $statement = $koneksi->prepare(
                        'UPDATE family_members
                         SET name = ?, birth_date = NULLIF(?, \'\'), gender = ?,
                             height_cm = NULLIF(?, \'\'), weight_kg = NULLIF(?, \'\'), activity_level = ?
                         WHERE id = ? AND user_id = ?'
                    );
                    $statement->bind_param(
                        'ssssssii',
                        $name,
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
                        $name,
                        $birthValue,
                        $gender,
                        $heightValue,
                        $weightValue,
                        $activity
                    );
                }
                $statement->execute();
                $statement->close();
                setFlash('success', 'Profil anggota keluarga berhasil disimpan.');
                redirectTo('keluarga.php');
            }
        } else {
            $errors[] = 'Aksi tidak dikenali.';
        }
    }
}

$statement = $koneksi->prepare(
    'SELECT id, name, birth_date, gender, height_cm, weight_kg, activity_level
     FROM family_members WHERE user_id = ? ORDER BY id'
);
$statement->bind_param('i', $userId);
$statement->execute();
$members = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
$statement->close();

$editingMember = null;
$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT);
if ($editId !== false && $editId !== null && $editId > 0) {
    $statement = $koneksi->prepare(
        'SELECT id, name, birth_date, gender, height_cm, weight_kg, activity_level
         FROM family_members WHERE id = ? AND user_id = ?'
    );
    $statement->bind_param('ii', $editId, $userId);
    $statement->execute();
    $editingMember = $statement->get_result()->fetch_assoc() ?: null;
    $statement->close();
}

$formMember = $formValues ?? $editingMember ?? [];
$showForm = $editingMember !== null || isset($_GET['new']) || $formValues !== null;
$pageTitle = 'Profil keluarga';
$activeNav = 'keluarga';
require __DIR__ . '/includes/app-header.php';
?>
<section class="page-heading">
  <p class="eyebrow">Profil & pengaturan</p>
  <h1>Anggota keluarga</h1>
  <p>Atur profil yang digunakan untuk menyusun rekomendasi menu keluarga.</p>
</section>
<?php foreach ($errors as $error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endforeach; ?>

<div class="family-layout">
  <section class="app-card">
    <div class="card-heading">
      <h2>Profil tersimpan</h2>
      <a class="secondary-button" href="keluarga.php?new=1">Tambah anggota</a>
    </div>
    <?php foreach ($members as $familyMember): ?>
      <article class="family-row">
        <div>
          <h3><?= e($familyMember['name']) ?></h3>
          <p>
            <?= $familyMember['birth_date'] ? e($familyMember['birth_date']) . ' · ' : '' ?>
            <?= $familyMember['height_cm'] !== null && $familyMember['weight_kg'] !== null
                ? e((string) $familyMember['height_cm']) . ' cm · ' . e((string) $familyMember['weight_kg']) . ' kg'
                : 'Data ukuran tubuh belum diisi' ?>
          </p>
        </div>
        <div class="inline-actions">
          <a class="text-link" href="keluarga.php?edit=<?= (int) $familyMember['id'] ?>">Ubah</a>
          <?php if (count($members) > 1): ?>
            <form method="post" action="keluarga.php" onsubmit="return confirm('Hapus profil ini?')">
              <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="member_id" value="<?= (int) $familyMember['id'] ?>">
              <button class="text-button danger-text" type="submit">Hapus</button>
            </form>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </section>

  <?php if ($showForm): ?>
    <form class="app-card form-card" method="post" action="keluarga.php">
      <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="member_id" value="<?= (int) ($formMember['id'] ?? 0) ?>">
      <h2><?= $editingMember ? 'Ubah anggota' : 'Tambah anggota' ?></h2>
      <label class="form-field">Nama
        <input name="name" required maxlength="120" value="<?= e((string) ($formMember['name'] ?? '')) ?>">
      </label>
      <label class="form-field">Tanggal lahir
        <input type="date" name="birth_date" value="<?= e((string) ($formMember['birth_date'] ?? '')) ?>">
      </label>
      <div class="form-grid">
        <label class="form-field">Jenis kelamin
          <select name="gender">
            <?php foreach (['unspecified' => 'Pilih nanti', 'female' => 'Perempuan', 'male' => 'Laki-laki', 'other' => 'Lainnya'] as $value => $label): ?>
              <option value="<?= e($value) ?>" <?= ($formMember['gender'] ?? 'unspecified') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="form-field">Aktivitas
          <select name="activity_level">
            <?php foreach (['sedentary' => 'Pasif', 'light' => 'Ringan', 'moderate' => 'Aktif', 'very_active' => 'Sangat aktif'] as $value => $label): ?>
              <option value="<?= e($value) ?>" <?= ($formMember['activity_level'] ?? 'sedentary') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="form-field">Tinggi (cm)
          <input type="number" name="height_cm" min="30" max="250" step="0.1"
                 value="<?= e((string) ($formMember['height_cm'] ?? '')) ?>">
        </label>
        <label class="form-field">Berat (kg)
          <input type="number" name="weight_kg" min="2" max="400" step="0.1"
                 value="<?= e((string) ($formMember['weight_kg'] ?? '')) ?>">
        </label>
      </div>
      <button class="submit-button" type="submit">Simpan profil</button>
    </form>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
