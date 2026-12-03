<?php
// Hitungan gagal ditambah langsung di database (bukan baca-tambah-tulis),
// supaya tebakan yang dikirim bersamaan tetap terhitung semua.
function test_login_gagal_kelima_mengunci_akun()
{
    $pdo = test_pdo();
    $id = buat_user_uji($pdo, 'admin');
    for ($i = 1; $i <= 4; $i++) {
        sama(false, catat_login_gagal($pdo, $id), "gagal ke-$i belum terkunci");
    }
    sama(true, catat_login_gagal($pdo, $id), 'gagal ke-5 mengunci');
    $st = $pdo->prepare('SELECT login_gagal, terkunci_hingga FROM users WHERE id = ?');
    $st->execute([$id]);
    $u = $st->fetch();
    sama('0', (string) $u['login_gagal'], 'hitungan direset setelah dikunci');
    cek(strtotime($u['terkunci_hingga']) > time() + 800, 'terkunci sekitar 15 menit');
}

require_once __DIR__ . '/../includes/akun.php';

function test_atur_password_sementara()
{
    $pdo = test_pdo();
    $id = buat_user_uji($pdo, 'admin');
    $pdo->prepare('UPDATE users SET login_gagal = 3, terkunci_hingga = ? WHERE id = ?')
        ->execute([date('Y-m-d H:i:s', time() + 600), $id]);

    $sementara = atur_password_sementara($pdo, $id);
    cek(validasi_password($sementara) === null, 'password sementara memenuhi aturan');

    $st = $pdo->prepare('SELECT password, wajib_ganti_password, login_gagal, terkunci_hingga FROM users WHERE id = ?');
    $st->execute([$id]);
    $u = $st->fetch();
    cek(password_verify($sementara, $u['password']), 'password sementara cocok');
    cek(!password_verify('Lama12345', $u['password']), 'password lama tidak berlaku');
    sama('1', (string) $u['wajib_ganti_password'], 'wajib ganti');
    sama('0', (string) $u['login_gagal'], 'login_gagal direset');
    sama(null, $u['terkunci_hingga'], 'kunci dihapus');
}

function test_cli_hanya_dari_command_line()
{
    // cek statis: baris pertama yang dieksekusi skrip menolak selain CLI
    $isi = file_get_contents(__DIR__ . '/../tools/reset_superadmin.php');
    cek(preg_match("/PHP_SAPI\s*!==\s*'cli'/", $isi) === 1, 'skrip memeriksa PHP_SAPI');
}
