<?php
require_once __DIR__ . '/../includes/antrean.php';

// Memakai tanggal besok agar tidak bergantung pada jam saat tes dijalankan.
function _besok()
{
    return date('Y-m-d', strtotime('+1 day'));
}

// Nomor baru = nomor terakhir + 1 (yang batal tidak dipakai ulang),
// sedangkan kuota hanya menghitung reservasi yang tidak batal.
function test_buat_reservasi_nomor_lanjut_dan_kuota_penuh()
{
    $pdo = test_pdo();
    $d = buat_reservasi_uji($pdo, _besok(), '08:00', ['menunggu', 'batal']);
    $pdo->prepare('UPDATE jadwal_dokter SET kuota = 2 WHERE id = ?')->execute([$d['jadwal_id']]);

    $pasienBaru = pasien_id_dari_user($pdo, buat_user_uji($pdo, 'user'));
    $hasil = buat_reservasi($pdo, $pasienBaru, $d['jadwal_id'], _besok());
    sama(true, $hasil['ok'], 'reservasi berhasil');
    $st = $pdo->prepare('SELECT no_antrean FROM reservasi WHERE id = ?');
    $st->execute([$hasil['id']]);
    sama('3', (string) $st->fetchColumn(), 'nomor lanjut setelah yang batal');
    cek((bool) preg_match('/^U-03$/', $hasil['kode']), 'kode antrean U-03, dapat ' . $hasil['kode']);

    $pasienLain = pasien_id_dari_user($pdo, buat_user_uji($pdo, 'user'));
    $penuh = buat_reservasi($pdo, $pasienLain, $d['jadwal_id'], _besok());
    sama(['ok' => false, 'pesan' => 'Kuota pada jadwal ini sudah penuh.'], $penuh, 'kuota penuh');
}

function test_buat_reservasi_menolak_input_salah()
{
    $pdo = test_pdo();
    $d = buat_reservasi_uji($pdo, _besok(), '08:00', ['menunggu']);
    $pasien = $d['reservasi'][1]['pasien_id'];
    $jadwal = $d['jadwal_id'];
    $pesan = function ($tanggal, $jadwalId = null) use ($pdo, $pasien, $jadwal) {
        $h = buat_reservasi($pdo, $pasien, $jadwalId === null ? $jadwal : $jadwalId, $tanggal);
        return $h['ok'] ? 'berhasil' : $h['pesan'];
    };

    sama('Anda sudah punya reservasi aktif dengan dokter ini pada tanggal tersebut.', $pesan(_besok()), 'dobel');
    sama('Tanggal tidak sesuai dengan hari praktik dokter.', $pesan(date('Y-m-d', strtotime('+2 days'))), 'hari salah');
    sama('Tanggal harus dalam 14 hari ke depan.', $pesan(date('Y-m-d', strtotime('+15 days'))), 'terlalu jauh');
    sama('Tanggal harus dalam 14 hari ke depan.', $pesan(date('Y-m-d', strtotime('-1 day'))), 'sudah lewat');
    sama('Tanggal tidak valid.', $pesan('2026-02-30'), 'tanggal tidak ada');
    sama('Jadwal tidak ditemukan.', $pesan(_besok(), 999999), 'jadwal tidak ada');

    $pdo->prepare('UPDATE jadwal_dokter SET aktif = 0 WHERE id = ?')->execute([$jadwal]);
    $lain = pasien_id_dari_user($pdo, buat_user_uji($pdo, 'user'));
    $h = buat_reservasi($pdo, $lain, $jadwal, _besok());
    sama('Jadwal ini sedang tidak tersedia.', $h['pesan'], 'jadwal nonaktif');
}
