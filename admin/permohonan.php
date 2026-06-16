<?php
$pageTitle='Manajemen Permohonan'; $pageDesc='Kelola semua pengajuan bantuan RTLH'; $activeMenu='permohonan';
require_once 'layout-head.php';
require_once BASE_PATH.'/includes/mailer.php';

// Handle POST actions
if($_SERVER['REQUEST_METHOD']==='POST' && verifyCsrf($_POST['_csrf']??'')){
  $act=(string)($_POST['act']??'');
  $id =(int)($_POST['id']??0);

  if($act==='update_status' && $id){
    $ns =clean($_POST['status']??'');
    $cat=clean($_POST['catatan']??'');
    $valids=['verifikasi','survei','penilaian','disetujui','ditolak','selesai'];
    if(in_array($ns,$valids)){
      DB::exec("UPDATE permohonan SET status=?,catatan_admin=?,tgl_keputusan=IF(status IN ('disetujui','ditolak'),NOW(),tgl_keputusan),petugas_id=COALESCE(petugas_id,?) WHERE id=?",
        [$ns,$cat,$me['id'],$id]);
      $p=DB::row("SELECT p.*,u.nama,u.email FROM permohonan p JOIN users u ON p.user_id=u.id WHERE p.id=?",[$id]);
      if($p){
        Mailer::kirimUpdateStatus(['nama'=>$p['nama'],'email'=>$p['email']],$p,$cat);
        $tipeNotif=$ns==='disetujui'?'success':($ns==='ditolak'?'danger':'info');
        addNotif($p['user_id'],'Status Permohonan Diperbarui',"Permohonan {$p['nomor']} → ".ucfirst($ns),$tipeNotif,BASE_URL.'/user/permohonan-detail.php?id='.$id);
      }
      logActivity($me['id'],'Update Status Permohonan',"ID:$id → $ns");
      flash('success','Status diperbarui. Email notifikasi dikirim ke pemohon.');
    }
    redirect(BASE_URL.'/admin/permohonan.php');
  }

  if($act==='assign' && $id && $isAdmin){
    $pid=(int)($_POST['petugas_id']??0);
    DB::exec("UPDATE permohonan SET petugas_id=?,status='survei' WHERE id=?",[$pid,$id]);
    flash('success','Petugas berhasil ditugaskan untuk survei lapangan.');
    redirect(BASE_URL.'/admin/permohonan.php');
  }
}

// Filters
$f   =clean($_GET['f']??'');
$q   =clean($_GET['q']??'');
$pg  =max(1,(int)($_GET['pg']??1));
$per =15;

$w='1=1'; $p=[];
if($f){$w.=' AND p.status=?';$p[]=$f;}
if($q){$w.=' AND (p.nomor LIKE ? OR p.nama LIKE ? OR p.nik LIKE ?)';$p=array_merge($p,["%$q%","%$q%","%$q%"]);}

$total=(int)DB::val("SELECT COUNT(*) FROM permohonan p WHERE $w",$p);
$pages=max(1,(int)ceil($total/$per));
$off  =($pg-1)*$per;

$rows=DB::all("SELECT p.*,u.nama un,pt.nama pn FROM permohonan p JOIN users u ON p.user_id=u.id LEFT JOIN users pt ON p.petugas_id=pt.id WHERE $w ORDER BY p.created_at DESC LIMIT $per OFFSET $off",$p);

$sMap=array_column(DB::all("SELECT status,COUNT(*) c FROM permohonan GROUP BY status"),'c','status');
$petugas=DB::all("SELECT id,nama FROM users WHERE role='petugas' AND status='aktif'");
?>

