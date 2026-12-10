<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
ini_set('session.gc_maxlifetime', '2592000');
session_set_cookie_params([
    'lifetime' => 2592000,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function currentUserId(): ?int
{
    $userId = filter_var(
        $_SESSION['user_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    return $userId === false ? null : $userId;
}

function requireAuth(): int
{
    $userId = currentUserId();
    if ($userId === null) {
        header('Location: auth.php?mode=login');
        exit;
    }

    $connection = requireDatabase();
    $statement = $connection->prepare('SELECT account_status FROM users WHERE id = ?');
    $statement->bind_param('i', $userId);
    $statement->execute();
    $account = $statement->get_result()->fetch_assoc();
    $statement->close();
    if (!$account || $account['account_status'] !== 'active') {
        unset($_SESSION['user_id']);
        redirectTo('auth.php?mode=login');
    }

    return $userId;
}

function requireDatabase(): mysqli
{
    global $koneksi;

    if (!isset($koneksi)) {
        require __DIR__ . '/koneksi.php';
    }

    return $koneksi;
}

function csrfToken(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(): bool
{
    $submittedToken = $_POST['csrf_token'] ?? '';

    return is_string($submittedToken)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $submittedToken);
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function consumeFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return is_array($flash) ? $flash : null;
}

function redirectTo(string $location): never
{
    header('Location: ' . $location);
    exit;
}

function onboardingComplete(int $userId): bool
{
    $koneksi = requireDatabase();

    $statement = $koneksi->prepare(
        'SELECT EXISTS(SELECT 1 FROM user_preferences WHERE user_id = ?)
         AND EXISTS(SELECT 1 FROM family_members WHERE user_id = ?) AS is_complete'
    );
    $statement->bind_param('ii', $userId, $userId);
    $statement->execute();
    $complete = (bool) $statement->get_result()->fetch_assoc()['is_complete'];
    $statement->close();

    return $complete;
}

function requireOnboarding(int $userId): void
{
    if (!onboardingComplete($userId)) {
        redirectTo('onboarding.php');
    }
}
