<?php
declare(strict_types=1);

require __DIR__ . '/app-bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$userId = filter_var(
    $_SESSION['user_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

echo json_encode(['is_authenticated' => $userId !== false], JSON_THROW_ON_ERROR);
