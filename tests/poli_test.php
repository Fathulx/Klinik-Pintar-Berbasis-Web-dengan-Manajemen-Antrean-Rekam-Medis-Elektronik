<?php
require_once __DIR__ . '/../includes/antrean.php';

// Kode antrean memakai huruf awal nama poli, jadi dua poli tidak boleh
// berhuruf awal sama (misalnya "Paru" dan "Penyakit Dalam" sama-sama P-03).
function test_poli_huruf_awal_tidak_boleh_kembar()
{
    $pdo = test_pdo();
    $pdo->exec("INSERT INTO poli (nama_poli) VALUES ('Penyakit Dalam'), ('Gigi')");
    $idGigi = (int) $pdo->lastInsertId() + 1;

    sama('Penyakit Dalam', poli_huruf_sama($pdo, 'Paru'), 'poli baru P bentrok');
    sama('Penyakit Dalam', poli_huruf_sama($pdo, 'paru'), 'huruf kecil juga bentrok');
    sama(null, poli_huruf_sama($pdo, 'Mata'), 'huruf M bebas');
    sama(null, poli_huruf_sama($pdo, 'Gigi dan Mulut', $idGigi), 'ganti nama poli sendiri boleh');
}

// Dokter tidak boleh pindah poli selama masih punya reservasi aktif hari ini
// atau nanti: huruf nomor antreannya akan ikut berubah dan bisa kembar.
function test_dokter_dengan_reservasi_mendatang_tidak_boleh_pindah_poli()
{
    $pdo = test_pdo();
    $d = buat_reservasi_uji($pdo, '2026-11-20', '08:00', ['menunggu']);
    $dokter = (int) $pdo->query('SELECT dokter_id FROM jadwal_dokter WHERE id = ' . $d['jadwal_id'])->fetchColumn();

    sama(true, dokter_punya_reservasi_aktif($pdo, $dokter, '2026-11-20'), 'menunggu hari ini');
    sama(true, dokter_punya_reservasi_aktif($pdo, $dokter, '2026-11-15'), 'menunggu nanti');
    sama(false, dokter_punya_reservasi_aktif($pdo, $dokter, '2026-11-21'), 'sudah lewat');

    $pdo->prepare("UPDATE reservasi SET status = 'batal' WHERE jadwal_id = ?")->execute([$d['jadwal_id']]);
    sama(false, dokter_punya_reservasi_aktif($pdo, $dokter, '2026-11-15'), 'yang batal tidak dihitung');
}