<!-- Filter Pills -->
<div class="filter-pills">
  <?php $tabs=[''=> 'Semua','diajukan'=>'Diajukan','verifikasi'=>'Verifikasi','survei'=>'Survei','penilaian'=>'Penilaian','disetujui'=>'Disetujui','ditolak'=>'Ditolak'];
  foreach($tabs as $s=>$lbl):
    $cnt=$s===''?array_sum($sMap):($sMap[$s]??0);
  ?>
  <a href="?f=<?= $s ?>" class="fp <?= $f===$s?'fp-active':'' ?>">
    <?= $lbl ?><span class="fp-count"><?= $cnt ?></span>
  </a>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-header">
    <div class="card-title">📋 Daftar Permohonan</div>
    <div class="fla gap-2">
      <div class="input-group">
        <span class="ig-icon">🔍</span>
        <input type="text" class="form-control" style="width:200px" placeholder="Cari nomor/nama/NIK…"
               value="<?= h($q) ?>" oninput="liveQ(this.value)">
      </div>
      <?php if($isAdmin): ?>
      <a href="<?= BASE_URL ?>/admin/laporan.php?export=1" class="btn btn-ghost btn-sm">📥 Export</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="tbl-wrap">
    <table class="tbl" id="mainTbl">
      <thead>
        <tr>
          <th>#</th><th>No. Permohonan</th><th>Nama Pemohon</th><th>NIK</th>
          <th>Wilayah</th><th>Skor</th><th>Kategori</th><th>Status</th>
          <th>Petugas</th><th>Tanggal</th><th>Aksi</th>
        </tr>
      </thead>
      <tbody>
      <?php if(empty($rows)): ?>
        <tr><td colspan="11"><div class="empty-state"><div class="es-icon">📭</div><h3>Tidak Ada Data</h3><p>Belum ada permohonan yang sesuai filter.</p></div></td></tr>
      <?php else: foreach($rows as $i=>$r): ?>
      <tr>
        <td class="c-muted fs-xs"><?= $off+$i+1 ?></td>
        <td><a href="<?= BASE_URL ?>/admin/permohonan-detail.php?id=<?= $r['id'] ?>" style="font-weight:800;font-size:12px;color:var(--blue)"><?= h($r['nomor']) ?></a></td>
        <td>
          <div class="fw-6" style="font-size:13.5px"><?= h($r['nama']) ?></div>
          <div class="fs-xs c-muted"><?= $r['jk']==='L'?'Laki-laki':'Perempuan' ?></div>
        </td>
        <td class="mono"><?= h($r['nik']) ?></td>
        <td style="font-size:12.5px;max-width:130px" class="truncate" title="<?= h($r['kelurahan'].', '.$r['kecamatan']) ?>"><?= h($r['kelurahan'].', '.$r['kecamatan']) ?></td>
        <td>
          <?php if($r['total_skor']>0): $s=$r['total_skor']; ?>
          <span style="font-weight:800;color:<?= $s>=80?'var(--green)':($s>=65?'var(--blue-light)':($s>=50?'var(--amber)':'var(--red)')) ?>"><?= number_format($s,1) ?></span>
          <?php else: ?><span class="c-muted">—</span><?php endif; ?>
        </td>
        <td><?= kategoriLabel($r['kategori']) ?></td>
        <td><?= statusBadge($r['status']) ?></td>
        <td style="font-size:12.5px"><?= $r['pn']?h($r['pn']):'<span class="c-muted">—</span>' ?></td>
        <td class="fs-xs c-muted"><?= tgl($r['created_at'],'d/m/Y') ?></td>
        <td>
          <div class="fla gap-2">
            <a href="<?= BASE_URL ?>/admin/permohonan-detail.php?id=<?= $r['id'] ?>" class="btn btn-info btn-sm btn-icon" title="Detail">👁️</a>
            <button class="btn btn-warning btn-sm btn-icon" onclick="openUpdateModal(<?= $r['id'] ?>,'<?= h($r['nomor']) ?>')" title="Update Status">✏️</button>
            <?php if($isAdmin && in_array($r['status'],['diajukan','verifikasi']) && !$r['petugas_id']): ?>
            <button class="btn btn-ghost btn-sm btn-icon" onclick="openAssignModal(<?= $r['id'] ?>,'<?= h($r['nomor']) ?>')" title="Tugaskan Petugas">👷</button>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

  <?php if($pages>1): ?>
  <div style="padding:14px 20px;display:flex;align-items:center;justify-content:space-between">
    <div class="fs-sm c-muted">Tampil <?= $off+1 ?>–<?= min($off+$per,$total) ?> dari <?= $total ?> data</div>
    <div class="pager">
      <?php for($i=max(1,$pg-2);$i<=min($pages,$pg+2);$i++): ?>
      <div class="pager-item <?= $i===$pg?'active':'' ?>"><a href="?f=<?= $f ?>&q=<?= urlencode($q) ?>&pg=<?= $i ?>"><?= $i ?></a></div>
      <?php endfor; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- Modal: Update Status -->
