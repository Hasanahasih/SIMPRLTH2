<?php
$pageTitle='Dashboard'; $pageDesc='Ringkasan data dan statistik sistem SIPRTLH'; $activeMenu='dashboard';
require_once 'layout-head.php';

$totalPerm   = (int)DB::val("SELECT COUNT(*) FROM permohonan");
$pending     = (int)DB::val("SELECT COUNT(*) FROM permohonan WHERE status IN ('diajukan','verifikasi')");
$survei      = (int)DB::val("SELECT COUNT(*) FROM permohonan WHERE status IN ('survei','penilaian')");
$disetujui   = (int)DB::val("SELECT COUNT(*) FROM permohonan WHERE status='disetujui'");
$ditolak     = (int)DB::val("SELECT COUNT(*) FROM permohonan WHERE status='ditolak'");
$totalUser   = (int)DB::val("SELECT COUNT(*) FROM users WHERE role='pemohon'");
$totalBantuan= (float)DB::val("SELECT COALESCE(SUM(nilai),0) FROM bantuan");
$periodeAktif= DB::row("SELECT * FROM periode WHERE status='aktif' LIMIT 1");

// Chart data
$statusRows = DB::all("SELECT status, COUNT(*) c FROM permohonan GROUP BY status");
$cLabels=json_encode(array_map(fn($r)=>ucfirst(str_replace('_',' ',$r['status'])),$statusRows));
$cData  =json_encode(array_map(fn($r)=>$r['c'],$statusRows));

$trendRows=DB::all("SELECT DATE_FORMAT(created_at,'%Y-%m') m,COUNT(*) c FROM permohonan WHERE created_at>=DATE_SUB(NOW(),INTERVAL 6 MONTH) GROUP BY m ORDER BY m");
$tLabels=json_encode(array_map(fn($r)=>$r['m'],$trendRows));
$tData  =json_encode(array_map(fn($r)=>$r['c'],$trendRows));

$recent=DB::all("SELECT p.*,u.nama un FROM permohonan p JOIN users u ON p.user_id=u.id ORDER BY p.created_at DESC LIMIT 8");
$katRows=DB::all("SELECT kategori,COUNT(*) c FROM permohonan WHERE kategori IS NOT NULL GROUP BY kategori");
$katMap=array_column($katRows,'c','kategori');
?>

<!-- Stats 5-col -->
<div class="stat-grid g g-5 mb-3">
  <div class="stat-card sc-blue">
    <div class="stat-icon">📋</div>
    <div><div class="stat-val"><?= number_format($totalPerm) ?></div><div class="stat-lbl">Total Permohonan</div></div>
  </div>
  <div class="stat-card sc-amber">
    <div class="stat-icon">⏳</div>
    <div><div class="stat-val"><?= number_format($pending) ?></div><div class="stat-lbl">Menunggu Proses</div></div>
  </div>
  <div class="stat-card sc-purple">
    <div class="stat-icon">🔍</div>
    <div><div class="stat-val"><?= number_format($survei) ?></div><div class="stat-lbl">Survei & Penilaian</div></div>
  </div>
  <div class="stat-card sc-green">
    <div class="stat-icon">✅</div>
    <div><div class="stat-val"><?= number_format($disetujui) ?></div><div class="stat-lbl">Disetujui</div></div>
  </div>
  <div class="stat-card sc-red">
    <div class="stat-icon">❌</div>
    <div><div class="stat-val"><?= number_format($ditolak) ?></div><div class="stat-lbl">Ditolak</div></div>
  </div>
</div>

<!-- Row 2 -->
<div class="g g-3 mb-3">
  <div class="stat-card sc-slate">
    <div class="stat-icon">👥</div>
    <div><div class="stat-val"><?= number_format($totalUser) ?></div><div class="stat-lbl">Total Pemohon Terdaftar</div></div>
  </div>
  <div class="stat-card sc-teal">
    <div class="stat-icon">💰</div>
    <div><div class="stat-val" style="font-size:19px"><?= rp($totalBantuan) ?></div><div class="stat-lbl">Total Bantuan Disalurkan</div></div>
  </div>
  <?php if($periodeAktif):
    $pct=$periodeAktif['kuota']>0?min(100,round($disetujui/$periodeAktif['kuota']*100)):0;
  ?>
  <div class="card" style="padding:18px 20px">
    <div class="fla gap-3 mb-2">
      <span style="font-size:28px">📅</span>
      <div>
        <div style="font-size:11px;color:var(--text-3);font-weight:700;text-transform:uppercase;letter-spacing:.6px">Periode Aktif</div>
        <div style="font-weight:800;font-size:14px;color:var(--text)"><?= h($periodeAktif['nama']) ?></div>
        <div style="font-size:12px;color:var(--text-3)">Tutup: <?= tgl($periodeAktif['tgl_tutup']) ?></div>
      </div>
    </div>
    <div class="progress mb-1"><div class="progress-bar pb-<?= $pct>=80?'amber':'blue' ?>" style="width:<?= $pct ?>%"></div></div>
    <div style="font-size:11.5px;color:var(--text-3)"><?= $disetujui ?>/<?= $periodeAktif['kuota'] ?> kuota (<?= $pct ?>%)</div>
  </div>
  <?php else: ?>
  <div class="card" style="padding:18px 20px;display:flex;align-items:center;gap:14px">
    <span style="font-size:36px">⚠️</span>
    <div><div style="font-weight:700;color:var(--amber)">Tidak Ada Periode Aktif</div>
    <div style="font-size:13px;color:var(--text-3);margin-top:2px">Aktifkan periode penerimaan</div>
    <?php if($isAdmin): ?><a href="<?= BASE_URL ?>/admin/periode.php" class="btn btn-warning btn-sm mt-2">Kelola Periode</a><?php endif; ?></div>
  </div>
  <?php endif; ?>
