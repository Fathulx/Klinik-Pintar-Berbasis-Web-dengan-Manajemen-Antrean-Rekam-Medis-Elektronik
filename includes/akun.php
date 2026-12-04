<?php
require_once __DIR__ . '/helper.php';
require_once __DIR__ . '/webpush.php';

define('MAKS_GAGAL', 5);
define('DURASI_KUNCI', 900); // 15 menit

// Mencatat satu login gagal. Penambahan dilakukan di database agar tebakan
// yang dikirim bersamaan tetap terhitung semua. Mengembalikan true bila akun
// baru saja dikunci.
function catat_login_gagal(PDO $pdo, $userId)
{
    $pdo->prepare('UPDATE users SET login_gagal = login_gagal + 1 WHERE id = ?')->execute([(int) $userId]);
    $kunci = $pdo->prepare('UPDATE users SET login_gagal = 0, terkunci_hingga = ? WHERE id = ? AND login_gagal >= ?');
    $kunci->execute([date('Y-m-d H:i:s', time() + DURASI_KUNCI), (int) $userId, MAKS_GAGAL]);
    return $kunci->rowCount() > 0;
}

// Mengganti password akun dengan password sementara yang wajib diganti saat
// login berikutnya, sekaligus membuka kunci login. Mengembalikan password
// sementara untuk ditampilkan sekali kepada yang mereset.
function atur_password_sementara(PDO $pdo, $userId)
{
    $sementara = buat_password_sementara();
    $pdo->prepare(
        'UPDATE users SET password = ?, wajib_ganti_password = 1,
         login_gagal = 0, terkunci_hingga = NULL WHERE id = ?'
    )->execute([password_hash($sementara, PASSWORD_DEFAULT), (int) $userId]);
    cabut_push_lain($pdo, $userId);
    return $sementara;
}
