<?php
function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

function url($path = '')
{
    return BASE_URL . '/' . ltrim($path, '/');
}

// URL lengkap (dengan domain) untuk tautan yang dibuka dari luar aplikasi, mis. email.
function url_absolut($path)
{
    return rtrim(APP_URL, '/') . '/' . ltrim($path, '/');
}

function redirect($path)
{
    header('Location: ' . url($path));
    exit;
}

function post($kunci, $trim = true)
{
    if (!isset($_POST[$kunci]) || !is_string($_POST[$kunci])) {
        return '';
    }
    return $trim ? trim($_POST[$kunci]) : $_POST[$kunci];
}

function set_flash($pesan, $tipe = 'ok')
{
    $_SESSION['flash'] = ['pesan' => $pesan, 'tipe' => $tipe];
}

function tampil_flash()
{
    if (!isset($_SESSION['flash'])) {
        return '';
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $kelas = $f['tipe'] === 'error'
        ? 'border-bata bg-bata/10 text-bata'
        : 'border-klinik bg-klinik/10 text-klinik';
    // assets/tombol.js menambahkan tombol tutup; pesan berhasil hilang sendiri
    return '<div class="flash mb-4 flex items-start gap-3 rounded-xl border px-3 py-2.5 text-sm ' . $kelas . '"'
        . ' role="' . ($f['tipe'] === 'error' ? 'alert' : 'status') . '" data-tipe="' . e($f['tipe']) . '">'
        . '<span class="flex-1">' . e($f['pesan']) . '</span></div>';
}

function label_peran($role)
{
    $label = ['user' => 'Pasien', 'admin' => 'Admin', 'dokter' => 'Dokter', 'super_admin' => 'Super Admin'];
    return isset($label[$role]) ? $label[$role] : $role;
}

// usia dalam tahun penuh pada $padaTanggal (Y-m-d)
function usia_tahun($tanggalLahir, $padaTanggal)
{
    return (int) date_diff(date_create($tanggalLahir), date_create($padaTanggal))->y;
}

// Pesan galat untuk tanggal lahir (Y-m-d), atau null bila sah.
function validasi_tanggal_lahir($tgl, $hariIni)
{
    $d = DateTime::createFromFormat('!Y-m-d', (string) $tgl);
    if (!$d || $d->format('Y-m-d') !== $tgl) {
        return 'Isi tanggal lahir yang benar.';
    }
    if ($tgl > $hariIni) {
        return 'Tanggal lahir tidak boleh di masa depan.';
    }
    if (usia_tahun($tgl, $hariIni) > 120) {
        return 'Periksa lagi tahun lahirnya.';
    }
    return null;
}

// Cek data diri pasien (dipakai form daftar dan form ubah data).
// Mengembalikan galat per kolom; kosong bila semua sah. No. HP boleh kosong.
function validasi_data_pasien($noHp, $jenisKelamin, $tanggalLahir, $hariIni)
{
    $err = [];
    if ($noHp !== '' && !preg_match('/^[0-9+]{8,15}$/', $noHp)) {
        $err['no_hp'] = 'Nomor HP harus 8 sampai 15 digit.';
    }
    if (!in_array($jenisKelamin, ['L', 'P'], true)) {
        $err['jenis_kelamin'] = 'Pilih jenis kelamin.';
    }
    $errLahir = validasi_tanggal_lahir($tanggalLahir, $hariIni);
    if ($errLahir) {
        $err['tanggal_lahir'] = $errLahir;
    }
    return $err;
}

function pesan_field($err, $kunci)
{
    return isset($err[$kunci])
        ? '<p class="mt-1 text-xs text-bata">' . e($err[$kunci]) . '</p>'
        : '';
}

function validasi_password($pw)
{
    if (strlen($pw) < 8) {
        return 'Password minimal 8 karakter.';
    }
    if (strlen($pw) > 72) {
        return 'Password maksimal 72 karakter.';
    }
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) {
        return 'Password harus mengandung huruf dan angka.';
    }
    return null;
}

function buat_password_sementara()
{
    $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz';
    $angka = '23456789';
    $hasil = '';
    for ($i = 0; $i < 8; $i++) {
        $hasil .= $huruf[random_int(0, strlen($huruf) - 1)];
    }
    for ($i = 0; $i < 2; $i++) {
        $hasil .= $angka[random_int(0, strlen($angka) - 1)];
    }
    return str_shuffle($hasil);
}

function badge_status($status)
{
    if ($status === 'aktif') {
        $kelas = 'status-badge--success';
    } elseif ($status === 'pending') {
        $kelas = 'status-badge--warning';
    } elseif ($status === 'nonaktif') {
        $kelas = 'status-badge--danger';
    } else {
        $kelas = 'status-badge--neutral';
    }
    return '<span class="status-badge ' . $kelas . '">' . e($status) . '</span>';
}
// Sidik hash password disimpan di sesi. Bila password diganti (sendiri,
// lupa password, atau direset admin), sesi di perangkat lain jadi tidak sah.
function sidik_password($hash)
{
    return hash('sha256', $hash);
}

function sesi_masih_sah(array $sesi, $hashDb)
{
    return isset($sesi['sidik']) && hash_equals($sesi['sidik'], sidik_password($hashDb));
}

// Memecah file SQL menjadi pernyataan tunggal (baris komentar "--" dibuang).
function jalankan_file_sql(PDO $pdo, $path)
{
    $baris = [];
    foreach (preg_split('/\R/', file_get_contents($path)) as $b) {
        if (!preg_match('/^\s*--/', $b)) {
            $baris[] = $b;
        }
    }
    foreach (explode(';', implode("\n", $baris)) as $sql) {
        if (trim($sql) !== '') {
            $pdo->exec($sql);
        }
    }
}
