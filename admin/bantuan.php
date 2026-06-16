<?php
$pageTitle='Realisasi Bantuan'; $activeMenu='bantuan';
require_once 'layout-head.php';
if(!$isAdmin) redirect(BASE_URL.'/admin/dashboard.php');

if($_SERVER['REQUEST_METHOD']==='POST'&&verifyCsrf($_POST['_csrf']??'')){
  $act=clean($_POST['act']??'');
  if($act==='save'){
    $bid=(int)($_POST['id']??0);
    $pid=(int)$_POST['permohonan_id'];
    $perid=(int)$_POST['periode_id'];
    $jenis=clean($_POST['jenis']??'berat');
    $nilai=(float)$_POST['nilai'];
    $kont=clean($_POST['kontraktor']??'');
    $tms=clean($_POST['tgl_mulai']??'')?:null;
    $tsl=clean($_POST['tgl_selesai']??'')?:null;
    $stat=clean($_POST['status']??'belum');
    $cat=clean($_POST['catatan']??'');
    if($bid){
      DB::exec("UPDATE bantuan SET jenis=?,nilai=?,kontraktor=?,tgl_mulai=?,tgl_selesai=?,status=?,catatan=? WHERE id=?",
        [$jenis,$nilai,$kont,$tms,$tsl,$stat,$cat,$bid]);
    } else {
      DB::insert("INSERT INTO bantuan(permohonan_id,periode_id,jenis,nilai,kontraktor,tgl_mulai,tgl_selesai,status,catatan) VALUES(?,?,?,?,?,?,?,?,?)",
        [$pid,$perid,$jenis,$nilai,$kont,$tms,$tsl,$stat,$cat]);
      DB::exec("UPDATE permohonan SET status='selesai' WHERE id=? AND ?='selesai'",[$pid,$stat]);
    }
    flash('success','Data bantuan berhasil disimpan.');
    redirect(BASE_URL.'/admin/bantuan.php');
  }
}

