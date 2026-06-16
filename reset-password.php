<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reset Password — SIPRTLH</title>
<link rel="stylesheet" href="assets/css/main.css">
<style>body{background:linear-gradient(135deg,#0a1f38,#1a3a5c);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}.box{background:#fff;border-radius:var(--r-xl);max-width:440px;width:100%;box-shadow:var(--shadow-lg);overflow:hidden}.bhead{background:linear-gradient(135deg,var(--navy),var(--blue));padding:24px;text-align:center;color:#fff}.bbody{padding:28px}</style>
</head>
<body>
<?php
require_once 'includes/functions.php';
$tok=clean($_GET['token']??'');
$u=$tok?DB::row("SELECT * FROM users WHERE reset_token=? AND reset_expires>NOW()",[$tok]):null;
$done=false;$err='';
if($_SERVER['REQUEST_METHOD']==='POST'&&verifyCsrf($_POST['_csrf']??'')){
  $t=clean($_POST['token']??'');
  $uu=DB::row("SELECT * FROM users WHERE reset_token=? AND reset_expires>NOW()",[$t]);
  if(!$uu){$err='Link tidak valid atau sudah kadaluarsa.';}
  else{
    $pw=$_POST['new_pw']??'';$cpw=$_POST['conf_pw']??'';
    if(strlen($pw)<8) $err='Password minimal 8 karakter.';
    elseif($pw!==$cpw) $err='Konfirmasi tidak cocok.';
    else{
      DB::exec("UPDATE users SET password=?,reset_token=NULL,reset_expires=NULL WHERE id=?",[password_hash($pw,PASSWORD_BCRYPT,['cost'=>12]),$uu['id']]);
      $done=true;
    }
  }
}
?>
<div class="box">
  <div class="bhead"><div style="font-size:36px;margin-bottom:8px">🔐</div><h1>Reset Password</h1></div>
  <div class="bbody">
    <?php if($done): ?>
    <div class="alert alert-success">✅ Password berhasil diubah! Silakan login dengan password baru.</div>
    <a href="login.php" class="btn btn-primary w-full">Login Sekarang →</a>
    <?php elseif(!$u && !$_POST): ?>
    <div class="alert alert-danger">❌ Link reset tidak valid atau sudah kadaluarsa.</div>
    <a href="forgot-password.php" class="btn btn-ghost w-full">← Minta Link Baru</a>
    <?php else: ?>
    <?php if($err): ?><div class="alert alert-danger">⚠️ <?= h($err) ?></div><?php endif; ?>
    <form method="POST">
      <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
      <input type="hidden" name="token" value="<?= h($tok) ?>">
      <div class="form-group"><label class="form-label">Password Baru <span class="req">*</span></label><input type="password" name="new_pw" class="form-control" required minlength="8" placeholder="Min. 8 karakter"></div>
      <div class="form-group"><label class="form-label">Konfirmasi Password <span class="req">*</span></label><input type="password" name="conf_pw" class="form-control" required placeholder="Ulangi password baru"></div>
      <button type="submit" class="btn btn-primary w-full btn-lg">🔒 Simpan Password Baru</button>
    </form>
    <?php endif; ?>
    <div style="text-align:center;margin-top:14px;font-size:13px"><a href="login.php" style="color:var(--blue)">← Kembali ke Login</a></div>
  </div>
</div>
</body></html>