<div class="modal-bg" id="modalUpdate">
  <div class="modal-box">
    <div class="modal-head">
      <div class="modal-title">✏️ Update Status Permohonan</div>
      <button class="modal-close" onclick="closeModal('modalUpdate')">×</button>
    </div>
    <form method="POST" id="frmUpdate">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
        <input type="hidden" name="act" value="update_status">
        <input type="hidden" name="id" id="upId">
        <div style="background:var(--bg);border-radius:var(--r);padding:12px;margin-bottom:16px">
          <div class="fs-xs c-muted">No. Permohonan</div>
          <div class="fw-8" id="upNomor" style="color:var(--blue)">—</div>
        </div>
        <div class="form-group">
          <label class="form-label">Status Baru <span class="req">*</span></label>
          <select name="status" class="form-control" required>
            <option value="">— Pilih Status —</option>
            <option value="verifikasi">🔍 Verifikasi Dokumen</option>
            <option value="survei">🏠 Survei Lapangan</option>
            <option value="penilaian">📊 Proses Penilaian</option>
            <option value="disetujui">✅ Disetujui</option>
            <option value="ditolak">❌ Ditolak / Tidak Lolos</option>
            <option value="selesai">🎉 Selesai (Bantuan Diterima)</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Catatan untuk Pemohon</label>
          <textarea name="catatan" class="form-control" rows="3" placeholder="Tuliskan pesan atau alasan (opsional)…"></textarea>
        </div>
        <div class="alert alert-info"><span>📧</span> Email notifikasi otomatis akan dikirim ke pemohon saat Anda menyimpan.</div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-ghost" onclick="closeModal('modalUpdate')">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Assign Petugas -->
<div class="modal-bg" id="modalAssign">
  <div class="modal-box" style="max-width:440px">
    <div class="modal-head">
      <div class="modal-title">👷 Tugaskan Petugas Survei</div>
      <button class="modal-close" onclick="closeModal('modalAssign')">×</button>
    </div>
    <form method="POST" id="frmAssign">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
        <input type="hidden" name="act" value="assign">
        <input type="hidden" name="id" id="asId">
        <div style="background:var(--bg);border-radius:var(--r);padding:12px;margin-bottom:16px">
          <div class="fs-xs c-muted">No. Permohonan</div>
          <div class="fw-8" id="asNomor" style="color:var(--blue)">—</div>
        </div>
        <div class="form-group">
          <label class="form-label">Pilih Petugas Survei <span class="req">*</span></label>
          <select name="petugas_id" class="form-control" required>
            <option value="">— Pilih Petugas —</option>
            <?php foreach($petugas as $pt): ?>
            <option value="<?= $pt['id'] ?>"><?= h($pt['nama']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="alert alert-warning"><span>⚠️</span> Status permohonan akan otomatis berubah ke "Survei Lapangan".</div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-ghost" onclick="closeModal('modalAssign')">Batal</button>
        <button type="submit" class="btn btn-primary">Tugaskan</button>
      </div>
    </form>
  </div>
</div>

<script>
function openUpdateModal(id,nomor){document.getElementById('upId').value=id;document.getElementById('upNomor').textContent=nomor;openModal('modalUpdate');}
function openAssignModal(id,nomor){document.getElementById('asId').value=id;document.getElementById('asNomor').textContent=nomor;openModal('modalAssign');}
let _qt;function liveQ(v){clearTimeout(_qt);_qt=setTimeout(()=>{location.href='?f=<?= urlencode($f) ?>&q='+encodeURIComponent(v)},550);}
</script>
<?php require_once 'layout-foot.php'; ?>
