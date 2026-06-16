<?php
// admin/periode.php
$pageTitle='Periode Penerimaan'; $activeMenu='periode';
require_once 'layout-head.php';
if(!$isAdmin) redirect(BASE_URL.'/admin/dashboard.php');

if($_SERVER['REQUEST_METHOD']==='POST'&&verifyCsrf($_POST['_csrf']??'')){
  $act=clean($_POST['act']??'');
  if($act==='save'){
    $id=(int)($_POST['id']??0);
    $data=[clean($_POST['nama']??''),(int)$_POST['tahun'],clean($_POST['tgl_buka']??''),clean($_POST['tgl_tutup']??''),(int)$_POST['kuota'],(float)str_replace(['Rp','.',',',' '],['',' ','.','',$_POST['anggaran']??0]),clean($_POST['status']??'belum_buka'),clean($_POST['keterangan']??'')];
    if($id) DB::exec("UPDATE periode SET nama=?,tahun=?,tgl_buka=?,tgl_tutup=?,kuota=?,anggaran=?,status=?,keterangan=? WHERE id=?",[...$data,$id]);
    else DB::insert("INSERT INTO periode(nama,tahun,tgl_buka,tgl_tutup,kuota,anggaran,status,keterangan) VALUES(?,?,?,?,?,?,?,?)",$data);
    flash('success','Periode berhasil disimpan.');redirect(BASE_URL.'/admin/periode.php');
  }
  if($act==='del'){DB::exec("DELETE FROM periode WHERE id=?",[intval($_POST['id'])]);flash('success','Periode dihapus.');redirect(BASE_URL.'/admin/periode.php');}
}

$rows=DB::all("SELECT p.*,(SELECT COUNT(*) FROM permohonan WHERE periode_id=p.id) tp,(SELECT COUNT(*) FROM permohonan WHERE periode_id=p.id AND status='disetujui') ts FROM periode p ORDER BY p.tahun DESC,p.id DESC");
$edit=$_GET['edit']??null;$ed=$edit?DB::row("SELECT * FROM periode WHERE id=?",[$edit]):null;
?>
<div class="page-header">
  <div class="ph-left"><h1>📅 Periode Penerimaan</h1></div>
  <div class="ph-right"><button class="btn btn-primary" onclick="openModal('mPer')">➕ Tambah Periode</button></div>
</div>
<div class="card">
  <div class="tbl-wrap">
    <table class="tbl">
      <thead><tr><th>Nama Periode</th><th>Tahun</th><th>Buka</th><th>Tutup</th><th>Kuota</th><th>Anggaran</th><th>Permohonan</th><th>Disetujui</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach($rows as $r):
        $pct=$r['kuota']>0?min(100,round($r['ts']/$r['kuota']*100)):0;
      ?>
      <tr>
        <td><div class="fw-6"><?= h($r['nama']) ?></div><?php if($r['keterangan']): ?><div class="fs-xs c-muted"><?= h($r['keterangan']) ?></div><?php endif; ?></td>
        <td class="fw-8"><?= $r['tahun'] ?></td>
        <td class="fs-xs"><?= tgl($r['tgl_buka'],'d/m/Y') ?></td>
        <td class="fs-xs"><?= tgl($r['tgl_tutup'],'d/m/Y') ?></td>
        <td><?= number_format($r['kuota']) ?></td>
        <td class="fs-sm"><?= rp($r['anggaran']) ?></td>
        <td class="tc fw-7" style="color:var(--blue)"><?= $r['tp'] ?></td>
        <td>
          <div><?= $r['ts'] ?>/<?= $r['kuota'] ?></div>
          <div class="progress mt-1" style="width:60px"><div class="progress-bar pb-<?= $pct>=80?'amber':'blue' ?>" style="width:<?= $pct ?>%"></div></div>
        </td>
        <td><?= statusBadge($r['status']) ?></td>
        <td>
          <button class="btn btn-info btn-sm btn-icon" onclick='openEditPer(<?= json_encode($r) ?>)'>✏️</button>
          <?php if($r['tp']==0): ?>
          <form method="POST" style="display:inline" onsubmit="return confirm('Hapus periode ini?')">
            <input type="hidden" name="_csrf" value="<?= csrfToken() ?>"><input type="hidden" name="act" value="del"><input type="hidden" name="id" value="<?= $r['id'] ?>">
            <button class="btn btn-danger btn-sm btn-icon">🗑️</button>
          </form>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal-bg" id="mPer">
  <div class="modal-box">
    <div class="modal-head"><div class="modal-title" id="mPerTitle">➕ Tambah Periode</div><button class="modal-close" onclick="closeModal('mPer')">×</button></div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= csrfToken() ?>"><input type="hidden" name="act" value="save"><input type="hidden" name="id" id="pId" value="">
        <div class="form-row form-row-2">
          <div class="form-group col-2"><label class="form-label">Nama Periode <span class="req">*</span></label><input id="pNama" type="text" name="nama" class="form-control" required placeholder="Periode I Tahun 2026"></div>
          <div class="form-group"><label class="form-label">Tahun <span class="req">*</span></label><input id="pTahun" type="number" name="tahun" class="form-control" required value="<?= date('Y') ?>" min="2020" max="2035"></div>
          <div class="form-group"><label class="form-label">Status <span class="req">*</span></label>
            <select id="pStatus" name="status" class="form-control"><option value="belum_buka">Belum Dibuka</option><option value="aktif">Aktif</option><option value="ditutup">Ditutup</option><option value="selesai">Selesai</option></select>
          </div>
          <div class="form-group"><label class="form-label">Tanggal Buka <span class="req">*</span></label><input id="pBuka" type="date" name="tgl_buka" class="form-control" required></div>
          <div class="form-group"><label class="form-label">Tanggal Tutup <span class="req">*</span></label><input id="pTutup" type="date" name="tgl_tutup" class="form-control" required></div>
          <div class="form-group"><label class="form-label">Kuota (Unit)</label><input id="pKuota" type="number" name="kuota" class="form-control" value="100" min="0"></div>
          <div class="form-group"><label class="form-label">Anggaran (Rp)</label><input id="pAnggaran" type="number" name="anggaran" class="form-control" value="0" min="0"></div>
          <div class="form-group col-2"><label class="form-label">Keterangan</label><textarea id="pKet" name="keterangan" class="form-control" rows="2"></textarea></div>
        </div>
      </div>
      <div class="modal-foot"><button type="button" class="btn btn-ghost" onclick="closeModal('mPer')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
    </form>
  </div>
</div>
<script>
function openEditPer(d){
  document.getElementById('mPerTitle').textContent='✏️ Edit Periode';
  ['pId','pNama','pTahun','pStatus','pKuota','pAnggaran','pKet'].forEach(id=>{
    const f={pId:'id',pNama:'nama',pTahun:'tahun',pStatus:'status',pKuota:'kuota',pAnggaran:'anggaran',pKet:'keterangan'}[id];
    if(f) document.getElementById(id).value=d[f]||'';
  });
  document.getElementById('pBuka').value=d.tgl_buka;
  document.getElementById('pTutup').value=d.tgl_tutup;
  openModal('mPer');
}
</script>
<?php require_once 'layout-foot.php'; ?>
