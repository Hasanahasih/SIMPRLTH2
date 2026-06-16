<?php
$pageTitle='Dashboard Pemohon'; $activeMenu='dashboard';
require_once 'layout-head.php';

$myPerm   = DB::all("SELECT * FROM permohonan WHERE user_id=? ORDER BY created_at DESC LIMIT 5",[$me['id']]);
$totalPerm= (int)DB::val("SELECT COUNT(*) FROM permohonan WHERE user_id=?",[$me['id']]);
$disetujui= (int)DB::val("SELECT COUNT(*) FROM permohonan WHERE user_id=? AND status='disetujui'",[$me['id']]);
$pending  = (int)DB::val("SELECT COUNT(*) FROM permohonan WHERE user_id=? AND status IN ('diajukan','verifikasi','survei','penilaian')",[$me['id']]);
$periodeAktif = DB::row("SELECT * FROM periode WHERE status='aktif' LIMIT 1");

$statusColor=['draft'=>'secondary','diajukan'=>'primary','verifikasi'=>'info','survei'=>'warning','penilaian'=>'warning','disetujui'=>'success','ditolak'=>'danger','selesai'=>'dark'];
?>

<!-- Hero -->
<div style="background:linear-gradient(135deg,var(--navy),var(--blue));border-radius:var(--r-xl);padding:28px 30px;color:#fff;margin-bottom:22px;position:relative;overflow:hidden">
  <div style="position:absolute;right:-30px;top:-30px;width:160px;height:160px;border-radius:50%;background:rgba(255,255,255,.05)"></div>
  <div style="position:absolute;right:60px;bottom:-40px;width:100px;height:100px;border-radius:50%;background:rgba(255,255,255,.05)"></div>
  <div style="position:relative;z-index:1">
    <p style="font-size:13px;opacity:.7;margin-bottom:4px">Selamat datang,</p>
    <h2 style="font-size:22px;font-weight:800;margin-bottom:6px"><?= h($me['nama']) ?> 👋</h2>
    <p style="font-size:13px;opacity:.75">NIK: <?= h($me['nik']) ?> · Portal Pemohon Bantuan RTLH</p>
    <a href="<?= BASE_URL ?>/user/ajukan.php" class="btn" style="margin-top:16px;background:rgba(255,255,255,.15);color:#fff;border-color:rgba(255,255,255,.25);backdrop-filter:blur(8px)">➕ Ajukan Permohonan Baru</a>
  </div>
</div>

<!-- Stats -->
<div class="g g-3 mb-3">
  <div class="stat-card sc-blue"><div class="stat-icon">📋</div><div><div class="stat-val"><?= $totalPerm ?></div><div class="stat-lbl">Total Permohonan</div></div></div>
  <div class="stat-card sc-amber"><div class="stat-icon">⏳</div><div><div class="stat-val"><?= $pending ?></div><div class="stat-lbl">Sedang Diproses</div></div></div>
  <div class="stat-card sc-green"><div class="stat-icon">✅</div><div><div class="stat-val"><?= $disetujui ?></div><div class="stat-lbl">Disetujui</div></div></div>
</div>

<div class="g g-2">
  <!-- Permohonan Terbaru -->
  <div class="card">
    <div class="card-header"><div class="card-title">📋 Permohonan Terbaru</div><a href="<?= BASE_URL ?>/user/permohonan.php" class="btn btn-ghost btn-sm">Lihat Semua →</a></div>
    <?php if(empty($myPerm)): ?>
    <div class="empty-state"><div class="es-icon">📭</div><h3>Belum ada permohonan</h3><p>Ajukan permohonan bantuan RTLH pertama Anda sekarang.</p><a href="<?= BASE_URL ?>/user/ajukan.php" class="btn btn-primary mt-3" style="display:inline-flex">➕ Ajukan Sekarang</a></div>
    <?php else: ?>
    <div class="tbl-wrap">
      <table class="tbl">
        <thead><tr><th>No. Permohonan</th><th>Tgl. Ajuan</th><th>Skor</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach($myPerm as $p): ?>
        <tr>
          <td class="fw-7" style="font-size:12.5px;color:var(--blue)"><?= h($p['nomor']) ?></td>
          <td class="fs-xs c-muted"><?= tgl($p['created_at'],'d/m/Y') ?></td>
          <td><?= $p['total_skor']>0?"<span class='fw-8' style='color:var(--blue)'>".number_format($p['total_skor'],1)."</span>":'<span class="c-muted">—</span>' ?></td>
          <td><?= statusBadge($p['status']) ?></td>
          <td><a href="<?= BASE_URL ?>/user/permohonan-detail.php?id=<?= $p['id'] ?>" class="btn btn-ghost btn-sm">👁️</a></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- Right Column -->
  <div style="display:flex;flex-direction:column;gap:18px">
    <!-- Periode Aktif -->
    <?php if($periodeAktif): ?>
    <div class="card" style="border-left:4px solid var(--green)">
      <div class="card-header"><div class="card-title">📅 Periode Penerimaan Aktif</div><span class="badge badge-success">Buka</span></div>
      <div class="card-body">
        <div class="fw-8" style="font-size:15px;color:var(--navy);margin-bottom:8px"><?= h($periodeAktif['nama']) ?></div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:13px">
          <div><div class="fs-xs c-muted fw-6">Dibuka</div><div class="fw-6"><?= tgl($periodeAktif['tgl_buka']) ?></div></div>
          <div><div class="fs-xs c-muted fw-6">Ditutup</div><div class="fw-6"><?= tgl($periodeAktif['tgl_tutup']) ?></div></div>
          <div><div class="fs-xs c-muted fw-6">Kuota</div><div class="fw-6"><?= number_format($periodeAktif['kuota']) ?> unit</div></div>
          <div><div class="fs-xs c-muted fw-6">Total Anggaran</div><div class="fw-6" style="font-size:12px"><?= rp($periodeAktif['anggaran']) ?></div></div>
        </div>
        <a href="<?= BASE_URL ?>/user/ajukan.php" class="btn btn-primary w-full mt-3">📝 Daftar Sekarang</a>
      </div>
    </div>
    <?php else: ?>
    <div class="card" style="border-left:4px solid var(--amber)">
      <div class="card-body tc"><div style="font-size:32px;margin-bottom:8px">📅</div><div class="fw-7 c-muted">Belum ada periode aktif saat ini</div><div class="fs-sm c-muted mt-1">Pantau terus informasi pembukaan periode berikutnya</div></div>
    </div>
    <?php endif; ?>

    <!-- Panduan -->
    <div class="card">
      <div class="card-header"><div class="card-title">📖 Panduan Pengajuan</div></div>
      <div class="card-body">
        <?php $steps=[['1','Lengkapi Data Diri','Isi formulir dengan data KTP dan KK yang valid'],['2','Unggah Dokumen','Upload foto KTP, KK, foto rumah, dan dokumen pendukung'],['3','Tunggu Verifikasi','Tim petugas akan memverifikasi dan melakukan survei lapangan'],['4','Proses Penilaian','Sistem menghitung skor menggunakan metode SAW'],['5','Keputusan','Notifikasi hasil keputusan dikirim via email']]; ?>
        <?php foreach($steps as [$no,$judul,$ket]): ?>
        <div class="fla gap-3 mb-3">
          <div style="width:28px;height:28px;border-radius:50%;background:var(--blue);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:12px;flex-shrink:0"><?= $no ?></div>
          <div><div class="fw-7 fs-sm"><?= $judul ?></div><div class="fs-xs c-muted"><?= $ket ?></div></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php require_once 'layout-foot.php'; ?>
