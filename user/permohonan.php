<?php
// user/permohonan.php
$pageTitle='Permohonan Saya'; $activeMenu='permohonan';
require_once 'layout-head.php';

$rows=DB::all("SELECT p.*,pr.nama pern FROM permohonan p LEFT JOIN periode pr ON p.periode_id=pr.id WHERE p.user_id=? ORDER BY p.created_at DESC",[$me['id']]);
?>
<div class="page-header">
  <div class="ph-left"><h1>📋 Riwayat Permohonan Saya</h1><p>Total <?= count($rows) ?> permohonan</p></div>
  <div class="ph-right"><a href="<?= BASE_URL ?>/user/ajukan.php" class="btn btn-primary">➕ Ajukan Baru</a></div>
</div>

<?php if(empty($rows)): ?>
<div class="card"><div class="empty-state"><div class="es-icon">📭</div><h3>Belum ada permohonan</h3><p>Anda belum pernah mengajukan permohonan bantuan RTLH.</p><a href="<?= BASE_URL ?>/user/ajukan.php" class="btn btn-primary mt-3" style="display:inline-flex">➕ Ajukan Sekarang</a></div></div>
<?php else: ?>
<div style="display:flex;flex-direction:column;gap:14px">
<?php foreach($rows as $p):
  $sl=getStatusLabel($p['status']??'draft');
  $statusColor=['draft'=>'secondary','diajukan'=>'primary','verifikasi'=>'info','survei'=>'warning','penilaian'=>'warning','disetujui'=>'success','ditolak'=>'danger','selesai'=>'dark'][$p['status']]??'secondary';
?>
<div class="card" style="transition:all .2s" onmouseover="this.style.boxShadow='var(--shadow)'" onmouseout="this.style.boxShadow=''">
  <div style="padding:18px 22px">
    <div class="flac mb-2">
      <div>
        <a href="<?= BASE_URL ?>/user/permohonan-detail.php?id=<?= $p['id'] ?>" style="font-size:16px;font-weight:800;color:var(--navy);text-decoration:none"><?= h($p['nomor']) ?></a>
        <span style="margin-left:10px"><?= statusBadge($p['status']) ?></span>
        <?php if($p['kategori']): ?><span style="margin-left:6px"><?= kategoriLabel($p['kategori']) ?></span><?php endif; ?>
      </div>
      <a href="<?= BASE_URL ?>/user/permohonan-detail.php?id=<?= $p['id'] ?>" class="btn btn-ghost btn-sm">Lihat Detail →</a>
    </div>
    <div class="g g-4" style="font-size:13px">
      <div><div class="fs-xs c-muted fw-6">Periode</div><div><?= h($p['pern']??'—') ?></div></div>
      <div><div class="fs-xs c-muted fw-6">Tanggal Ajuan</div><div><?= tgl($p['created_at'],'d/m/Y') ?></div></div>
      <div><div class="fs-xs c-muted fw-6">Skor SAW</div><div class="fw-8" style="color:var(--blue)"><?= $p['total_skor']>0?number_format($p['total_skor'],1).'%':'—' ?></div></div>
      <div><div class="fs-xs c-muted fw-6">Lokasi</div><div><?= h(($p['kelurahan']??'').' '.($p['kecamatan']??'')) ?></div></div>
    </div>
    <!-- Status Progress Bar -->
    <?php
    $steps=['draft','diajukan','verifikasi','survei','penilaian','disetujui','selesai'];
    $cur=array_search($p['status'],$steps);$cur=$cur===false?0:$cur;
    if($p['status']!=='ditolak'):
    ?>
    <div class="mt-3" style="display:flex;gap:4px;align-items:center">
      <?php foreach($steps as $i=>$s):
        $done=$i<$cur; $curr=$i===$cur;
      ?>
      <div style="flex:1;height:4px;border-radius:2px;background:<?= $done?'var(--green)':($curr?'var(--blue-light)':'var(--border)') ?>;transition:width .3s"></div>
      <?php endforeach; ?>
    </div>
    <div class="fs-xs c-muted mt-1">Tahap <?= $cur+1 ?>/<?= count($steps) ?> · <?= ucfirst(str_replace('_',' ',$p['status'])) ?></div>
    <?php endif; ?>
  </div>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<?php require_once 'layout-foot.php'; ?>
