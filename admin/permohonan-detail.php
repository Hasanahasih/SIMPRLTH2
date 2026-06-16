<?php
$pageTitle='Detail Permohonan'; $activeMenu='permohonan';
require_once 'layout-head.php';
require_once BASE_PATH.'/includes/mailer.php';

$id=(int)($_GET['id']??0);
$p=DB::row("SELECT p.*,u.nama un,u.email ue,pt.nama ptn FROM permohonan p JOIN users u ON p.user_id=u.id LEFT JOIN users pt ON p.petugas_id=pt.id WHERE p.id=?",[$id]);
if(!$p){flash('error','Permohonan tidak ditemukan.');redirect(BASE_URL.'/admin/permohonan.php');}

$penilaian=DB::all("SELECT n.*,k.kode,k.nama kn,k.bobot FROM penilaian n JOIN kriteria k ON n.kriteria_id=k.id WHERE n.permohonan_id=? ORDER BY k.urutan",[$id]);
$survei=DB::row("SELECT s.*,u.nama pn FROM survei s JOIN users u ON s.petugas_id=u.id WHERE s.permohonan_id=? ORDER BY s.id DESC LIMIT 1",[$id]);
$bantuan=DB::row("SELECT * FROM bantuan WHERE permohonan_id=?",[$id]);
$pageDesc=h($p['nomor']).' · '.ucfirst($p['status']);

$statuses=[
  'draft'=>0,'diajukan'=>1,'verifikasi'=>2,'survei'=>3,'penilaian'=>4,'disetujui'=>5,'selesai'=>6
];
$curStep=$statuses[$p['status']]??($p['status']==='ditolak'?-1:0);
?>

<div class="page-header">
  <div class="ph-left">
    <h1><?= h($p['nomor']) ?></h1>
    <p>Diajukan <?= tgl($p['created_at']) ?> · <?= statusBadge($p['status']) ?> <?= kategoriLabel($p['kategori']) ?></p>
  </div>
  <div class="ph-right">
    <a href="permohonan.php" class="btn btn-ghost btn-sm">← Kembali</a>
    <button class="btn btn-warning btn-sm" onclick="openModal('modalStatus')">✏️ Update Status</button>
  </div>
</div>

<!-- Status Pipeline -->
<?php if($p['status']!=='ditolak'): ?>
<div class="card mb-3">
  <div class="card-body" style="padding:18px 22px">
    <div class="stepper">
      <?php
      $steps=[['Draft','📝'],['Diajukan','📤'],['Verifikasi','🔍'],['Survei','🏠'],['Penilaian','📊'],['Disetujui','✅'],['Selesai','🎉']];
      foreach($steps as $i=>[$lbl,$ico]):
        $cls=$i<$curStep?'done':($i===$curStep?'active':'');
      ?>
      <div class="step-item <?= $cls ?>">
        <div class="step-circle"><?= $i<$curStep?'✓':$ico ?></div>
        <div class="step-label"><?= $lbl ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php else: ?>
<div class="alert alert-danger mb-3"><span>❌</span><div><strong>Permohonan Ditolak</strong><?php if($p['alasan_tolak']): ?> — <?= h($p['alasan_tolak']) ?><?php endif; ?></div></div>
<?php endif; ?>