$rows=DB::all("
  SELECT b.*,p.nomor,p.nama pn,p.kelurahan,p.kecamatan,pr.nama pern
  FROM bantuan b
  JOIN permohonan p ON b.permohonan_id=p.id
  JOIN periode pr ON b.periode_id=pr.id
  ORDER BY b.created_at DESC
");

$approved=DB::all("
  SELECT p.id,p.nomor,p.nama,p.kelurahan,p.kecamatan
  FROM permohonan p
  LEFT JOIN bantuan b ON b.permohonan_id=p.id
  WHERE p.status='disetujui' AND b.id IS NULL
  ORDER BY p.tgl_keputusan DESC
");
$periode=DB::all("SELECT id,nama FROM periode ORDER BY tahun DESC,id DESC");

$totalNilai=(float)DB::val("SELECT COALESCE(SUM(nilai),0) FROM bantuan");
$totalProses=(int)DB::val("SELECT COUNT(*) FROM bantuan WHERE status='proses'");
$totalSelesai=(int)DB::val("SELECT COUNT(*) FROM bantuan WHERE status='selesai'");
?>

<div class="g g-3 mb-3">
  <div class="stat-card sc-blue"><div class="stat-icon">🏗️</div><div><div class="stat-val"><?= count($rows) ?></div><div class="stat-lbl">Total Bantuan</div></div></div>
  <div class="stat-card sc-amber"><div class="stat-icon">⚙️</div><div><div class="stat-val"><?= $totalProses ?></div><div class="stat-lbl">Sedang Proses</div></div></div>
  <div class="stat-card sc-green"><div class="stat-icon">✅</div><div><div class="stat-val"><?= $totalSelesai ?></div><div class="stat-lbl">Selesai</div></div></div>
</div>

<div class="page-header">
  <div class="ph-left"><h1>🏗️ Realisasi Bantuan RTLH</h1><p>Total anggaran: <strong><?= rp($totalNilai) ?></strong></p></div>
  <div class="ph-right">
    <?php if(!empty($approved)): ?>
    <button class="btn btn-primary" onclick="openModal('mBantuan')">➕ Tambah Realisasi</button>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="tbl-wrap">
    <table class="tbl">
      <thead><tr><th>No. Permohonan</th><th>Penerima</th><th>Lokasi</th><th>Jenis</th><th>Nilai Bantuan</th><th>Periode</th><th>Kontraktor</th><th>Tgl Mulai</th><th>Tgl Selesai</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php if(empty($rows)): ?>
      <tr><td colspan="11"><div class="empty-state"><div class="es-icon">🏗️</div><h3>Belum ada data realisasi bantuan</h3></div></td></tr>
      <?php else: foreach($rows as $r):
        $jMap=['ringan'=>'Rehab Ringan','sedang'=>'Rehab Sedang','berat'=>'Rehab Berat','baru'=>'Bangun Baru'];
      ?>
      <tr>
        <td><a href="<?= BASE_URL ?>/admin/permohonan-detail.php?id=<?= $r['permohonan_id'] ?>" style="font-weight:700;font-size:12px;color:var(--blue)"><?= h($r['nomor']) ?></a></td>
        <td class="fw-6 fs-sm"><?= h($r['pn']) ?></td>
        <td class="fs-xs c-muted"><?= h($r['kelurahan'].', '.$r['kecamatan']) ?></td>
        <td><span class="badge badge-info"><?= $jMap[$r['jenis']]??h($r['jenis']) ?></span></td>
        <td class="fw-7" style="color:var(--green)"><?= rp($r['nilai']) ?></td>
        <td class="fs-xs"><?= h($r['pern']) ?></td>
        <td class="fs-sm"><?= h($r['kontraktor']??'—') ?></td>
        <td class="fs-xs"><?= $r['tgl_mulai']?tgl($r['tgl_mulai'],'d/m/Y'):'—' ?></td>
        <td class="fs-xs"><?= $r['tgl_selesai']?tgl($r['tgl_selesai'],'d/m/Y'):'—' ?></td>
        <td><?= statusBadge($r['status']) ?></td>
        <td><button class="btn btn-info btn-sm btn-icon" onclick='openEditBantuan(<?= json_encode($r) ?>)'>✏️</button></td>
      </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal-bg" id="mBantuan">
  <div class="modal-box">
    <div class="modal-head"><div class="modal-title" id="mBantuanTitle">➕ Tambah Realisasi Bantuan</div><button class="modal-close" onclick="closeModal('mBantuan')">×</button></div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= csrfToken() ?>"><input type="hidden" name="act" value="save"><input type="hidden" name="id" id="bId" value="">
        <div class="form-group"><label class="form-label">Permohonan (Disetujui) <span class="req">*</span></label>
          <select name="permohonan_id" id="bPid" class="form-control" required>
            <option value="">— Pilih Permohonan —</option>
            <?php foreach($approved as $a): ?>
            <option value="<?= $a['id'] ?>"><?= h($a['nomor'].' - '.$a['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row form-row-2">
          <div class="form-group"><label class="form-label">Periode <span class="req">*</span></label>
            <select name="periode_id" id="bPerid" class="form-control" required>
              <?php foreach($periode as $per): ?><option value="<?= $per['id'] ?>"><?= h($per['nama']) ?></option><?php endforeach; ?>
            </select>
          </div>
          <div class="form-group"><label class="form-label">Jenis Bantuan <span class="req">*</span></label>
            <select name="jenis" id="bJenis" class="form-control"><option value="ringan">Rehab Ringan</option><option value="sedang">Rehab Sedang</option><option value="berat" selected>Rehab Berat</option><option value="baru">Bangun Baru</option></select>
          </div>
          <div class="form-group"><label class="form-label">Nilai Bantuan (Rp) <span class="req">*</span></label><input type="number" name="nilai" id="bNilai" class="form-control" required min="0" value="30000000"></div>
          <div class="form-group"><label class="form-label">Status</label>
            <select name="status" id="bStatus" class="form-control"><option value="belum">Belum Dimulai</option><option value="proses">Sedang Proses</option><option value="selesai">Selesai</option></select>
          </div>
          <div class="form-group"><label class="form-label">Tgl. Mulai</label><input type="date" name="tgl_mulai" id="bTms" class="form-control"></div>
          <div class="form-group"><label class="form-label">Tgl. Selesai</label><input type="date" name="tgl_selesai" id="bTsl" class="form-control"></div>
          <div class="form-group col-2"><label class="form-label">Nama Kontraktor</label><input type="text" name="kontraktor" id="bKont" class="form-control" placeholder="CV./PT. …"></div>
          <div class="form-group col-2"><label class="form-label">Catatan</label><textarea name="catatan" id="bCat" class="form-control" rows="2"></textarea></div>
        </div>
      </div>
      <div class="modal-foot"><button type="button" class="btn btn-ghost" onclick="closeModal('mBantuan')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
    </form>
  </div>
</div>
<script>
function openEditBantuan(d){
  document.getElementById('mBantuanTitle').textContent='✏️ Edit Realisasi Bantuan';
  document.getElementById('bId').value=d.id;
  document.getElementById('bPid').value=d.permohonan_id;
  document.getElementById('bPerid').value=d.periode_id;
  document.getElementById('bJenis').value=d.jenis;
  document.getElementById('bNilai').value=d.nilai;
  document.getElementById('bStatus').value=d.status;
  document.getElementById('bTms').value=d.tgl_mulai||'';
  document.getElementById('bTsl').value=d.tgl_selesai||'';
  document.getElementById('bKont').value=d.kontraktor||'';
  document.getElementById('bCat').value=d.catatan||'';
  openModal('mBantuan');
}
</script>
<?php require_once 'layout-foot.php'; ?>
