<?php
declare(strict_types=1);

require __DIR__ . '/app-bootstrap.php';

$mode = isset($_GET['mode']) && $_GET['mode'] === 'register' ? 'register' : 'login';
$errors = [];
$name = '';
$email = '';

if (currentUserId() !== null) {
    redirectTo(onboardingComplete(currentUserId()) ? 'beranda.php' : 'onboarding.php');
}

$koneksi = requireDatabase();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken()) {
        http_response_code(400);
        $errors[] = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } else {
        $postedMode = $_POST['mode'] ?? 'login';
        $mode = $postedMode === 'register' ? 'register' : 'login';
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $errors[] = 'Masukkan alamat email yang valid.';
        }

        if ($mode === 'register') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $confirmation = (string) ($_POST['password_confirmation'] ?? '');

            if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
                $errors[] = 'Nama harus terdiri dari 3–120 karakter.';
            }
            if (strlen($password) < 12 || strlen($password) > 72) {
                $errors[] = 'Password harus terdiri dari 12–72 karakter.';
            }
            if (!hash_equals($password, $confirmation)) {
                $errors[] = 'Konfirmasi password tidak sama.';
            }
            if (($_POST['health_consent'] ?? '') !== 'yes') {
                $errors[] = 'Persetujuan pengolahan data kesehatan diperlukan untuk menggunakan fitur gizi.';
            }
        } elseif ($password === '' || strlen($password) > 72) {
            $errors[] = 'Masukkan password.';
        }

        if (!$errors) {
            try {
                if ($mode === 'register') {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $koneksi->begin_transaction();

                    $statement = $koneksi->prepare(
                        'INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)'
                    );
                    $statement->bind_param('sss', $name, $email, $passwordHash);
                    $statement->execute();
                    $userId = (int) $koneksi->insert_id;
                    $statement->close();

                    $consentType = 'sensitive_health_data';
                    $policyVersion = '2026-12-08';
                    $statement = $koneksi->prepare(
                        'INSERT INTO user_consents (user_id, consent_type, policy_version) VALUES (?, ?, ?)'
                    );
                    $statement->bind_param('iss', $userId, $consentType, $policyVersion);
                    $statement->execute();
                    $statement->close();
                    $koneksi->commit();
                } else {
                    $statement = $koneksi->prepare(
                        'SELECT id, password_hash, account_status FROM users WHERE email = ? LIMIT 1'
                    );
                    $statement->bind_param('s', $email);
                    $statement->execute();
                    $account = $statement->get_result()->fetch_assoc();
                    $statement->close();

                    if (
                        !$account
                        || $account['account_status'] !== 'active'
                        || !is_string($account['password_hash'])
                        || !password_verify($password, $account['password_hash'])
                    ) {
                        $errors[] = 'Email atau password tidak sesuai.';
                    } else {
                        $userId = (int) $account['id'];
                        $statement = $koneksi->prepare(
                            'UPDATE users SET last_login_at = CURRENT_TIMESTAMP WHERE id = ?'
                        );
                        $statement->bind_param('i', $userId);
                        $statement->execute();
                        $statement->close();
                    }
                }

                if (!$errors) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $userId;
                    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                    redirectTo(
                        onboardingComplete($userId) ? 'beranda.php' : 'onboarding.php'
                    );
                }
            } catch (mysqli_sql_exception $exception) {
                if ($koneksi->errno !== 0) {
                    $koneksi->rollback();
                }
                if ($mode === 'register' && (int) $exception->getCode() === 1062) {
                    $errors[] = 'Email tersebut sudah terdaftar. Silakan masuk.';
                } else {
                    error_log('Authentication database error: ' . $exception->getMessage());
                    http_response_code(500);
                    $errors[] = 'Akun belum dapat diproses. Periksa koneksi database lalu coba lagi.';
                }
            }
        }
    }
}

$pageTitle = $mode === 'register' ? 'Buat akun' : 'Masuk';
require __DIR__ . '/includes/app-header.php';
?>
<section class="auth-layout">
  <div class="auth-intro">
    <p class="eyebrow">PanganKoe · Teman makan keluarga</p>
    <h1><?= $mode === 'register' ? 'Mulai hidup lebih bergizi.' : 'Selamat datang kembali.' ?></h1>
    <p>Rencanakan menu keluarga, perhatikan kebutuhan gizi, dan kelola anggaran dalam satu tempat.</p>
  </div>
  <form class="app-card auth-card" method="post" action="auth.php?mode=<?= e($mode) ?>" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
    <input type="hidden" name="mode" value="<?= e($mode) ?>">
    <h2><?= $mode === 'register' ? 'Buat akun baru' : 'Masuk ke akun' ?></h2>
    <?php foreach ($errors as $error): ?>
      <p class="form-error" role="alert"><?= e($error) ?></p>
    <?php endforeach; ?>

    <?php if ($mode === 'register'): ?>
      <label class="form-field">Nama lengkap
        <input type="text" name="name" autocomplete="name" maxlength="120" required
               value="<?= e($name) ?>">
      </label>
    <?php endif; ?>

    <label class="form-field">Email
      <input type="email" name="email" autocomplete="email" maxlength="254" required
             value="<?= e($email) ?>">
    </label>
    <label class="form-field">Password
      <input type="password" name="password" autocomplete="<?= $mode === 'register' ? 'new-password' : 'current-password' ?>"
           minlength="<?= $mode === 'register' ? '12' : '1' ?>" maxlength="72" required>
      <?php if ($mode === 'register'): ?><small>Gunakan minimal 12 karakter.</small><?php endif; ?>
    </label>

    <?php if ($mode === 'register'): ?>
      <label class="form-field">Ulangi password
        <input type="password" name="password_confirmation" autocomplete="new-password"
               minlength="12" maxlength="72" required>
      </label>
      <label class="consent-field">
        <input type="checkbox" name="health_consent" value="yes" required>
        <span>Saya menyetujui pemrosesan data kesehatan keluarga untuk personalisasi fitur PanganKoe.</span>
      </label>
    <?php endif; ?>

    <button class="submit-button" type="submit"><?= $mode === 'register' ? 'Daftar' : 'Masuk' ?></button>
    <p class="auth-switch">
      <?= $mode === 'register' ? 'Sudah punya akun?' : 'Belum punya akun?' ?>
      <a href="auth.php?mode=<?= $mode === 'register' ? 'login' : 'register' ?>">
        <?= $mode === 'register' ? 'Masuk' : 'Daftar' ?>
      </a>
    </p>
  </form>
</section>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