</div>

<!-- Charts + Kategori -->
<div class="g g-2 mb-3">
  <div class="card">
    <div class="card-header"><div class="card-title">📈 Tren Permohonan (6 Bulan)</div></div>
    <div class="card-body"><canvas id="trendChart" style="max-height:280px"></canvas></div>
  </div>
  <div class="card">
    <div class="card-header"><div class="card-title">🍩 Distribusi Status</div></div>
    <div class="card-body" style="display:flex;align-items:center;justify-content:center">
      <canvas id="statusChart" style="max-height:240px;max-width:240px"></canvas>
    </div>
  </div>
</div>

<!-- Tabel Recent + Kategori -->
<div class="g g-2">
  <div class="card">
    <div class="card-header">
      <div class="card-title">🕐 Permohonan Terbaru</div>
      <a href="<?= BASE_URL ?>/admin/permohonan.php" class="btn btn-ghost btn-sm">Lihat Semua →</a>
    </div>
    <div class="tbl-wrap">
      <table class="tbl">
        <thead><tr><th>No. Permohonan</th><th>Pemohon</th><th>Status</th><th>Tgl</th></tr></thead>
        <tbody>
        <?php foreach($recent as $r): ?>
        <tr>
          <td><a href="<?= BASE_URL ?>/admin/permohonan-detail.php?id=<?= $r['id'] ?>" style="font-weight:700;font-size:12px;color:var(--blue)"><?= h($r['nomor']) ?></a></td>
          <td style="font-size:13px"><?= h($r['nama']) ?></td>
          <td><?= statusBadge($r['status']) ?></td>
          <td style="font-size:12px;color:var(--text-3)"><?= tgl($r['created_at'],'d/m/Y') ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div style="display:flex;flex-direction:column;gap:18px">
    <!-- Kategori -->
    <div class="card">
      <div class="card-header"><div class="card-title">🏆 Distribusi Kategori Penerima</div></div>
      <div class="card-body">
        <?php
        $kats=[
          'sangat_prioritas' =>['Sangat Diprioritaskan','#1a7f4b','🥇'],
          'prioritas'        =>['Diprioritaskan',       '#1a5276','🥈'],
          'dipertimbangkan'  =>['Dipertimbangkan',      '#b45309','🥉'],
          'tidak_layak'      =>['Tidak Layak',          '#b91c1c','❌'],
        ];
        $total=array_sum($katMap)?:1;
        foreach($kats as $k=>[$lbl,$clr,$ico]):
          $jml=$katMap[$k]??0; $pct=round($jml/$total*100);
        ?>
        <div style="margin-bottom:13px">
          <div class="fla" style="justify-content:space-between;margin-bottom:5px;font-size:13px">
            <span><?= $ico ?> <?= $lbl ?></span>
            <span style="font-weight:800"><?= $jml ?> <span style="color:var(--text-3);font-weight:400">(<?= $pct ?>%)</span></span>
          </div>
          <div class="progress"><div class="progress-bar" style="width:<?= $pct ?>%;background:<?= $clr ?>"></div></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <!-- Quick Actions -->
    <div class="card">
      <div class="card-header"><div class="card-title">⚡ Aksi Cepat</div></div>
      <div class="card-body">
        <div class="g g-2 gap-2">
          <a href="<?= BASE_URL ?>/admin/permohonan.php?f=diajukan" class="btn btn-primary w-full">📋 Review Permohonan</a>
          <a href="<?= BASE_URL ?>/admin/penilaian.php" class="btn btn-purple w-full">⭐ Proses Penilaian</a>
          <?php if($isAdmin): ?>
          <a href="<?= BASE_URL ?>/admin/users.php" class="btn btn-navy w-full">👥 Kelola User</a>
          <a href="<?= BASE_URL ?>/admin/laporan.php" class="btn btn-ghost w-full">📈 Laporan</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Trend Chart
new Chart(document.getElementById('trendChart'),{
  type:'line',
  data:{labels:<?= $tLabels ?>,datasets:[{label:'Permohonan',data:<?= $tData ?>,borderColor:'#2980b9',backgroundColor:'rgba(41,128,185,.1)',fill:true,tension:.4,borderWidth:2.5,pointBackgroundColor:'#2980b9',pointRadius:4}]},
  options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{stepSize:1},grid:{color:'#f1f5f9'}},x:{grid:{display:false}}}}
});
// Donut Chart
new Chart(document.getElementById('statusChart'),{
  type:'doughnut',
  data:{labels:<?= $cLabels ?>,datasets:[{data:<?= $cData ?>,backgroundColor:['#64748b','#2471a3','#0369a1','#b45309','#d97706','#1a7f4b','#b91c1c','#1e293b'],borderWidth:2,borderColor:'#fff'}]},
  options:{responsive:true,cutout:'65%',plugins:{legend:{position:'bottom',labels:{font:{size:11},padding:10}}}}
});
</script>
<?php require_once 'layout-foot.php'; ?>