<div class="g g-2">
  <!-- LEFT COLUMN -->
  <div style="display:flex;flex-direction:column;gap:18px">

    <!-- Data Pribadi -->
    <div class="card">
      <div class="card-header"><div class="card-title">👤 Data Pemohon</div></div>
      <div class="card-body">
        <?php function row2($l,$v){echo "<div style='display:flex;padding:7px 0;border-bottom:1px solid var(--border);font-size:13.5px'><div style='width:170px;flex-shrink:0;color:var(--text-3);font-weight:600'>$l</div><div style='font-weight:500'>$v</div></div>";}
        row2('NIK','<span class="mono">'.h($p['nik']).'</span>');
        row2('Nama Lengkap',h($p['nama']));
        row2('Tempat/Tgl Lahir',h($p['tempat_lahir']).' / '.tgl($p['tgl_lahir']));
        row2('Jenis Kelamin',$p['jk']==='L'?'Laki-laki':'Perempuan');
        row2('Status Kawin',ucwords(str_replace('_',' ',$p['status_kawin'])));
        row2('Pekerjaan',h($p['pekerjaan']??'—'));
        row2('Penghasilan/Bulan',rp($p['penghasilan']));
        row2('Jml. Tanggungan',$p['tanggungan'].' orang');
        row2('No. HP',h($p['no_hp']??'—'));
        row2('Email',h($p['email']??'—'));
        ?>
        <div style="display:flex;padding:7px 0;font-size:13.5px">
          <div style="width:170px;flex-shrink:0;color:var(--text-3);font-weight:600">Alamat Lengkap</div>
          <div><?= h($p['jalan']) ?>, RT <?= h($p['rt']??'—') ?>/RW <?= h($p['rw']??'—') ?>,<br><?= h($p['kelurahan']??'') ?>, <?= h($p['kecamatan']??'') ?>,<br><?= h($p['kabupaten']??'') ?>, <?= h($p['provinsi']??'') ?> <?= h($p['kode_pos']??'') ?></div>
        </div>
      </div>
    </div>

    <!-- Kondisi Bangunan -->
    <div class="card">
      <div class="card-header"><div class="card-title">🏠 Kondisi Bangunan</div></div>
      <div class="card-body">
        <?php
        $kondisiMap=[0=>'<span class="badge badge-danger">Rusak Berat</span>',1=>'<span class="badge badge-warning">Rusak Ringan</span>',2=>'<span class="badge badge-success">Baik</span>'];
        row2('Luas Bangunan',($p['luas_bangunan']??'—').' m²');
        row2('Luas Tanah',($p['luas_tanah']??'—').' m²');
        row2('Status Kepemilikan',ucfirst($p['status_tanah']??'—'));
        row2('Tahun Dibangun',$p['tahun_bangun']??'—');
        row2('Kondisi Atap',$kondisiMap[$p['kondisi_atap']]??'—');
        row2('Kondisi Dinding',$kondisiMap[$p['kondisi_dinding']]??'—');
        row2('Kondisi Lantai',$kondisiMap[$p['kondisi_lantai']]??'—');
        row2('Akses Air Bersih',$p['ada_air_bersih']?'<span class="badge badge-success">✅ Ada</span>':'<span class="badge badge-danger">❌ Tidak Ada</span>');
        row2('Akses Sanitasi/MCK',$p['ada_sanitasi']?'<span class="badge badge-success">✅ Ada</span>':'<span class="badge badge-danger">❌ Tidak Ada</span>');
        row2('Akses Listrik',$p['ada_listrik']?'<span class="badge badge-success">✅ Ada</span>':'<span class="badge badge-danger">❌ Tidak Ada</span>');
        ?>
      </div>
    </div>

    <!-- Hasil Survei -->
    <?php if($survei): ?>
    <div class="card">
      <div class="card-header"><div class="card-title">🔍 Laporan Survei Lapangan</div></div>
      <div class="card-body">
        <?php
        row2('Petugas Survei',h($survei['pn']));
        row2('Tanggal Survei',tgl($survei['tgl_survei'],'d/m/Y H:i'));
        $rekLabel=['layak'=>'<span class="badge badge-success">✅ Layak</span>','tidak_layak'=>'<span class="badge badge-danger">❌ Tidak Layak</span>','perlu_kajian'=>'<span class="badge badge-warning">⚠️ Perlu Kajian</span>'][$survei['rekomendasi']]??'—';
        row2('Rekomendasi',$rekLabel);
        ?>
        <?php if($survei['kondisi_aktual']): ?>
        <div style="margin-top:10px;padding:12px;background:var(--bg);border-radius:var(--r);font-size:13px">
          <div class="fw-6 mb-1">Kondisi Aktual:</div>
          <?= nl2br(h($survei['kondisi_aktual'])) ?>
        </div>
        <?php endif; ?>
        <?php if($survei['hasil_survei']): ?>
        <div style="margin-top:10px;padding:12px;background:var(--bg);border-radius:var(--r);font-size:13px">
          <div class="fw-6 mb-1">Kesimpulan Survei:</div>
          <?= nl2br(h($survei['hasil_survei'])) ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <!-- RIGHT COLUMN -->
  <div style="display:flex;flex-direction:column;gap:18px">

    <!-- Skor SAW -->
    <div class="card">
      <div class="card-header"><div class="card-title">📊 Hasil Penilaian SAW</div></div>
      <div class="card-body">
        <?php if($p['total_skor']>0): $s=$p['total_skor']; ?>
        <div style="text-align:center;margin-bottom:18px">
          <div class="score-ring <?= $s>=80?'good':($s>=50?'mid':'bad') ?>" style="margin:0 auto 10px">
            <div class="score-num" style="color:<?= $s>=80?'var(--green)':($s>=50?'var(--amber)':'var(--red)') ?>"><?= number_format($s,1) ?></div>
            <div class="score-max">/100</div>
          </div>
          <div><?= kategoriLabel($p['kategori']) ?></div>
          <?php if($p['peringkat']): ?><div class="mt-1"><span class="badge badge-secondary">Peringkat #<?= $p['peringkat'] ?></span></div><?php endif; ?>
        </div>
        <?php if($penilaian): ?>
        <table class="tbl" style="font-size:12.5px">
          <thead><tr><th>Kriteria</th><th>Bobot</th><th>Nilai Mentah</th><th>Terbobot</th></tr></thead>
          <tbody>
          <?php foreach($penilaian as $n): ?>
          <tr>
            <td><span class="fw-7" style="color:var(--blue)"><?= h($n['kode']) ?></span> <?= h($n['kn']) ?></td>
            <td class="tc"><?= $n['bobot'] ?>%</td>
            <td class="tc"><?= number_format((float)$n['nilai_mentah'],4) ?></td>
            <td class="tc fw-7"><?= number_format((float)$n['nilai_terbobot'],4) ?></td>
          </tr>
          <?php endforeach; ?>
          <tr style="background:#f0f7ff">
            <td colspan="3" class="tr fw-8">TOTAL SKOR SAW</td>
            <td class="tc fw-8" style="color:var(--blue)"><?= number_format($s,4) ?></td>
          </tr>
          </tbody>
        </table>
        <?php endif; ?>
        <form method="POST" action="penilaian.php" style="margin-top:12px">
          <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
          <input type="hidden" name="act" value="hitung_satu">
          <input type="hidden" name="id" value="<?= $id ?>">
          <button type="submit" class="btn btn-info btn-sm w-full">🔄 Hitung Ulang Skor</button>
        </form>
        <?php else: ?>
        <div class="empty-state" style="padding:24px">
          <div class="es-icon">📊</div>
          <h3>Belum Dinilai</h3>
          <p>Permohonan belum melewati proses penilaian SAW.</p>
          <form method="POST" action="penilaian.php" style="margin-top:12px">
            <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
            <input type="hidden" name="act" value="hitung_satu">
            <input type="hidden" name="id" value="<?= $id ?>">
            <button type="submit" class="btn btn-primary btn-sm">⭐ Hitung Sekarang</button>
          </form>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Info Tracking -->
    <div class="card">
      <div class="card-header"><div class="card-title">📌 Informasi Tracking</div></div>
      <div class="card-body">
        <?php
        row2('Petugas Survei',$p['ptn']?h($p['ptn']):'<span class="c-muted">Belum ditugaskan</span>');
        row2('Tgl. Pengajuan',tgl($p['created_at'],'d/m/Y H:i'));
        if($p['tgl_survei']) row2('Tgl. Survei',tgl($p['tgl_survei'],'d/m/Y H:i'));
        if($p['tgl_keputusan']) row2('Tgl. Keputusan',tgl($p['tgl_keputusan'],'d/m/Y H:i'));
        if($p['catatan_admin']) row2('Catatan Admin','<em>'.h($p['catatan_admin']).'</em>');
        ?>
      </div>
    </div>

    <!-- Bantuan -->
    <?php if($bantuan): ?>
    <div class="card">
      <div class="card-header"><div class="card-title">🏗️ Realisasi Bantuan</div></div>
      <div class="card-body">
        <?php
        $jenisMap=['ringan'=>'Rehab Ringan','sedang'=>'Rehab Sedang','berat'=>'Rehab Berat','baru'=>'Pembangunan Baru'];
        row2('Jenis Bantuan',$jenisMap[$bantuan['jenis']]??ucfirst($bantuan['jenis']));
        row2('Nilai Bantuan',rp($bantuan['nilai']));
        row2('Status',statusBadge($bantuan['status']));
        if($bantuan['kontraktor']) row2('Kontraktor',h($bantuan['kontraktor']));
        if($bantuan['tgl_mulai']) row2('Tgl. Mulai',tgl($bantuan['tgl_mulai']));
        if($bantuan['tgl_selesai']) row2('Tgl. Selesai',tgl($bantuan['tgl_selesai']));
        ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Dokumen -->
    <div class="card">
      <div class="card-header"><div class="card-title">📎 Dokumen Pendukung</div></div>
      <div class="card-body">
        <?php
        $docs=['dok_ktp'=>'KTP','dok_kk'=>'Kartu Keluarga','dok_foto_depan'=>'Foto Depan Rumah','dok_foto_dalam'=>'Foto Dalam Rumah','dok_foto_belakang'=>'Foto Belakang','dok_sertifikat'=>'Sertifikat Tanah','dok_sktm'=>'SKTM'];
        foreach($docs as $field=>$label):
          $val=$p[$field];
        ?>
        <div class="fla" style="justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border);font-size:13px">
          <span class="c-muted fw-6"><?= $label ?></span>
          <?php if($val): ?>
          <a href="<?= UPLOAD_URL.h($val) ?>" target="_blank" class="btn btn-ghost btn-xs">📄 Lihat</a>
          <?php else: ?><span class="badge badge-secondary">Belum upload</span><?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<!-- Modal Update Status -->
