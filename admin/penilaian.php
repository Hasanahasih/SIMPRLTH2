<?php
$pageTitle='Penilaian SAW'; $pageDesc='Proses penilaian menggunakan metode Simple Additive Weighting'; $activeMenu='penilaian';
require_once 'layout-head.php';

if($_SERVER['REQUEST_METHOD']==='POST'&&verifyCsrf($_POST['_csrf']??'')){
  $act=clean($_POST['act']??'');
  if($act==='hitung_satu'){
    $id=(int)$_POST['id'];
    $skor=hitungSkorSAW($id);
    flash('success',"Penilaian selesai. Skor: ".number_format($skor,2));
    redirect(BASE_URL.'/admin/penilaian.php');
  }
  if($act==='hitung_semua'){
    $ids=DB::all("SELECT id FROM permohonan WHERE status IN ('survei','penilaian','disetujui')");
    foreach($ids as $row) hitungSkorSAW($row['id']);
    // Hitung peringkat
    $all=DB::all("SELECT id,total_skor FROM permohonan WHERE total_skor>0 ORDER BY total_skor DESC");
    foreach($all as $i=>$row) DB::exec("UPDATE permohonan SET peringkat=? WHERE id=?",[$i+1,$row['id']]);
    flash('success','Penilaian ulang semua permohonan selesai. Peringkat diperbarui.');
    redirect(BASE_URL.'/admin/penilaian.php');
  }
}

$rows=DB::all("SELECT p.*,u.nama un FROM permohonan p JOIN users u ON p.user_id=u.id WHERE p.status NOT IN ('draft','ditolak') ORDER BY p.total_skor DESC, p.created_at ASC");
$kriteria=DB::all("SELECT * FROM kriteria WHERE aktif=1 ORDER BY urutan");
?>

<div class="page-header">
  <div class="ph-left"><h1>⭐ Penilaian Metode SAW</h1><p>Simple Additive Weighting — <?= count($kriteria) ?> kriteria aktif</p></div>
  <div class="ph-right">
    <form method="POST" style="display:inline" onsubmit="return confirm('Hitung ulang penilaian untuk SEMUA permohonan aktif?')">
      <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
      <input type="hidden" name="act" value="hitung_semua">
      <button type="submit" class="btn btn-primary">🔄 Hitung Ulang Semua</button>
    </form>
  </div>
</div>

<!-- Kriteria Info -->
<div class="card mb-3">
  <div class="card-header"><div class="card-title">⚙️ Bobot Kriteria Aktif (Total = 100%)</div><a href="kriteria.php" class="btn btn-ghost btn-sm">Kelola Kriteria</a></div>
  <div class="card-body">
    <div class="g g-4">
    <?php foreach($kriteria as $k):
      $tipColor=$k['tipe']==='benefit'?'var(--green)':'var(--amber)';
    ?>
    <div style="border:1px solid var(--border);border-radius:var(--r);padding:12px 14px">
      <div class="fla" style="justify-content:space-between;margin-bottom:6px">
        <span style="font-size:12px;font-weight:800;color:var(--blue)"><?= h($k['kode']) ?></span>
        <span style="font-size:12px;font-weight:800;background:<?= $tipColor ?>;color:#fff;padding:2px 8px;border-radius:99px"><?= $k['bobot'] ?>%</span>
      </div>
      <div style="font-size:13px;font-weight:600;color:var(--text)"><?= h($k['nama']) ?></div>
      <div style="font-size:11px;color:var(--text-3);margin-top:3px"><?= ucfirst($k['tipe']) ?> · <?= ucfirst($k['kategori']) ?></div>
      <div class="progress mt-2"><div class="progress-bar pb-blue" style="width:<?= $k['bobot'] ?>%"></div></div>
    </div>
    <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Hasil Penilaian -->
<div class="card">
  <div class="card-header">
    <div class="card-title">📊 Hasil Penilaian & Peringkat</div>
    <div class="fs-sm c-muted"><?= count($rows) ?> permohonan</div>
  </div>
  <div class="tbl-wrap">
    <table class="tbl">
      <thead>
        <tr>
          <th>Rank</th><th>No. Permohonan</th><th>Nama Pemohon</th>
          <?php foreach($kriteria as $k): ?><th title="<?= h($k['nama']) ?>"><?= h($k['kode']) ?> (<?= $k['bobot'] ?>%)</th><?php endforeach; ?>
          <th>Total Skor</th><th>Kategori</th><th>Status</th><th>Aksi</th>
        </tr>
      </thead>
      <tbody>
      <?php if(empty($rows)): ?>
        <tr><td colspan="<?= 9+count($kriteria) ?>"><div class="empty-state"><div class="es-icon">📊</div><h3>Belum Ada Data Penilaian</h3></div></td></tr>
      <?php else: foreach($rows as $r):
        $nilaiMap=array_column(DB::all("SELECT kriteria_id,nilai_terbobot FROM penilaian WHERE permohonan_id=?",[$r['id']]),'nilai_terbobot','kriteria_id');
        $rankStyle='';
        if($r['peringkat']==1) $rankStyle='background:#fef9c3;';
        elseif($r['peringkat']==2) $rankStyle='background:#f8fafc;';
      ?>
      <tr style="<?= $rankStyle ?>">
        <td>
          <?php if($r['peringkat']===null): ?>
          <span class="c-muted">—</span>
          <?php else: ?>
          <span style="font-weight:900;font-size:16px;color:<?= $r['peringkat']<=3?'var(--amber)':'var(--text-3)' ?>"><?= $r['peringkat']<=3?['🥇','🥈','🥉'][$r['peringkat']-1]:('#'.$r['peringkat']) ?></span>
          <?php endif; ?>
        </td>
        <td><a href="<?= BASE_URL ?>/admin/permohonan-detail.php?id=<?= $r['id'] ?>" style="font-weight:700;font-size:12px;color:var(--blue)"><?= h($r['nomor']) ?></a></td>
        <td class="fw-6" style="font-size:13px"><?= h($r['nama']) ?></td>
        <?php foreach($kriteria as $k):
          $v=$nilaiMap[$k['id']]??null;
        ?>
        <td style="font-size:12px;text-align:center"><?= $v!==null?number_format((float)$v,4):'<span class="c-muted">—</span>' ?></td>
        <?php endforeach; ?>
        <td>
          <?php if($r['total_skor']>0): $s=$r['total_skor']; ?>
          <div style="text-align:center">
            <div style="font-size:18px;font-weight:900;color:<?= $s>=80?'var(--green)':($s>=65?'var(--blue)':($s>=50?'var(--amber)':'var(--red)')) ?>"><?= number_format($s,2) ?></div>
            <div class="fs-xs c-muted">/100</div>
          </div>
          <?php else: ?><span class="c-muted tc" style="display:block">—</span><?php endif; ?>
        </td>
        <td><?= kategoriLabel($r['kategori']) ?></td>
        <td><?= statusBadge($r['status']) ?></td>
        <td>
          <form method="POST" style="display:inline">
            <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
            <input type="hidden" name="act" value="hitung_satu">
            <input type="hidden" name="id" value="<?= $r['id'] ?>">
            <button type="submit" class="btn btn-info btn-sm btn-icon" title="Hitung Ulang">🔄</button>
          </form>
          <a href="<?= BASE_URL ?>/admin/permohonan-detail.php?id=<?= $r['id'] ?>" class="btn btn-ghost btn-sm btn-icon" title="Detail">👁️</a>
        </td>
      </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once 'layout-foot.php'; ?>
