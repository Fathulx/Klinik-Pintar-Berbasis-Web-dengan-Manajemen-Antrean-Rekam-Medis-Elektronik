<?php
require_once __DIR__ . '/../includes/antrean.php';

// Reservasi yang tanggalnya sudah lewat tidak boleh muncul sebagai
// "kunjungan berikutnya", walau statusnya masih hadir/diperiksa.
function test_reservasi_lewat_tanggal_tidak_dianggap_aktif()
{
    $pdo = test_pdo();
    $d = buat_reservasi_uji($pdo, '2026-11-03', '06:00', ['hadir']);
    $pasien = $d['reservasi'][1]['pasien_id'];

    sama([], reservasi_pasien($pdo, $pasien, true, '2026-11-14'), 'aktif');
    $riwayat = reservasi_pasien($pdo, $pasien, false, '2026-11-14');
    sama(1, count($riwayat), 'masuk riwayat');
    sama('hadir', $riwayat[0]['status'], 'status apa adanya');
}

// Data untuk pembaruan langsung karcis: status terkini reservasi hari ini dan
// mendatang, termasuk yang baru saja selesai atau ditandai tidak hadir.
function test_antrean_terkini_memuat_perubahan_status()
{
    $pdo = test_pdo();
    $d = buat_reservasi_uji($pdo, '2026-11-14', '08:00', ['menunggu', 'tidak_hadir']);
    $lama = buat_reservasi_uji($pdo, '2026-11-01', '08:00', ['selesai']);

    $pasienA = $d['reservasi'][1]['pasien_id'];
    $pasienB = $d['reservasi'][2]['pasien_id'];
    $a = antrean_pasien_terkini($pdo, $pasienA, '2026-11-14');
    sama([['id' => $d['reservasi'][1]['id'], 'status' => 'menunggu', 'di_depan' => 0]], $a, 'pasien A');
    $b = antrean_pasien_terkini($pdo, $pasienB, '2026-11-14');
    sama('tidak_hadir', $b[0]['status'], 'perubahan status ikut terkirim');
    sama([], antrean_pasien_terkini($pdo, $lama['reservasi'][1]['pasien_id'], '2026-11-14'), 'riwayat lama tidak ikut');
}

function test_reservasi_hari_ini_dan_mendatang_tetap_aktif()
{
    $pdo = test_pdo();
    $a = buat_reservasi_uji($pdo, '2026-11-14', '08:00', ['diperiksa']);
    $b = buat_reservasi_uji($pdo, '2026-11-20', '08:00', ['menunggu']);

    sama(1, count(reservasi_pasien($pdo, $a['reservasi'][1]['pasien_id'], true, '2026-11-14')), 'hari ini');
    sama(1, count(reservasi_pasien($pdo, $b['reservasi'][1]['pasien_id'], true, '2026-11-14')), 'mendatang');
    sama([], reservasi_pasien($pdo, $b['reservasi'][1]['pasien_id'], false, '2026-11-14'), 'belum riwayat');
}

// Pasien yang hadir tetapi tidak sempat dipanggil sampai hari berganti tidak
// boleh terus berstatus "hadir" (laporan menghitungnya masih diproses).
function test_hadir_dan_menunggu_hari_lalu_ditutup_otomatis()
{
    $pdo = test_pdo();
    $kemarin = date('Y-m-d', strtotime('-1 day'));
    $lama = buat_reservasi_uji($pdo, $kemarin, '08:00', ['hadir', 'menunggu', 'diperiksa']);
    $kini = buat_reservasi_uji($pdo, date('Y-m-d'), '08:00', ['hadir']);

    tandai_tidak_hadir_otomatis($pdo);
    $status = function ($id) use ($pdo) {
        return $pdo->query('SELECT status FROM reservasi WHERE id = ' . (int) $id)->fetchColumn();
    };
    sama('tidak_hadir', $status($lama['reservasi'][1]['id']), 'hadir kemarin ditutup');
    sama('tidak_hadir', $status($lama['reservasi'][2]['id']), 'menunggu kemarin ditutup');
    sama('diperiksa', $status($lama['reservasi'][3]['id']), 'yang sedang diperiksa diselesaikan dokter');
    sama('hadir', $status($kini['reservasi'][1]['id']), 'hadir hari ini tetap');
}
