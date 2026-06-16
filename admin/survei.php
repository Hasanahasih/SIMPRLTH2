<?php
// admin/survei.php
$pageTitle='Survei Lapangan'; $activeMenu='survei';
require_once 'layout-head.php';

if($_SERVER['REQUEST_METHOD']==='POST'&&verifyCsrf($_POST['_csrf']??'')){
  $act=clean($_POST['act']??'');
  if($act==='simpan_survei'){
    $pid=(int)$_POST['permohonan_id'];
    $rek=clean($_POST['rekomendasi']??'perlu_kajian');
    $kond=clean($_POST['kondisi_aktual']??'');
    $hasil=clean($_POST['hasil_survei']??'');
    $tgl=clean($_POST['tgl_survei']??date('Y-m-d H:i:s'));
    DB::insert("INSERT INTO survei(permohonan_id,petugas_id,tgl_survei,kondisi_aktual,hasil_survei,rekomendasi) VALUES(?,?,?,?,?,?)",
      [$pid,$me['id'],$tgl,$kond,$hasil,$rek]);
    DB::exec("UPDATE permohonan SET status='penilaian',tgl_survei=? WHERE id=?",[$tgl,$pid]);
    flash('success','Laporan survei berhasil disimpan. Status permohonan diperbarui ke Penilaian.');
    redirect(BASE_URL.'/admin/survei.php');
  }
}

$filter=$me['role']==='petugas'?"AND p.petugas_id={$me['id']}":'';
$rows=DB::all("SELECT p.*,u.nama un,pt.nama ptn FROM permohonan p JOIN users u ON p.user_id=u.id LEFT JOIN users pt ON p.petugas_id=pt.id WHERE p.status IN ('survei') $filter ORDER BY p.created_at ASC");
$done=DB::all("SELECT p.*,u.nama un,s.tgl_survei st,s.rekomendasi sr FROM permohonan p JOIN users u ON p.user_id=u.id JOIN survei s ON s.permohonan_id=p.id WHERE p.status NOT IN ('draft','diajukan','verifikasi','survei') $filter ORDER BY s.tgl_survei DESC LIMIT 20");
?>
<div class="g g-2">
  <!-- Antrian Survei -->
  <div class="card">
    <div class="card-header"><div class="card-title">🔍 Antrian Survei (<?= count($rows) ?>)</div></div>
    <div class="tbl-wrap">
      <table class="tbl">
        <thead><tr><th>No. Permohonan</th><th>Pemohon</th><th>Alamat</th><th>Petugas</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php if(empty($rows)): ?><tr><td colspan="5"><div class="empty-state"><div class="es-icon">✅</div><h3>Tidak ada antrian survei</h3></div></td></tr>
        <?php else: foreach($rows as $r): ?>
        <tr>
          <td><a href="<?= BASE_URL ?>/admin/permohonan-detail.php?id=<?= $r['id'] ?>" style="font-weight:700;font-size:12px;color:var(--blue)"><?= h($r['nomor']) ?></a></td>
          <td class="fw-6 fs-sm"><?= h($r['nama']) ?></td>
          <td style="font-size:12px;max-width:150px" class="truncate"><?= h($r['kelurahan'].', '.$r['kecamatan']) ?></td>
          <td class="fs-sm"><?= h($r['ptn']??'—') ?></td>
          <td><button class="btn btn-primary btn-sm" onclick="openSurveiModal(<?= $r['id'] ?>,'<?= h($r['nomor']) ?>','<?= h($r['nama']) ?>')">📝 Isi Laporan</button></td>
        </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
  <!-- Riwayat Survei -->
  <div class="card">
    <div class="card-header"><div class="card-title">📋 Riwayat Survei Selesai</div></div>
    <div class="tbl-wrap">
      <table class="tbl">
        <thead><tr><th>No. Permohonan</th><th>Pemohon</th><th>Tgl. Survei</th><th>Rekomendasi</th></tr></thead>
        <tbody>
        <?php if(empty($done)): ?><tr><td colspan="4"><div class="empty-state" style="padding:24px"><div class="es-icon">📋</div><h3>Belum ada riwayat</h3></div></td></tr>
        <?php else: foreach($done as $r):
          $rekBadge=['layak'=>'success','tidak_layak'=>'danger','perlu_kajian'=>'warning'][$r['sr']]??'secondary';
          $rekLabel=['layak'=>'✅ Layak','tidak_layak'=>'❌ Tidak Layak','perlu_kajian'=>'⚠️ Perlu Kajian'][$r['sr']]??'—';
        ?>
        <tr>
          <td><a href="<?= BASE_URL ?>/admin/permohonan-detail.php?id=<?= $r['id'] ?>" style="font-weight:700;font-size:12px;color:var(--blue)"><?= h($r['nomor']) ?></a></td>
          <td class="fw-6 fs-sm"><?= h($r['nama']) ?></td>
          <td class="fs-xs c-muted"><?= tgl($r['st'],'d/m/Y') ?></td>
          <td><span class="badge badge-<?= $rekBadge ?>"><?= $rekLabel ?></span></td>
        </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Modal Laporan Survei -->
<div class="modal-bg" id="mSurvei">
  <div class="modal-box" style="max-width:560px">
    <div class="modal-head"><div class="modal-title">📝 Laporan Survei Lapangan</div><button class="modal-close" onclick="closeModal('mSurvei')">×</button></div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= csrfToken() ?>"><input type="hidden" name="act" value="simpan_survei"><input type="hidden" name="permohonan_id" id="svPid">
        <div style="background:var(--bg);border-radius:var(--r);padding:12px;margin-bottom:16px">
          <div class="fs-xs c-muted">Permohonan</div><div class="fw-8" id="svNomor" style="color:var(--blue)">—</div>
          <div class="fs-sm" id="svNama" style="color:var(--text-3)">—</div>
        </div>
        <div class="form-group"><label class="form-label">Tanggal & Waktu Survei <span class="req">*</span></label><input type="datetime-local" name="tgl_survei" class="form-control" value="<?= date('Y-m-d\TH:i') ?>" required></div>
        <div class="form-group"><label class="form-label">Kondisi Aktual Rumah <span class="req">*</span></label><textarea name="kondisi_aktual" class="form-control" rows="3" required placeholder="Deskripsikan kondisi fisik rumah secara detail…"></textarea></div>
        <div class="form-group"><label class="form-label">Kesimpulan & Temuan</label><textarea name="hasil_survei" class="form-control" rows="3" placeholder="Ringkasan hasil survei dan temuan penting…"></textarea></div>
        <div class="form-group"><label class="form-label">Rekomendasi <span class="req">*</span></label>
          <select name="rekomendasi" class="form-control" required>
            <option value="layak">✅ Layak Mendapat Bantuan</option>
            <option value="perlu_kajian" selected>⚠️ Perlu Kajian Lebih Lanjut</option>
            <option value="tidak_layak">❌ Tidak Layak</option>
          </select>
        </div>
      </div>
      <div class="modal-foot"><button type="button" class="btn btn-ghost" onclick="closeModal('mSurvei')">Batal</button><button type="submit" class="btn btn-primary">💾 Simpan Laporan</button></div>
    </form>
  </div>
</div>
<script>function openSurveiModal(id,nomor,nama){document.getElementById('svPid').value=id;document.getElementById('svNomor').textContent=nomor;document.getElementById('svNama').textContent=nama;openModal('mSurvei');}</script>
<?php require_once 'layout-foot.php'; ?>
