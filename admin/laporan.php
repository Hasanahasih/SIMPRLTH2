<?php
$pageTitle='Laporan & Statistik'; $activeMenu='laporan';
require_once 'layout-head.php';
if(!$isAdmin) redirect(BASE_URL.'/admin/dashboard.php');

$year=(int)($_GET['year']??date('Y'));
$byStatus=DB::all("SELECT status,COUNT(*) c FROM permohonan WHERE YEAR(created_at)=? GROUP BY status",[$year]);
$byKat   =DB::all("SELECT kategori,COUNT(*) c FROM permohonan WHERE kategori IS NOT NULL AND YEAR(created_at)=? GROUP BY kategori",[$year]);
$byBulan =DB::all("SELECT MONTH(created_at) m,COUNT(*) c FROM permohonan WHERE YEAR(created_at)=? GROUP BY m ORDER BY m",[$year]);
$topKec  =DB::all("SELECT kecamatan,COUNT(*) c FROM permohonan WHERE YEAR(created_at)=? GROUP BY kecamatan ORDER BY c DESC LIMIT 10",[$year]);
$totalBantuan=DB::val("SELECT COALESCE(SUM(b.nilai),0) FROM bantuan b JOIN permohonan p ON b.permohonan_id=p.id WHERE YEAR(p.created_at)=?",[$year]);
$totalDisetujui=DB::val("SELECT COUNT(*) FROM permohonan WHERE status='disetujui' AND YEAR(created_at)=?",[$year]);
$totalDiajukan =DB::val("SELECT COUNT(*) FROM permohonan WHERE YEAR(created_at)=?",[$year]);

$months=array_fill(1,12,0);
foreach($byBulan as $r) $months[$r['m']]=$r['c'];

$mLabels=json_encode(['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des']);
$mData  =json_encode(array_values($months));
$katLabels=json_encode(array_map(fn($r)=>ucwords(str_replace('_',' ',$r['kategori'])),$byKat));
$katData  =json_encode(array_map(fn($r)=>$r['c'],$byKat));
$years=DB::all("SELECT DISTINCT YEAR(created_at) y FROM permohonan ORDER BY y DESC");
?>
<div class="page-header">
  <div class="ph-left"><h1>📈 Laporan & Statistik Tahun <?= $year ?></h1></div>
  <div class="ph-right">
    <form style="display:inline"><select name="year" class="form-control" onchange="this.form.submit()" style="width:auto">
      <?php foreach($years as $y): ?><option <?= $y['y']==$year?'selected':'' ?>><?= $y['y'] ?></option><?php endforeach; ?>
    </select></form>
    <a href="?year=<?= $year ?>&export=pdf" class="btn btn-ghost btn-sm">📄 Export PDF</a>
    <a href="?year=<?= $year ?>&export=csv" class="btn btn-ghost btn-sm">📊 Export CSV</a>
  </div>
</div>

<!-- Summary -->
<div class="g g-4 mb-3">
  <div class="stat-card sc-blue"><div class="stat-icon">📋</div><div><div class="stat-val"><?= $totalDiajukan ?></div><div class="stat-lbl">Total Pengajuan</div></div></div>
  <div class="stat-card sc-green"><div class="stat-icon">✅</div><div><div class="stat-val"><?= $totalDisetujui ?></div><div class="stat-lbl">Disetujui</div></div></div>
  <div class="stat-card sc-teal"><div class="stat-icon">💰</div><div><div class="stat-val" style="font-size:17px"><?= rp((float)$totalBantuan) ?></div><div class="stat-lbl">Bantuan Tersalurkan</div></div></div>
  <div class="stat-card sc-amber"><div class="stat-icon">📊</div><div><div class="stat-val"><?= $totalDiajukan>0?round($totalDisetujui/$totalDiajukan*100).'%':'0%' ?></div><div class="stat-lbl">Tingkat Persetujuan</div></div></div>
</div>

<div class="g g-2 mb-3">
  <div class="card"><div class="card-header"><div class="card-title">📅 Tren Bulanan <?= $year ?></div></div><div class="card-body"><canvas id="cBulan" style="max-height:260px"></canvas></div></div>
  <div class="card"><div class="card-header"><div class="card-title">🏆 Distribusi Kategori</div></div><div class="card-body" style="display:flex;align-items:center;justify-content:center"><canvas id="cKat" style="max-height:240px;max-width:240px"></canvas></div></div>
</div>

<!-- By Status & Top Kecamatan -->
<div class="g g-2">
  <div class="card">
    <div class="card-header"><div class="card-title">📊 Rekap Per Status</div></div>
    <div class="card-body">
      <?php foreach($byStatus as $r): $pct=$totalDiajukan>0?round($r['c']/$totalDiajukan*100):0; ?>
      <div class="mb-3">
        <div class="fla" style="justify-content:space-between;margin-bottom:5px;font-size:13px">
          <span><?= statusBadge($r['status']) ?></span>
          <span class="fw-8"><?= $r['c'] ?> <span class="c-muted fw-6">(<?= $pct ?>%)</span></span>
        </div>
        <div class="progress"><div class="progress-bar pb-blue" style="width:<?= $pct ?>%"></div></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="card">
    <div class="card-header"><div class="card-title">📍 Top 10 Kecamatan</div></div>
    <div class="tbl-wrap">
      <table class="tbl">
        <thead><tr><th>#</th><th>Kecamatan</th><th>Jumlah Permohonan</th></tr></thead>
        <tbody>
        <?php foreach($topKec as $i=>$r): ?>
        <tr><td class="c-muted"><?= $i+1 ?></td><td class="fw-6"><?= h($r['kecamatan']??'—') ?></td><td><span class="fw-8" style="color:var(--blue)"><?= $r['c'] ?></span></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
new Chart(document.getElementById('cBulan'),{type:'bar',data:{labels:<?= $mLabels ?>,datasets:[{label:'Permohonan',data:<?= $mData ?>,backgroundColor:'rgba(41,128,185,.7)',borderRadius:6}]},options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{stepSize:1}},x:{grid:{display:false}}}}});
new Chart(document.getElementById('cKat'),{type:'pie',data:{labels:<?= $katLabels ?>,datasets:[{data:<?= $katData ?>,backgroundColor:['#1a7f4b','#1a5276','#b45309','#b91c1c'],borderWidth:2,borderColor:'#fff'}]},options:{responsive:true,plugins:{legend:{position:'bottom',labels:{font:{size:11},padding:10}}}}});
</script>
<?php require_once 'layout-foot.php'; ?>
