<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = getenv('PANGANKOE_DB_HOST') ?: 'localhost';
$username = getenv('PANGANKOE_DB_USER') ?: 'root';
$password = getenv('PANGANKOE_DB_PASSWORD') ?: '';
$database = getenv('PANGANKOE_DB_NAME') ?: 'pangankoe_web';
$port = (int) (getenv('PANGANKOE_DB_PORT') ?: 3306);

$koneksi = new mysqli($host, $username, $password, $database, $port);
$koneksi->set_charset("utf8mb4");
$koneksi->query("SET time_zone = '+07:00'");
?>