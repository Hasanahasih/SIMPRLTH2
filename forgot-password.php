<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Lupa Password — SIPRTLH</title>
<link rel="stylesheet" href="assets/css/main.css">
<style>body{background:linear-gradient(135deg,#0a1f38,#1a3a5c);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}.box{background:#fff;border-radius:var(--r-xl);max-width:440px;width:100%;box-shadow:var(--shadow-lg);overflow:hidden}.bhead{background:linear-gradient(135deg,var(--navy),var(--blue));padding:24px;text-align:center;color:#fff}.bhead h1{font-size:20px;font-weight:800}.bbody{padding:28px}</style>
</head>
<body>
<?php
require_once 'includes/functions.php';
require_once 'includes/mailer.php';
$msg='';$err='';
if($_SERVER['REQUEST_METHOD']==='POST'&&verifyCsrf($_POST['_csrf']??'')){
  $email=clean($_POST['email']??'');
  $u=DB::row("SELECT * FROM users WHERE email=? AND status='aktif'",[$email]);
  if($u){
    $tok=bin2hex(random_bytes(32));
    DB::exec("UPDATE users SET reset_token=?,reset_expires=DATE_ADD(NOW(),INTERVAL 1 HOUR) WHERE id=?",[$tok,$u['id']]);
    Mailer::kirimResetPassword($u,$tok);
    $msg='Link reset password telah dikirim ke email Anda. Cek inbox (dan folder spam).';
  } else {
    $msg='Jika email terdaftar, Anda akan menerima link reset password.';
  }
}
?>
<div class="box">
  <div class="bhead"><div style="font-size:36px;margin-bottom:8px">🔐</div><h1>Lupa Password?</h1><p style="font-size:13px;opacity:.75;margin-top:4px">Masukkan email Anda untuk reset password</p></div>
  <div class="bbody">
    <?php if($msg): ?><div class="alert alert-success">✅ <?= h($msg) ?></div><?php else: ?>
    <form method="POST">
      <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
      <div class="form-group"><label class="form-label">Alamat Email <span class="req">*</span></label><input type="email" name="email" class="form-control" required placeholder="email@domain.com" autofocus></div>
      <button type="submit" class="btn btn-primary w-full btn-lg">📧 Kirim Link Reset</button>
    </form>
    <?php endif; ?>
    <div style="text-align:center;margin-top:14px;font-size:13px"><a href="login.php" style="color:var(--blue)">← Kembali ke Login</a></div>
  </div>
</div>
</body></html>
