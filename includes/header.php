<?php require_once __DIR__ . '/../config/config.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul ?? 'Klinik Pintar') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Barlow+Semi+Condensed:wght@500;600;700&display=swap" rel="stylesheet">
  <meta name="description" content="Sistem informasi klinik: reservasi, antrean, dan rekam medis elektronik (demo tugas kuliah).">
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%231B4F82'/%3E%3Cpath d='M13 7h6v6h6v6h-6v6h-6v-6H7v-6h6z' fill='%23FFFFFF'/%3E%3C/svg%3E">
  <link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
  <link rel="apple-touch-icon" href="<?= e(url('assets/ikon-192.png')) ?>">
  <meta name="theme-color" content="#1B4F82">
  <?php /* web punya tema gelap sendiri; Dark Reader jangan ikut mewarnai */ ?>
  <meta name="darkreader-lock">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-title" content="Klinik Pintar">
  <script>
    // tema dipasang sebelum halaman digambar agar tidak berkedip terang
    (function () {
      var t = null;
      try { t = localStorage.getItem('tema'); } catch (e) {}
      if (t !== 'terang' && t !== 'gelap') {
        t = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'gelap' : 'terang';
      }
      document.documentElement.setAttribute('data-tema', t);
    })();
  </script>
  <link rel="stylesheet" href="<?= e(url('assets/app.css?v=' . filemtime(__DIR__ . '/../assets/app.css'))) ?>">
  <?php /* Tailwind hasil build (lihat tailwind.config.js); sesudah app.css, sama seperti urutan Play CDN dulu */ ?>
  <link rel="stylesheet" href="<?= e(url('assets/tailwind.css?v=' . filemtime(__DIR__ . '/../assets/tailwind.css'))) ?>">
  <script src="<?= e(url('assets/tema.js?v=' . filemtime(__DIR__ . '/../assets/tema.js'))) ?>" defer></script>
</head>
<body class="bg-paper text-ink font-sans antialiased min-h-screen flex flex-col">