<div class="modal-bg" id="modalStatus">
  <div class="modal-box">
    <div class="modal-head"><div class="modal-title">✏️ Update Status Permohonan</div><button class="modal-close" onclick="closeModal('modalStatus')">×</button></div>
    <form method="POST" action="permohonan.php">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
        <input type="hidden" name="act" value="update_status">
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="form-group">
          <label class="form-label">Status Baru <span class="req">*</span></label>
          <select name="status" class="form-control" required>
            <option value="">— Pilih —</option>
            <option value="verifikasi" <?= $p['status']==='verifikasi'?'selected':'' ?>>🔍 Verifikasi</option>
            <option value="survei" <?= $p['status']==='survei'?'selected':'' ?>>🏠 Survei Lapangan</option>
            <option value="penilaian" <?= $p['status']==='penilaian'?'selected':'' ?>>📊 Penilaian</option>
            <option value="disetujui" <?= $p['status']==='disetujui'?'selected':'' ?>>✅ Disetujui</option>
            <option value="ditolak" <?= $p['status']==='ditolak'?'selected':'' ?>>❌ Ditolak</option>
            <option value="selesai" <?= $p['status']==='selesai'?'selected':'' ?>>🎉 Selesai</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Catatan</label>
          <textarea name="catatan" class="form-control" rows="3" placeholder="Pesan untuk pemohon (opsional)…"><?= h($p['catatan_admin']??'') ?></textarea>
        </div>
        <div class="alert alert-info"><span>📧</span> Email notifikasi otomatis dikirim ke <?= h($p['ue']) ?></div>
      </div>
      <div class="modal-foot">
        <button type="button" class="btn btn-ghost" onclick="closeModal('modalStatus')">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan & Kirim Notifikasi</button>
      </div>
    </form>
  </div>
</div>
<?php require_once 'layout-foot.php'; ?>
