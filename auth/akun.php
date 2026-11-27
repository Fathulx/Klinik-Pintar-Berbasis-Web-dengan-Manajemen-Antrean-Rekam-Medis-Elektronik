<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/akun_saya.php';

$user  = require_login();
$pdo   = db();
$err   = [];

// pasien bisa melengkapi/mengubah data dirinya sendiri
$diri = null;
if ($user['role'] === 'user') {
    $st = $pdo->prepare('SELECT no_hp, jenis_kelamin, tanggal_lahir FROM pasien WHERE user_id = ?');
    $st->execute([$user['id']]);
    $diri = $st->fetch() ?: ['no_hp' => null, 'jenis_kelamin' => null, 'tanggal_lahir' => null];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_verify();
        $diri = ['no_hp' => post('no_hp'), 'jenis_kelamin' => post('jenis_kelamin'), 'tanggal_lahir' => post('tanggal_lahir')];
        $err = perbarui_data_pasien($pdo, $user['id'], $diri['no_hp'], $diri['jenis_kelamin'], $diri['tanggal_lahir'], date('Y-m-d'));
        if (!$err) {
            catat_log('ubah_data_diri');
            set_flash('Data diri tersimpan.');
            redirect('auth/akun.php');
        }
    }
}

$akun  = detail_akun($pdo, $user['id']);
$judul = 'Akun Saya';
$aktif = 'auth/akun.php';
require __DIR__ . '/../includes/panel_start.php';
?>
<h1 class="font-serif text-4xl font-bold">Akun saya</h1>

<section class="akun-profil mt-6" aria-label="Profil">
  <span class="akun-avatar akun-avatar--besar" aria-hidden="true"><?= e($akun['inisial']) ?></span>
  <div class="min-w-0">
    <p class="text-2xl font-bold"><?= e($akun['nama']) ?></p>
    <p class="mt-0.5 text-ink/70"><?= e($akun['peran']) ?></p>
  </div>
</section>

<div class="mt-6 grid gap-6 lg:grid-cols-2">
  <section class="akun-panel" aria-labelledby="judul-data">
    <h2 id="judul-data" class="font-serif text-xl font-bold">Data akun</h2>
    <dl class="akun-rincian mt-3">
      <div><dt>Nama</dt><dd><?= e($akun['nama']) ?></dd></div>
      <div><dt>Email</dt><dd><?= e($akun['email']) ?></dd></div>
      <div><dt>Peran</dt><dd><?= e($akun['peran']) ?></dd></div>
      <?php foreach ($akun['rincian'] as $label => $nilai): ?>
        <div><dt><?= e($label) ?></dt><dd><?= e($nilai) ?></dd></div>
      <?php endforeach; ?>
    </dl>
    <p class="mt-3 text-sm text-ink/65">
      <?= $user['role'] === 'user'
        ? 'Untuk mengubah nama atau email, hubungi petugas klinik.'
        : 'Data akun dikelola oleh ' . ($user['role'] === 'admin' ? 'Super Admin.' : ($user['role'] === 'dokter' ? 'Admin klinik.' : 'Super Admin lain.')) ?>
    </p>
  </section>

  <section class="akun-panel" aria-labelledby="judul-keamanan">
    <h2 id="judul-keamanan" class="font-serif text-xl font-bold">Keamanan</h2>
    <p class="mt-2 text-ink/75">
      Gunakan password minimal 8 karakter berisi huruf dan angka, dan jangan
      memberikannya kepada siapa pun, termasuk petugas klinik.
    </p>
    <div class="mt-4 flex flex-wrap gap-3">
      <a class="bg-klinik px-4 py-2.5 font-semibold text-white" href="<?= e(url('auth/ganti_password.php')) ?>">Ganti password</a>
      <form method="post" action="<?= e(url('auth/logout.php')) ?>">
        <?= csrf_field() ?>
        <button class="action-button">Keluar</button>
      </form>
    </div>
  </section>

  <?php if ($diri !== null): ?>
    <?php $kelasInput = 'mt-1 w-full border border-garis bg-white px-3 py-2.5 text-base focus:border-klinik focus:outline-none focus:ring-1 focus:ring-klinik'; ?>
    <section id="data-diri" class="akun-panel lg:col-span-2" aria-labelledby="judul-diri">
      <h2 id="judul-diri" class="font-serif text-xl font-bold">Ubah data diri</h2>
      <p class="mt-1 text-sm text-ink/70">Dokter memakai data ini saat memeriksa. Umur dihitung dari tanggal lahir.</p>
      <form method="post" class="mt-4 grid gap-4 md:grid-cols-3" novalidate>
        <?= csrf_field() ?>
        <fieldset>
          <legend class="block text-sm font-medium">Jenis kelamin</legend>
          <div class="mt-2 flex gap-6">
            <?php foreach (['L' => 'Laki-laki', 'P' => 'Perempuan'] as $k => $label): ?>
              <label class="flex items-center gap-2">
                <input type="radio" name="jenis_kelamin" value="<?= $k ?>" <?= $diri['jenis_kelamin'] === $k ? 'checked' : '' ?>>
                <?= $label ?>
              </label>
            <?php endforeach; ?>
          </div>
          <?= pesan_field($err, 'jenis_kelamin') ?>
        </fieldset>
        <div>
          <label class="block text-sm font-medium" for="tanggal_lahir">Tanggal lahir</label>
          <input id="tanggal_lahir" name="tanggal_lahir" type="date" max="<?= date('Y-m-d') ?>" value="<?= e($diri['tanggal_lahir']) ?>" class="<?= $kelasInput ?>">
          <?= pesan_field($err, 'tanggal_lahir') ?>
        </div>
        <div>
          <label class="block text-sm font-medium" for="no_hp">Nomor HP <span class="text-ink/50">(opsional)</span></label>
          <input id="no_hp" name="no_hp" value="<?= e($diri['no_hp']) ?>" class="<?= $kelasInput ?>">
          <?= pesan_field($err, 'no_hp') ?>
        </div>
        <div class="md:col-span-3">
          <button class="bg-klinik px-4 py-2.5 font-semibold text-white">Simpan data diri</button>
        </div>
      </form>
    </section>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/panel_end.php'; ?>
