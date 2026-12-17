<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$actor = require_roles(['admin']);
$pdo = db();

$stmt = $pdo->prepare(
    'SELECT p.nomor_pendaftaran, p.status, p.tahun_ajaran,
            s.nama_lengkap, s.nisn, s.no_hp,
            j.kode_jurusan, j.nama_jurusan
     FROM pendaftaran p
     INNER JOIN siswa s ON s.user_id = p.user_id
     INNER JOIN jurusan j ON j.id = p.jurusan_id
     WHERE p.tahun_ajaran = :tahun
     ORDER BY p.created_at DESC'
);
$stmt->execute(['tahun' => PPDB_TAHUN]);
$registrations = $stmt->fetchAll();
$statusLabels = [
    'draft' => 'Draft',
    'submitted' => 'Dikirim',
    'verified' => 'Terverifikasi',
    'accepted' => 'Diterima',
    'rejected' => 'Ditolak',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Laporan PPDB | SMK Nusantara</title>
  <link rel="stylesheet" href="auth.css">
</head>
<body>
<header class="auth-header">
  <a class="brand" href="laporan.php"><span class="brand-logo">SN</span><span>SMK<br><b>Nusantara</b></span></a>
  <a class="back-link" href="logout.php">Logout</a>
</header>
<main class="student-shell">
  <div class="student-top">
    <div><h1>Laporan Rekapitulasi PPDB</h1><p>SMK Nusantara · Tahun Ajaran <?= e(PPDB_TAHUN) ?></p></div>
    <p>Halo, <b><?= e((string)$actor['nama_lengkap']) ?></b></p>
  </div>
  <section class="student-main-card" style="width:100%">
    <div class="panel">
      <div class="panel-head"><h2>Daftar Pendaftaran</h2></div>
      <p style="font-size:13px;color:var(--muted)">Total pendaftar: <b><?= count($registrations) ?></b></p>
      <div style="display:flex;gap:10px;flex-wrap:wrap;margin:14px 0">
        <a class="btn-primary" href="cetak-laporan.php" target="_blank">Cetak PDF</a>
      </div>
      <?php if (!$registrations): ?>
        <div class="empty-state">Belum ada data pendaftaran.</div>
      <?php else: ?>
        <div style="overflow-x:auto">
          <table style="width:100%;border-collapse:collapse;font-size:13px">
            <thead><tr>
              <th style="text-align:left;padding:10px;border-bottom:1px solid #dbe7f4">No. Pendaftaran</th>
              <th style="text-align:left;padding:10px;border-bottom:1px solid #dbe7f4">Nama</th>
              <th style="text-align:left;padding:10px;border-bottom:1px solid #dbe7f4">NISN</th>
              <th style="text-align:left;padding:10px;border-bottom:1px solid #dbe7f4">Jurusan</th>
              <th style="text-align:left;padding:10px;border-bottom:1px solid #dbe7f4">Status</th>
            </tr></thead>
            <tbody>
              <?php foreach ($registrations as $row): ?>
                <tr>
                  <td style="padding:9px;border-bottom:1px solid #edf2f7"><?= e((string)$row['nomor_pendaftaran']) ?></td>
                  <td style="padding:9px;border-bottom:1px solid #edf2f7"><?= e((string)$row['nama_lengkap']) ?></td>
                  <td style="padding:9px;border-bottom:1px solid #edf2f7"><?= e((string)$row['nisn']) ?></td>
                  <td style="padding:9px;border-bottom:1px solid #edf2f7"><?= e((string)$row['nama_jurusan']) ?></td>
                  <td style="padding:9px;border-bottom:1px solid #edf2f7"><?= e($statusLabels[$row['status']] ?? ucfirst((string)$row['status'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </section>
</main>
</body>
</html>
