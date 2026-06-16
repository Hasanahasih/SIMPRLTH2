<?php
$pageTitle='Log Email'; $pageDesc='Riwayat semua email yang dikirim sistem'; $activeMenu='emaillog';
require_once 'layout-head.php';
if(!$isAdmin) redirect(BASE_URL.'/admin/dashboard.php');

$pg=max(1,(int)($_GET['pg']??1));$per=20;
$f=clean($_GET['f']??'');
$w='1=1';$p=[];
if($f){$w.=' AND status=?';$p[]=$f;}
$total=(int)DB::val("SELECT COUNT(*) FROM email_log WHERE $w",$p);
$pages=max(1,(int)ceil($total/$per));$off=($pg-1)*$per;
$rows=DB::all("SELECT * FROM email_log WHERE $w ORDER BY created_at DESC LIMIT $per OFFSET $off",$p);
$sMap=array_column(DB::all("SELECT status,COUNT(*) c FROM email_log GROUP BY status"),'c','status');
?>
<div class="filter-pills">
  <?php foreach([''=> 'Semua','terkirim'=>'✅ Terkirim','gagal'=>'❌ Gagal','pending'=>'⏳ Pending'] as $s=>$l):
    $cnt=$s===''?array_sum($sMap):($sMap[$s]??0);
  ?>
  <a href="?f=<?= $s ?>" class="fp <?= $f===$s?'fp-active':'' ?>"><?= $l ?><span class="fp-count"><?= $cnt ?></span></a>
  <?php endforeach; ?>
</div>
<div class="card">
  <div class="card-header"><div class="card-title">✉️ Log Email Sistem</div><div class="fs-sm c-muted">Total: <?= $total ?> email</div></div>
  <div class="tbl-wrap">
    <table class="tbl">
      <thead><tr><th>#</th><th>Penerima</th><th>Subjek</th><th>Status</th><th>Waktu Kirim</th><th>Dibuat</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php if(empty($rows)): ?>
      <tr><td colspan="7"><div class="empty-state"><div class="es-icon">✉️</div><h3>Belum ada log email</h3></div></td></tr>
      <?php else: foreach($rows as $i=>$r):
        $sBadge=['terkirim'=>'success','gagal'=>'danger','pending'=>'warning'][$r['status']]??'secondary';
      ?>
      <tr>
        <td class="c-muted fs-xs"><?= $off+$i+1 ?></td>
        <td><div class="fw-6 fs-sm"><?= h($r['to_nama']??'') ?></div><div class="fs-xs c-muted"><?= h($r['to_email']) ?></div></td>
        <td style="font-size:13px;max-width:220px" class="truncate" title="<?= h($r['subjek']) ?>"><?= h($r['subjek']) ?></td>
        <td><span class="badge badge-<?= $sBadge ?>"><?= ucfirst($r['status']) ?></span></td>
        <td class="fs-xs c-muted"><?= $r['sent_at']?tgl($r['sent_at'],'d/m/Y H:i'):'—' ?></td>
        <td class="fs-xs c-muted"><?= tgl($r['created_at'],'d/m/Y H:i') ?></td>
        <td><button class="btn btn-ghost btn-sm" onclick='previewEmail(<?= json_encode(["subj"=>$r['subjek'],"body"=>$r['isi']??""]) ?>)'>👁️ Preview</button></td>
      </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <?php if($pages>1): ?>
  <div style="padding:14px 20px;display:flex;align-items:center;justify-content:space-between">
    <div class="fs-sm c-muted">Tampil <?= $off+1 ?>–<?= min($off+$per,$total) ?> dari <?= $total ?></div>
    <div class="pager"><?php for($i=max(1,$pg-2);$i<=min($pages,$pg+2);$i++): ?><div class="pager-item <?= $i===$pg?'active':'' ?>"><a href="?f=<?= $f ?>&pg=<?= $i ?>"><?= $i ?></a></div><?php endfor; ?></div>
  </div>
  <?php endif; ?>
</div>

<!-- Preview Modal -->
<div class="modal-bg" id="mPreview">
  <div class="modal-box" style="max-width:680px">
    <div class="modal-head"><div class="modal-title" id="prevSubj">Preview Email</div><button class="modal-close" onclick="closeModal('mPreview')">×</button></div>
    <div class="modal-body" style="padding:0"><iframe id="prevFrame" style="width:100%;min-height:500px;border:none" sandbox="allow-same-origin"></iframe></div>
  </div>
</div>
<script>
function previewEmail(d){
  document.getElementById('prevSubj').textContent=d.subj;
  const frame=document.getElementById('prevFrame');
  frame.srcdoc=d.body||'<p style="padding:20px;color:#666">Isi email kosong</p>';
  openModal('mPreview');
}
</script>
<?php require_once 'layout-foot.php'; ?>
