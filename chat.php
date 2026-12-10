<?php
declare(strict_types=1);

require __DIR__ . '/app-bootstrap.php';
$userId = requireAuth();
requireOnboarding($userId);

$statement = $koneksi->prepare(
    'SELECT id FROM chat_conversations WHERE user_id = ? ORDER BY updated_at DESC LIMIT 1'
);
$statement->bind_param('i', $userId);
$statement->execute();
$conversation = $statement->get_result()->fetch_assoc();
$statement->close();

$messages = [];
if ($conversation) {
    $conversationId = (int) $conversation['id'];
    $statement = $koneksi->prepare(
        'SELECT role, message_text, created_at FROM chat_messages
         WHERE conversation_id = ? ORDER BY created_at DESC LIMIT 60'
    );
    $statement->bind_param('i', $conversationId);
    $statement->execute();
    $messages = array_reverse($statement->get_result()->fetch_all(MYSQLI_ASSOC));
    $statement->close();
}

$today = date('Y-m-d');
$statement = $koneksi->prepare(
    'SELECT user_message_count FROM daily_chat_usage WHERE user_id = ? AND usage_date = ?'
);
$statement->bind_param('is', $userId, $today);
$statement->execute();
$usage = $statement->get_result()->fetch_assoc();
$statement->close();
$remaining = max(0, 10 - (int) ($usage['user_message_count'] ?? 0));

$pageTitle = 'Chat Gizi';
$activeNav = 'chat';
require __DIR__ . '/includes/app-header.php';
?>
<section class="page-heading">
  <p class="eyebrow">Asisten nutrisi</p>
  <h1>Tanya soal makan bergizi</h1>
  <p>Mode panduan dasar aktif. Jawaban AI belum tersambung; hindari mengandalkan chat untuk kondisi medis atau alergi berat.</p>
</section>

<section class="chat-panel app-card">
  <div class="chat-status">
    <span class="status-dot" aria-hidden="true"></span>
    <span>Mode panduan dasar · <strong id="chat-quota"><?= $remaining ?></strong> dari 10 pesan tersisa hari ini</span>
  </div>
  <div id="chat-messages" class="chat-messages" aria-live="polite">
    <?php if (!$messages): ?>
      <div class="chat-empty">
        <h2>Halo! Aku bisa bantu dengan tips dasar.</h2>
        <p>Contoh: ide menu tinggi protein atau cara belanja lebih hemat.</p>
      </div>
    <?php else: ?>
      <?php foreach ($messages as $message): ?>
        <article class="chat-message <?= $message['role'] === 'user' ? 'message-user' : 'message-assistant' ?>">
          <span><?= $message['role'] === 'user' ? 'Kamu' : 'PanganKoe' ?></span>
          <p><?= nl2br(e($message['message_text'])) ?></p>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
  <div class="quick-prompts" aria-label="Contoh pertanyaan">
    <button type="button" data-prompt="Apa ide menu tinggi protein yang sederhana?">Menu tinggi protein</button>
    <button type="button" data-prompt="Bagaimana cara menghemat belanja makanan mingguan?">Tips belanja hemat</button>
    <button type="button" data-prompt="Berikan ide makanan bergizi untuk keluarga.">Ide menu keluarga</button>
  </div>
  <form id="chat-form" class="chat-form">
    <input type="hidden" id="chat-csrf" value="<?= e(csrfToken()) ?>">
    <label class="sr-only" for="chat-input">Tulis pertanyaan</label>
    <textarea id="chat-input" maxlength="2000" rows="2" placeholder="Tulis pertanyaanmu…" required></textarea>
    <button class="submit-button" type="submit" id="chat-send" <?= $remaining === 0 ? 'disabled' : '' ?>>Kirim</button>
  </form>
  <p id="chat-error" class="form-error" role="alert" hidden></p>
</section>
<script src="chat.js" defer></script>
<?php require __DIR__ . '/includes/app-footer.php'; ?>
