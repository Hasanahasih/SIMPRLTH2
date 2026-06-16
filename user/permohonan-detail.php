<?php
$pageTitle='Detail Permohonan'; $activeMenu='permohonan';
require_once 'layout-head.php';

$id=(int)($_GET['id']??0);
$p=DB::row("SELECT p.*,pr.nama pern,pt.nama ptn FROM permohonan p LEFT JOIN periode pr ON p.periode_id=pr.id LEFT JOIN users pt ON p.petugas_id=pt.id WHERE p.id=? AND p.user_id=?",[$id,$me['id']]);
if(!$p){flash('error','Permohonan tidak ditemukan.');redirect(BASE_URL.'/user/permohonan.php');}

$penilaian=DB::all("SELECT n.*,k.kode,k.nama kn,k.bobot FROM penilaian n JOIN kriteria k ON n.kriteria_id=k.id WHERE n.permohonan_id=? ORDER BY k.urutan",[$id]);
$survei=DB::row("SELECT * FROM survei WHERE permohonan_id=? ORDER BY id DESC LIMIT 1",[$id]);
$bantuan=DB::row("SELECT * FROM bantuan WHERE permohonan_id=?",[$id]);

// Mark notif as read
DB::exec("UPDATE notifikasi SET is_read=1 WHERE user_id=? AND url LIKE ?",[$me['id'],"%permohonan-detail.php?id=$id%"]);

$steps=['draft','diajukan','verifikasi','survei','penilaian','disetujui','selesai'];
$curStep=array_search($p['status'],$steps); $curStep=$curStep===false?0:$curStep;
?>

<div class="page-header">
  <div class="ph-left">
    <h1><?= h($p['nomor']) ?></h1>
    <p><?= statusBadge($p['status']) ?> <?= kategoriLabel($p['kategori']) ?> · Diajukan <?= tgl($p['created_at']) ?></p>
  </div>
  <div class="ph-right"><a href="<?= BASE_URL ?>/user/permohonan.php" class="btn btn-ghost btn-sm">← Kembali</a></div>
</div>

<!-- Progress -->
<?php if($p['status']==='disetujui'): ?>
<div class="alert alert-success mb-3" style="font-size:15px">🎉 <strong>Selamat!</strong> Permohonan Anda telah <strong>DISETUJUI</strong>. Tim kami akan segera menghubungi Anda untuk proses realisasi bantuan.</div>
<?php elseif($p['status']==='ditolak'): ?>
<div class="alert alert-danger mb-3">❌ <strong>Permohonan Tidak Disetujui.</strong><?php if($p['catatan_admin']): ?> Alasan: <?= h($p['catatan_admin']) ?><?php endif; ?> Anda dapat mendaftar kembali pada periode berikutnya.</div>
<?php else: ?>
<div class="card mb-3"><div class="card-body" style="padding:18px">
  <div class="fs-xs c-muted fw-6 mb-2">PROGRESS STATUS</div>
  <div class="stepper" style="margin-bottom:0">
    <?php foreach($steps as $i=>[$s]):
      $cls=$i<$curStep?'done':($i===$curStep?'active':'');
      $icons=['draft'=>'📝','diajukan'=>'📤','verifikasi'=>'🔍','survei'=>'🏠','penilaian'=>'📊','disetujui'=>'✅','selesai'=>'🎉'];
    ?>
    <div class="step-item <?= $cls ?>">
      <div class="step-circle"><?= $i<$curStep?'✓':($icons[$s]??($i+1)) ?></div>
      <div class="step-label"><?= ucfirst(str_replace('_',' ',$s)) ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</div></div>
<?php endif; ?>

