<?php
declare(strict_types=1);

require __DIR__ . '/../app-bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

$userId = currentUserId();
if ($userId === null) {
    respond(401, ['error' => 'Silakan masuk untuk menggunakan chat.']);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, ['error' => 'Metode permintaan tidak didukung.']);
}

$csrf = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!is_string($csrf) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
    respond(403, ['error' => 'Sesi formulir tidak valid. Muat ulang halaman lalu coba lagi.']);
}

$koneksi = requireDatabase();
$accountStatement = $koneksi->prepare('SELECT account_status FROM users WHERE id = ?');
$accountStatement->bind_param('i', $userId);
$accountStatement->execute();
$account = $accountStatement->get_result()->fetch_assoc();
$accountStatement->close();
if (!$account || $account['account_status'] !== 'active') {
    respond(401, ['error' => 'Sesi akun tidak aktif. Silakan masuk kembali.']);
}

$payload = json_decode(file_get_contents('php://input'), true);
$message = is_array($payload) && isset($payload['message']) && is_string($payload['message'])
    ? trim($payload['message'])
    : '';
if ($message === '' || mb_strlen($message) > 2000) {
    respond(422, ['error' => 'Pesan harus berisi 1–2.000 karakter.']);
}
if (!onboardingComplete($userId)) {
    respond(403, ['error' => 'Lengkapi profil gizi sebelum menggunakan chat.']);
}

$dietContext = [];
$statement = $koneksi->prepare('SELECT diet_code FROM user_diet_preferences WHERE user_id = ?');
$statement->bind_param('i', $userId);
$statement->execute();
$contextResult = $statement->get_result();
while ($row = $contextResult->fetch_assoc()) {
    $dietContext[] = $row['diet_code'];
}
$statement->close();

$allergenContext = [];
$statement = $koneksi->prepare('SELECT allergen_name FROM user_allergens WHERE user_id = ?');
$statement->bind_param('i', $userId);
$statement->execute();
$contextResult = $statement->get_result();
while ($row = $contextResult->fetch_assoc()) {
    $allergenContext[] = $row['allergen_name'];
}
$statement->close();

$lowerMessage = mb_strtolower($message);
if (preg_match('/\b(dada|sesak napas|pingsan|anafilaksis|overdosis|bunuh diri)\b/u', $lowerMessage)) {
    $answer = 'Keluhan ini dapat memerlukan bantuan segera. Hubungi layanan darurat atau tenaga kesehatan sekarang; jangan mengandalkan chat untuk kondisi gawat.';
} elseif (preg_match('/\b(alergi|alergen|reaksi alergi)\b/u', $lowerMessage)) {
    $answer = 'Untuk alergi, hindari bahan pemicu dan periksa label serta risiko kontaminasi silang. Reaksi berat seperti sesak napas atau bengkak memerlukan pertolongan medis segera. Data menu PanganKoe adalah estimasi dan bukan jaminan keamanan alergi.';
} elseif (preg_match('/\b(protein|tinggi protein)\b/u', $lowerMessage)) {
    $answer = 'Untuk variasi protein, kamu bisa mengombinasikan tempe, tahu, telur, ikan, atau ayam sesuai pola makan dan alergi keluarga. Sertakan sayur dan sumber karbohidrat secukupnya; kebutuhan protein tiap orang berbeda menurut usia dan kondisi kesehatan.';
} elseif (preg_match('/\b(hemat|budget|anggaran|belanja)\b/u', $lowerMessage)) {
    $answer = 'Agar belanja lebih hemat, rencanakan beberapa menu dengan bahan yang sama, pilih bahan lokal yang sedang tersedia, dan cek stok sebelum belanja. Simpan bahan mudah rusak dengan benar dan sesuaikan porsi agar mengurangi sisa.';
} elseif (preg_match('/\b(menu|resep|makan|sarapan|sayur)\b/u', $lowerMessage)) {
    $answer = 'Coba susun piring dengan sumber karbohidrat, lauk berprotein, dan sayur atau buah. Pilih bahan sesuai alergi serta preferensi keluarga, lalu gunakan Rencana Menu untuk melihat resep yang tersedia. Nilai gizi pada aplikasi masih berupa estimasi.';
} else {
    $answer = 'Aku dapat membantu dengan panduan umum tentang perencanaan menu dan belanja bergizi. Coba tanyakan ide menu, sumber protein, atau tips mengatur anggaran. Jawaban ini bukan nasihat medis.';
}
$answer .= "\n\nCatatan: ini panduan dasar, bukan pengganti konsultasi ahli gizi atau tenaga kesehatan.";
if ($dietContext) {
    $answer = 'Preferensi profil yang digunakan: ' . implode(', ', $dietContext) . ".\n\n" . $answer;
}
if ($allergenContext) {
    $answer = 'Profil mencatat alergi/pemicu: ' . implode(', ', $allergenContext) .
        '. Tetap periksa label bahan dan risiko kontaminasi silang secara langsung.' . "\n\n" . $answer;
}

$today = date('Y-m-d');
$koneksi->begin_transaction();
try {
    $statement = $koneksi->prepare(
        'INSERT IGNORE INTO daily_chat_usage (user_id, usage_date, user_message_count) VALUES (?, ?, 0)'
    );
    $statement->bind_param('is', $userId, $today);
    $statement->execute();
    $statement->close();

    $statement = $koneksi->prepare(
        'SELECT user_message_count FROM daily_chat_usage WHERE user_id = ? AND usage_date = ? FOR UPDATE'
    );
    $statement->bind_param('is', $userId, $today);
    $statement->execute();
    $count = (int) $statement->get_result()->fetch_assoc()['user_message_count'];
    $statement->close();
    if ($count >= 10) {
        $koneksi->commit();
        respond(429, ['error' => 'Kuota gratis hari ini sudah habis. Coba lagi besok.']);
    }

    $statement = $koneksi->prepare(
        'UPDATE daily_chat_usage SET user_message_count = user_message_count + 1
         WHERE user_id = ? AND usage_date = ?'
    );
    $statement->bind_param('is', $userId, $today);
    $statement->execute();
    $statement->close();

    $statement = $koneksi->prepare(
        'SELECT id FROM chat_conversations WHERE user_id = ? ORDER BY updated_at DESC LIMIT 1'
    );
    $statement->bind_param('i', $userId);
    $statement->execute();
    $conversation = $statement->get_result()->fetch_assoc();
    $statement->close();
    if (!$conversation) {
        $title = mb_substr($message, 0, 80);
        $statement = $koneksi->prepare(
            'INSERT INTO chat_conversations (user_id, title) VALUES (?, ?)'
        );
        $statement->bind_param('is', $userId, $title);
        $statement->execute();
        $conversationId = (int) $koneksi->insert_id;
        $statement->close();
    } else {
        $conversationId = (int) $conversation['id'];
    }

    $statement = $koneksi->prepare(
        'INSERT INTO chat_messages (conversation_id, role, message_text) VALUES (?, ?, ?)'
    );
    $role = 'user';
    $statement->bind_param('iss', $conversationId, $role, $message);
    $statement->execute();
    $role = 'assistant';
    $statement->bind_param('iss', $conversationId, $role, $answer);
    $statement->execute();
    $statement->close();

    $remaining = 9 - $count;
    $koneksi->commit();
    respond(200, ['answer' => $answer, 'remaining' => $remaining]);
} catch (mysqli_sql_exception $exception) {
    $koneksi->rollback();
    error_log('Nutrition chat database error: ' . $exception->getMessage());
    respond(500, ['error' => 'Pesan belum dapat disimpan. Coba lagi nanti.']);
}
