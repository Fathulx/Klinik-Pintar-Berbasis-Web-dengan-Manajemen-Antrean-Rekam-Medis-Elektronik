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

// Dua dokter di poli yang sama pada hari yang sama tidak boleh memberi
// nomor kembar (sama-sama U-01): nomor dihitung per poli per tanggal.
function test_buat_reservasi_nomor_unik_per_poli()
{
    $pdo = test_pdo();
    $a = buat_reservasi_uji($pdo, _besok(), '08:00', []);
    $poli = $pdo->query('SELECT d.poli_id FROM jadwal_dokter j JOIN dokter d ON d.id = j.dokter_id WHERE j.id = ' . $a['jadwal_id'])->fetchColumn();
    $pdo->prepare('INSERT INTO dokter (user_id, poli_id, no_str) VALUES (?, ?, ?)')
        ->execute([buat_user_uji($pdo, 'dokter'), $poli, 'STR-UJI-KEDUA']);
    $pdo->prepare("INSERT INTO jadwal_dokter (dokter_id, hari, jam_mulai, jam_selesai, kuota) VALUES (?, ?, '13:00', '17:00', 20)")
        ->execute([$pdo->lastInsertId(), hari_dari_tanggal(_besok())]);
    $jadwalB = (int) $pdo->lastInsertId();

    $pasien = function () use ($pdo) { return pasien_id_dari_user($pdo, buat_user_uji($pdo, 'user')); };
    $k1 = buat_reservasi($pdo, $pasien(), $a['jadwal_id'], _besok());
    $k2 = buat_reservasi($pdo, $pasien(), $jadwalB, _besok());
    $k3 = buat_reservasi($pdo, $pasien(), $a['jadwal_id'], _besok());
    sama(['U-01', 'U-02', 'U-03'], [$k1['kode'], $k2['kode'], $k3['kode']], 'nomor lanjut lintas dokter satu poli');

    $st = $pdo->prepare('SELECT di_depan FROM (SELECT r.id, (SELECT COUNT(*) FROM reservasi r2 WHERE r2.jadwal_id = r.jadwal_id AND r2.tanggal = r.tanggal AND r2.no_antrean < r.no_antrean) AS di_depan FROM reservasi r) x WHERE id = ?');
    $st->execute([$k3['id']]);
    sama('1', (string) $st->fetchColumn(), 'antrean di depan tetap per dokter');
}