<div class="g g-2">
  <div style="display:flex;flex-direction:column;gap:18px">
    <!-- Info Permohonan -->
    <div class="card">
      <div class="card-header"><div class="card-title">📋 Informasi Permohonan</div></div>
      <div class="card-body">
        <?php function urow($l,$v){echo "<div style='display:flex;padding:8px 0;border-bottom:1px solid var(--border);font-size:13.5px'><div style='width:160px;flex-shrink:0;font-weight:600;color:var(--text-3)'>$l</div><div>$v</div></div>";}
        urow('No. Permohonan','<span class="fw-8 mono">'.h($p['nomor']).'</span>');
        urow('Periode',h($p['pern']??'—'));
        urow('Status',statusBadge($p['status']));
        urow('Kategori',kategoriLabel($p['kategori']));
        if($p['total_skor']>0) urow('Skor SAW','<span class="fw-8" style="font-size:16px;color:var(--blue)">'.number_format($p['total_skor'],2).'</span> / 100');
        if($p['peringkat']) urow('Peringkat','<span class="badge badge-secondary">#'.$p['peringkat'].'</span>');
        urow('Petugas Survei',$p['ptn']?h($p['ptn']):'<span class="c-muted">Belum ditugaskan</span>');
        urow('Diajukan',tgl($p['created_at'],'d/m/Y H:i'));
        if($p['tgl_keputusan']) urow('Tgl. Keputusan',tgl($p['tgl_keputusan'],'d/m/Y H:i'));
        if($p['catatan_admin']): ?>
        <div style="margin-top:12px;padding:12px;background:#fef9c3;border-radius:var(--r);border-left:3px solid var(--amber)">
          <div class="fs-xs fw-7 mb-1" style="color:var(--amber)">📌 CATATAN DARI TIM</div>
          <div style="font-size:13.5px"><?= nl2br(h($p['catatan_admin'])) ?></div>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Kondisi Bangunan -->
    <div class="card">
      <div class="card-header"><div class="card-title">🏠 Kondisi Bangunan</div></div>
      <div class="card-body">
        <?php
        $km=[0=>'<span class="badge badge-danger">Rusak Berat</span>',1=>'<span class="badge badge-warning">Rusak Ringan</span>',2=>'<span class="badge badge-success">Baik</span>'];
        urow('Luas Bangunan',($p['luas_bangunan']??'—').' m²');
        urow('Luas Tanah',($p['luas_tanah']??'—').' m²');
        urow('Kepemilikan Tanah',ucfirst($p['status_tanah']??'—'));
        urow('Kondisi Atap',$km[$p['kondisi_atap']]??'—');
        urow('Kondisi Dinding',$km[$p['kondisi_dinding']]??'—');
        urow('Kondisi Lantai',$km[$p['kondisi_lantai']]??'—');
        urow('Akses Air Bersih',$p['ada_air_bersih']?'<span class="badge badge-success">✅ Ada</span>':'<span class="badge badge-danger">❌ Tidak</span>');
        urow('Akses Sanitasi',$p['ada_sanitasi']?'<span class="badge badge-success">✅ Ada</span>':'<span class="badge badge-danger">❌ Tidak</span>');
        urow('Akses Listrik',$p['ada_listrik']?'<span class="badge badge-success">✅ Ada</span>':'<span class="badge badge-danger">❌ Tidak</span>');
        ?>
      </div>
    </div>
  </div>

  <div style="display:flex;flex-direction:column;gap:18px">
    <!-- Skor -->
    <?php if(!empty($penilaian)): ?>
    <div class="card">
      <div class="card-header"><div class="card-title">📊 Detail Penilaian SAW</div></div>
      <div class="card-body">
        <div style="text-align:center;margin-bottom:16px">
          <?php $s=$p['total_skor']; ?>
          <div class="score-ring <?= $s>=80?'good':($s>=50?'mid':'bad') ?>" style="margin:0 auto 8px">
            <div class="score-num" style="color:<?= $s>=80?'var(--green)':($s>=50?'var(--amber)':'var(--red)') ?>"><?= number_format($s,1) ?></div>
            <div class="score-max">/100</div>
          </div>
          <?= kategoriLabel($p['kategori']) ?>
        </div>
        <table class="tbl" style="font-size:12px">
          <thead><tr><th>Kriteria</th><th style="text-align:right">Bobot</th><th style="text-align:right">Nilai Terbobot</th></tr></thead>
          <tbody>
          <?php foreach($penilaian as $n): ?>
          <tr>
            <td><span class="fw-7" style="color:var(--blue)"><?= h($n['kode']) ?></span> <span style="font-size:12px"><?= h($n['kn']) ?></span></td>
            <td style="text-align:right"><?= $n['bobot'] ?>%</td>
            <td style="text-align:right;font-weight:700"><?= number_format((float)$n['nilai_terbobot'],4) ?></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

    <!-- Survei -->
    <?php if($survei): ?>
    <div class="card">
      <div class="card-header"><div class="card-title">🔍 Hasil Survei Lapangan</div></div>
      <div class="card-body">
        <?php
        $rekLabel=['layak'=>'<span class="badge badge-success">✅ Layak</span>','tidak_layak'=>'<span class="badge badge-danger">❌ Tidak Layak</span>','perlu_kajian'=>'<span class="badge badge-warning">⚠️ Perlu Kajian</span>'][$survei['rekomendasi']]??'—';
        urow('Tanggal Survei',tgl($survei['tgl_survei'],'d/m/Y'));
        urow('Rekomendasi',$rekLabel);
        if($survei['hasil_survei']): ?>
        <div style="margin-top:12px;padding:12px;background:var(--bg);border-radius:var(--r);font-size:13px"><?= nl2br(h($survei['hasil_survei'])) ?></div>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Bantuan -->
    <?php if($bantuan): ?>
    <div class="card" style="border-left:4px solid var(--green)">
      <div class="card-header"><div class="card-title">🏗️ Realisasi Bantuan</div></div>
      <div class="card-body">
        <?php
        $jMap=['ringan'=>'Rehab Ringan','sedang'=>'Rehab Sedang','berat'=>'Rehab Berat','baru'=>'Bangun Baru'];
        urow('Jenis',$jMap[$bantuan['jenis']]??'—');
        urow('Nilai Bantuan','<span class="fw-8" style="color:var(--green)">'.rp($bantuan['nilai']).'</span>');
        urow('Status',statusBadge($bantuan['status']));
        if($bantuan['kontraktor']) urow('Kontraktor',h($bantuan['kontraktor']));
        if($bantuan['tgl_mulai']) urow('Tgl. Mulai',tgl($bantuan['tgl_mulai']));
        if($bantuan['tgl_selesai']) urow('Tgl. Selesai',tgl($bantuan['tgl_selesai']));
        ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- Dokumen -->
    <div class="card">
      <div class="card-header"><div class="card-title">📎 Dokumen Terupload</div></div>
      <div class="card-body">
        <?php $docs=['dok_ktp'=>'KTP','dok_kk'=>'Kartu Keluarga','dok_foto_depan'=>'Foto Depan','dok_foto_dalam'=>'Foto Dalam','dok_foto_belakang'=>'Foto Belakang','dok_sertifikat'=>'Sertifikat Tanah','dok_sktm'=>'SKTM'];
        foreach($docs as $f=>$l): ?>
        <div class="fla" style="justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border);font-size:13px">
          <span class="fw-6 c-muted"><?= $l ?></span>
          <?php if($p[$f]): ?><a href="<?= UPLOAD_URL.h($p[$f]) ?>" target="_blank" class="btn btn-info btn-xs">📄 Lihat</a>
          <?php else: ?><span class="badge badge-secondary">Belum upload</span><?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php require_once 'layout-foot.php'; ?>
