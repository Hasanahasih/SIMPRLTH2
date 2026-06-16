<?php
$pageTitle='Profil Saya'; $activeMenu='profil';
require_once 'layout-head.php';

if($_SERVER['REQUEST_METHOD']==='POST'&&verifyCsrf($_POST['_csrf']??'')){
  $tab=clean($_POST['tab']??'profil');
  if($tab==='profil'){
    $nama=clean($_POST['nama']??''); $hp=clean($_POST['no_hp']??''); $alamat=clean($_POST['alamat']??'');
    DB::exec("UPDATE users SET nama=?,no_hp=?,alamat=? WHERE id=?",[$nama,$hp,$alamat,$me['id']]);
    flash('success','Profil berhasil diperbarui.');
  }
  if($tab==='password'){
    $old=$_POST['old_pw']??''; $new=$_POST['new_pw']??''; $conf=$_POST['conf_pw']??'';
    if(!password_verify($old,$me['password'])) flash('error','Password lama tidak sesuai.');
    elseif(strlen($new)<8) flash('error','Password baru minimal 8 karakter.');
    elseif($new!==$conf) flash('error','Konfirmasi password tidak cocok.');
    else{DB::exec("UPDATE users SET password=? WHERE id=?",[password_hash($new,PASSWORD_BCRYPT,['cost'=>12]),$me['id']]);flash('success','Password berhasil diubah.');}
  }
  redirect(BASE_URL.'/admin/profil.php');
}
$me=me(); // refresh
$tab=$_GET['tab']??'profil';
$initial=strtoupper(mb_substr($me['nama'],0,1,'UTF-8'));
?>
<div class="g g-1-2">
  <!-- Left: Avatar Card -->
  <div class="card" style="padding:28px;text-align:center;height:fit-content">
    <div style="width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,var(--navy),var(--blue-light));color:#fff;display:flex;align-items:center;justify-content:center;font-size:32px;font-weight:900;margin:0 auto 14px"><?= $initial ?></div>
    <div class="fw-8" style="font-size:17px"><?= h($me['nama']) ?></div>
    <div class="c-muted fs-sm mt-1"><?= h($me['email']) ?></div>
    <div class="mt-2"><?= statusBadge($me['status']) ?> <span class="badge badge-info ms-1"><?= ucfirst($me['role']) ?></span></div>
    <div class="divider"></div>
    <?php $stats=['Permohonan Ditangani','Email Terkirim','Aktivitas Log']; ?>
    <?php if($me['role']!=='pemohon'): ?>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;text-align:center">
      <?php
      $c1=(int)DB::val("SELECT COUNT(*) FROM permohonan WHERE petugas_id=?",[$me['id']]);
      $c2=(int)DB::val("SELECT COUNT(*) FROM email_log");
      $c3=(int)DB::val("SELECT COUNT(*) FROM activity_log WHERE user_id=?",[$me['id']]);
      foreach([['Survei Ditangani',$c1],['Log Aktivitas',$c3]] as [$l,$v]):
      ?>
      <div style="padding:12px;background:var(--bg);border-radius:var(--r)">
        <div class="fw-8" style="font-size:20px;color:var(--blue)"><?= $v ?></div>
        <div class="fs-xs c-muted"><?= $l ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="fs-xs c-muted mt-3">Login terakhir: <?= $me['last_login']?tgl($me['last_login'],'d/m/Y H:i'):'—' ?></div>
  </div>

  <!-- Right: Tabs -->
  <div>
    <!-- Tab Nav -->
    <div style="display:flex;gap:0;border-bottom:2px solid var(--border);margin-bottom:18px">
      <?php foreach(['profil'=>'👤 Edit Profil','password'=>'🔒 Ganti Password'] as $k=>$l): ?>
      <a href="?tab=<?= $k ?>" style="padding:10px 18px;font-weight:700;font-size:13.5px;color:<?= $tab===$k?'var(--blue)':'var(--text-3)' ?>;border-bottom:<?= $tab===$k?'2px solid var(--blue)':'' ?>;margin-bottom:-2px;text-decoration:none"><?= $l ?></a>
      <?php endforeach; ?>
    </div>

    <?php if($tab==='profil'): ?>
    <div class="card">
      <div class="card-header"><div class="card-title">👤 Edit Informasi Profil</div></div>
      <form method="POST">
        <div class="card-body">
          <input type="hidden" name="_csrf" value="<?= csrfToken() ?>"><input type="hidden" name="tab" value="profil">
          <div class="form-group"><label class="form-label">NIK</label><input type="text" class="form-control" value="<?= h($me['nik']) ?>" disabled></div>
          <div class="form-group"><label class="form-label">Nama Lengkap <span class="req">*</span></label><input type="text" name="nama" class="form-control" value="<?= h($me['nama']) ?>" required></div>
          <div class="form-group"><label class="form-label">Email</label><input type="email" class="form-control" value="<?= h($me['email']) ?>" disabled></div>
          <div class="form-group"><label class="form-label">No. HP</label><input type="tel" name="no_hp" class="form-control" value="<?= h($me['no_hp']??'') ?>" placeholder="08xx-xxxx-xxxx"></div>
          <div class="form-group"><label class="form-label">Alamat</label><textarea name="alamat" class="form-control" rows="3"><?= h($me['alamat']??'') ?></textarea></div>
        </div>
        <div style="padding:14px 22px;border-top:1px solid var(--border)"><button type="submit" class="btn btn-primary">💾 Simpan Perubahan</button></div>
      </form>
    </div>
    <?php else: ?>
    <div class="card">
      <div class="card-header"><div class="card-title">🔒 Ganti Password</div></div>
      <form method="POST">
        <div class="card-body">
          <input type="hidden" name="_csrf" value="<?= csrfToken() ?>"><input type="hidden" name="tab" value="password">
          <div class="alert alert-info"><span>💡</span> Gunakan password minimal 8 karakter dengan kombinasi huruf besar, kecil, angka, dan simbol.</div>
          <div class="form-group"><label class="form-label">Password Saat Ini <span class="req">*</span></label><input type="password" name="old_pw" class="form-control" required placeholder="Masukkan password lama"></div>
          <div class="form-group"><label class="form-label">Password Baru <span class="req">*</span></label><input type="password" name="new_pw" class="form-control" required minlength="8" placeholder="Min. 8 karakter"></div>
          <div class="form-group"><label class="form-label">Konfirmasi Password Baru <span class="req">*</span></label><input type="password" name="conf_pw" class="form-control" required placeholder="Ulangi password baru"></div>
        </div>
        <div style="padding:14px 22px;border-top:1px solid var(--border)"><button type="submit" class="btn btn-primary">🔒 Ubah Password</button></div>
      </form>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php require_once 'layout-foot.php'; ?>
