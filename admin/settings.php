<?php
// admin/settings.php
$pageTitle='Pengaturan Sistem'; $activeMenu='settings';
require_once 'layout-head.php';
if(!$isAdmin) redirect(BASE_URL.'/admin/dashboard.php');

if($_SERVER['REQUEST_METHOD']==='POST'&&verifyCsrf($_POST['_csrf']??'')){
  foreach($_POST as $k=>$v){
    if($k==='_csrf') continue;
    DB::exec("UPDATE pengaturan SET nilai=? WHERE kunci=?",[clean((string)$v),$k]);
  }
  flash('success','Pengaturan berhasil disimpan.');
  redirect(BASE_URL.'/admin/settings.php');
}
$settings=array_column(DB::all("SELECT kunci,nilai,label,grup FROM pengaturan ORDER BY grup,id"),'nilai','kunci');
$labels  =array_column(DB::all("SELECT kunci,label FROM pengaturan"),'label','kunci');
$grups   =DB::all("SELECT DISTINCT grup FROM pengaturan ORDER BY grup");
$allRows =DB::all("SELECT * FROM pengaturan ORDER BY grup,id");
$byGrup  =[];foreach($allRows as $r) $byGrup[$r['grup']][]=$r;
$grupLabels=['umum'=>'⚙️ Umum','email'=>'📧 Email/SMTP','penilaian'=>'📊 Penilaian'];
?>
<form method="POST">
<input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
<div class="page-header">
  <div class="ph-left"><h1>🔧 Pengaturan Sistem</h1><p>Konfigurasi email SMTP, nama instansi, dan parameter penilaian</p></div>
  <div class="ph-right"><button type="submit" class="btn btn-primary">💾 Simpan Semua Pengaturan</button></div>
</div>
<?php foreach($byGrup as $grup=>$items): ?>
<div class="card mb-3">
  <div class="card-header"><div class="card-title"><?= $grupLabels[$grup]??ucfirst($grup) ?></div></div>
  <div class="card-body">
    <div class="form-row form-row-2">
    <?php foreach($items as $s): $isPass=strpos($s['kunci'],'pass')!==false; ?>
    <div class="form-group <?= in_array($s['kunci'],['alamat_instansi'])?'col-2':'' ?>">
      <label class="form-label"><?= h($s['label']??$s['kunci']) ?></label>
      <?php if($isPass): ?>
      <input type="password" name="<?= h($s['kunci']) ?>" class="form-control" value="<?= h($s['nilai']??'') ?>" placeholder="••••••••">
      <?php elseif(strpos($s['kunci'],'alamat')!==false): ?>
      <textarea name="<?= h($s['kunci']) ?>" class="form-control" rows="2"><?= h($s['nilai']??'') ?></textarea>
      <?php else: ?>
      <input type="text" name="<?= h($s['kunci']) ?>" class="form-control" value="<?= h($s['nilai']??'') ?>">
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
    </div>
  </div>
</div>
<?php endforeach; ?>
<!-- Test Email -->
<div class="card mb-3">
  <div class="card-header"><div class="card-title">🧪 Uji Koneksi Email</div></div>
  <div class="card-body">
    <div class="alert alert-info"><span>ℹ️</span> Setelah menyimpan konfigurasi SMTP, kirim email uji untuk memastikan pengaturan berjalan dengan benar.</div>
    <div class="fla gap-3">
      <input type="text" id="testEmail" class="form-control" style="max-width:300px" placeholder="Alamat email tujuan uji" value="<?= h($me['email']) ?>">
      <button type="button" class="btn btn-info" onclick="sendTestEmail()">📧 Kirim Email Uji</button>
      <span id="testResult"></span>
    </div>
  </div>
</div>
</form>
<script>
async function sendTestEmail(){
  const email=document.getElementById('testEmail').value;
  const res=document.getElementById('testResult');
  res.textContent='⏳ Mengirim…';
  try{
    const r=await fetch('<?= BASE_URL ?>/api/test-email.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'email='+encodeURIComponent(email)+'&_csrf=<?= csrfToken() ?>'});
    const d=await r.json();
    res.innerHTML=d.ok?'<span style="color:var(--green)">✅ Email berhasil dikirim!</span>':'<span style="color:var(--red)">❌ Gagal: '+d.msg+'</span>';
  }catch(e){res.innerHTML='<span style="color:var(--red)">❌ Error: '+e.message+'</span>';}
}
</script>
<?php require_once 'layout-foot.php'; ?>
