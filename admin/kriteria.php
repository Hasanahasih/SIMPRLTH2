<?php
// admin/kriteria.php
$pageTitle='Kriteria & Bobot SAW'; $pageDesc='Kelola kriteria penilaian dan bobot SAW'; $activeMenu='kriteria';
require_once 'layout-head.php';
if(!$isAdmin) redirect(BASE_URL.'/admin/dashboard.php');

if($_SERVER['REQUEST_METHOD']==='POST'&&verifyCsrf($_POST['_csrf']??'')){
  $act=clean($_POST['act']??'');
  if($act==='save'){
    $kid=(int)($_POST['id']??0);
    $data=[clean($_POST['kode']??''),clean($_POST['nama']??''),clean($_POST['keterangan']??''),(float)($_POST['bobot']??0),clean($_POST['tipe']??'benefit'),clean($_POST['kategori']??'bangunan'),(int)($_POST['urutan']??0),(int)($_POST['aktif']??1)];
    if($kid){DB::exec("UPDATE kriteria SET kode=?,nama=?,keterangan=?,bobot=?,tipe=?,kategori=?,urutan=?,aktif=? WHERE id=?",[...$data,$kid]);flash('success','Kriteria diperbarui.');}
    else{DB::insert("INSERT INTO kriteria(kode,nama,keterangan,bobot,tipe,kategori,urutan,aktif) VALUES(?,?,?,?,?,?,?,?)",$data);flash('success','Kriteria ditambahkan.');}
    redirect(BASE_URL.'/admin/kriteria.php');
  }
  if($act==='del'){$id=(int)$_POST['id'];DB::exec("DELETE FROM kriteria WHERE id=?",[$id]);flash('success','Kriteria dihapus.');redirect(BASE_URL.'/admin/kriteria.php');}
}

$rows=DB::all("SELECT * FROM kriteria ORDER BY urutan,id");
$totalBobot=array_sum(array_column($rows,'bobot'));
$edit=$_GET['edit']??null;$editData=$edit?DB::row("SELECT * FROM kriteria WHERE id=?",[$edit]):null;
?>
<div class="page-header">
  <div class="ph-left"><h1>⚙️ Kriteria & Bobot SAW</h1><p>Total bobot: <strong><?= number_format($totalBobot,2) ?>%</strong> <?= abs($totalBobot-100)<0.01?'<span class="badge badge-success">✅ Valid</span>':'<span class="badge badge-danger">⚠️ Harus 100%</span>' ?></p></div>
  <div class="ph-right"><button class="btn btn-primary" onclick="openModal('mKrit')">➕ Tambah Kriteria</button></div>
</div>
<div class="card">
  <div class="tbl-wrap">
    <table class="tbl">
      <thead><tr><th>Kode</th><th>Nama Kriteria</th><th>Kategori</th><th>Tipe</th><th>Bobot</th><th>Urutan</th><th>Aktif</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php foreach($rows as $r): ?>
      <tr>
        <td><span class="badge badge-primary"><?= h($r['kode']) ?></span></td>
        <td><div class="fw-6"><?= h($r['nama']) ?></div><?php if($r['keterangan']): ?><div class="fs-xs c-muted"><?= h($r['keterangan']) ?></div><?php endif; ?></td>
        <td><?= ucfirst($r['kategori']) ?></td>
        <td><span class="badge badge-<?= $r['tipe']==='benefit'?'success':'warning' ?>"><?= ucfirst($r['tipe']) ?></span></td>
        <td>
          <div style="display:flex;align-items:center;gap:8px">
            <span class="fw-8"><?= number_format((float)$r['bobot'],2) ?>%</span>
            <div class="progress" style="width:60px"><div class="progress-bar pb-blue" style="width:<?= min(100,$r['bobot']) ?>%"></div></div>
          </div>
        </td>
        <td class="tc"><?= $r['urutan'] ?></td>
        <td><?= $r['aktif']?'<span class="badge badge-success">Aktif</span>':'<span class="badge badge-secondary">Nonaktif</span>' ?></td>
        <td>
          <button class="btn btn-info btn-sm btn-icon" onclick='openEditKrit(<?= json_encode($r) ?>)' title="Edit">✏️</button>
          <form method="POST" style="display:inline" onsubmit="return confirm('Hapus kriteria ini?')">
            <input type="hidden" name="_csrf" value="<?= csrfToken() ?>"><input type="hidden" name="act" value="del"><input type="hidden" name="id" value="<?= $r['id'] ?>">
            <button class="btn btn-danger btn-sm btn-icon">🗑️</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal-bg" id="mKrit">
  <div class="modal-box">
    <div class="modal-head"><div class="modal-title" id="mKritTitle">➕ Tambah Kriteria</div><button class="modal-close" onclick="closeModal('mKrit')">×</button></div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= csrfToken() ?>"><input type="hidden" name="act" value="save"><input type="hidden" name="id" id="kId" value="">
        <div class="form-row form-row-2">
          <div class="form-group"><label class="form-label">Kode <span class="req">*</span></label><input id="kKode" type="text" name="kode" class="form-control" required placeholder="C1"></div>
          <div class="form-group"><label class="form-label">Bobot (%) <span class="req">*</span></label><input id="kBobot" type="number" name="bobot" class="form-control" required min="0" max="100" step="0.01"></div>
          <div class="form-group col-2"><label class="form-label">Nama Kriteria <span class="req">*</span></label><input id="kNama" type="text" name="nama" class="form-control" required></div>
          <div class="form-group col-2"><label class="form-label">Keterangan</label><textarea id="kKet" name="keterangan" class="form-control" rows="2"></textarea></div>
          <div class="form-group"><label class="form-label">Tipe</label><select id="kTipe" name="tipe" class="form-control"><option value="benefit">Benefit</option><option value="cost">Cost</option></select></div>
          <div class="form-group"><label class="form-label">Kategori</label><select id="kKat" name="kategori" class="form-control"><option value="ekonomi">Ekonomi</option><option value="bangunan">Bangunan</option><option value="sosial">Sosial</option><option value="administrasi">Administrasi</option></select></div>
          <div class="form-group"><label class="form-label">Urutan</label><input id="kUrut" type="number" name="urutan" class="form-control" value="0"></div>
          <div class="form-group"><label class="form-label">Status</label><select id="kAktif" name="aktif" class="form-control"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
        </div>
      </div>
      <div class="modal-foot"><button type="button" class="btn btn-ghost" onclick="closeModal('mKrit')">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
    </form>
  </div>
</div>
<script>
function openEditKrit(d){
  document.getElementById('mKritTitle').textContent='✏️ Edit Kriteria';
  document.getElementById('kId').value=d.id;
  document.getElementById('kKode').value=d.kode;
  document.getElementById('kNama').value=d.nama;
  document.getElementById('kKet').value=d.keterangan||'';
  document.getElementById('kBobot').value=d.bobot;
  document.getElementById('kTipe').value=d.tipe;
  document.getElementById('kKat').value=d.kategori;
  document.getElementById('kUrut').value=d.urutan;
  document.getElementById('kAktif').value=d.aktif;
  openModal('mKrit');
}
</script>
<?php require_once 'layout-foot.php'; ?>
