<?php
// Menjalankan includes/session.php di proses PHP terpisah, karena sesi
// hanya bisa dimulai sekali per proses.
function _last_activity_setelah_require($tanpaPerpanjang)
{
    $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'klinik_sesi_uji';
    if (!is_dir($dir)) {
        mkdir($dir);
    }
    $skrip = $dir . DIRECTORY_SEPARATOR . 'anak.php';
    $session = var_export(realpath(__DIR__ . '/../includes/session.php'), true);
    $konstanta = $tanpaPerpanjang ? "define('SESI_TANPA_PERPANJANG', true);" : '';
    file_put_contents($skrip, "<?php
ini_set('session.save_path', " . var_export($dir, true) . ");
session_name('KLINIKSESS');
session_id('uji' . bin2hex(random_bytes(8)));
session_start();
\$_SESSION['last_activity'] = time() - 100;
session_write_close();
$konstanta
require $session;
echo \$_SESSION['last_activity'];
");
    $keluaran = shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($skrip) . ' 2>&1');
    return [(int) trim($keluaran), $keluaran];
}

function test_polling_tidak_memperpanjang_sesi()
{
    $awal = time() - 100;
    list($nilai, $mentah) = _last_activity_setelah_require(true);
    cek(abs($nilai - $awal) <= 2, 'last_activity tidak boleh diperbarui: ' . $mentah);
}

function test_halaman_biasa_memperpanjang_sesi()
{
    list($nilai, $mentah) = _last_activity_setelah_require(false);
    cek(abs($nilai - time()) <= 2, 'last_activity harus diperbarui: ' . $mentah);
}


// Ganti password (sendiri, lupa password, atau direset admin) membuat
// sesi lama tidak sah lagi; sesi lama tanpa sidik juga ditolak.
function test_sesi_tidak_sah_setelah_password_diganti()
{
    $lama = password_hash('Lama12345', PASSWORD_DEFAULT);
    $baru = password_hash('Baru12345', PASSWORD_DEFAULT);
    $sesi = ['id' => 1, 'sidik' => sidik_password($lama)];
    sama(true, sesi_masih_sah($sesi, $lama), 'password sama: sesi sah');
    sama(false, sesi_masih_sah($sesi, $baru), 'password diganti: sesi keluar');
    sama(false, sesi_masih_sah(['id' => 1], $lama), 'sesi tanpa sidik ditolak');
}
