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
