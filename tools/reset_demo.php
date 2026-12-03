<?php
// Menghapus SEMUA data lalu mengisi ulang akun demo dari database/seed_demo.sql.
// Hanya dari command line, dan hanya untuk database demo lokal:
//
//   php tools/reset_demo.php
//
// Semua akun demo memakai password Demo@12345.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Skrip ini hanya dapat dijalankan dari command line.');
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/data_demo.php';

$pdo = db();
reset_data_demo($pdo);
$pdo->prepare('INSERT INTO log_aktivitas (user_id, aksi, detail, ip_address) VALUES (NULL, ?, ?, ?)')
    ->execute(['reset_demo', 'data demo diisi ulang', 'cli']);
echo "Data demo direset. Semua akun demo memakai password Demo@12345.\n";
