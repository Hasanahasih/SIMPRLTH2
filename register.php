<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Daftar Akun — SIPRTLH</title>
<link rel="stylesheet" href="assets/css/main.css">
<style>
body{background:linear-gradient(135deg,#0a1f38,#1a3a5c,#2471a3);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}
.reg-card{background:#fff;border-radius:var(--r-xl);width:100%;max-width:520px;box-shadow:var(--shadow-lg);overflow:hidden}
.reg-head{background:linear-gradient(135deg,var(--navy),var(--blue));padding:24px 28px;color:#fff;text-align:center}
.reg-head h1{font-size:22px;font-weight:800}
.reg-head p{font-size:13px;opacity:.75;margin-top:4px}
.reg-body{padding:28px}
</style>
</head>
<body>
<?php
require_once 'includes/functions.php';
require_once 'includes/mailer.php';
if(isLogin()) redirect(BASE_URL.'/user/dashboard.php');
$err='';$success='';
if($_SERVER['REQUEST_METHOD']==='POST'&&verifyCsrf($_POST['_csrf']??'')){
  $nik=clean($_POST['nik']??'');$nama=clean($_POST['nama']??'');$email=clean($_POST['email']??'');
  $hp=clean($_POST['no_hp']??'');$pw=$_POST['password']??'';$cpw=$_POST['confirm_password']??'';
  if(strlen($nik)!==16) $err='NIK harus 16 digit.';
  elseif(!$nama) $err='Nama lengkap wajib diisi.';
  elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)) $err='Format email tidak valid.';
  elseif(strlen($pw)<8) $err='Password minimal 8 karakter.';
  elseif($pw!==$cpw) $err='Konfirmasi password tidak cocok.';
  elseif(DB::val("SELECT id FROM users WHERE email=?",[$email])) $err='Email sudah terdaftar.';
  elseif(DB::val("SELECT id FROM users WHERE nik=?",[$nik])) $err='NIK sudah terdaftar.';
  else{
    $hash=password_hash($pw,PASSWORD_BCRYPT,['cost'=>12]);
    DB::insert("INSERT INTO users(nik,nama,email,password,role,no_hp,status,email_verified) VALUES(?,?,?,?,'pemohon',?,'aktif',1)",[$nik,$nama,$email,$hash,$hp]);
    Mailer::kirimRegistrasi(['nama'=>$nama,'email'=>$email,'role'=>'pemohon'],$pw);
    $success='Akun berhasil dibuat! Email konfirmasi telah dikirim. Silakan login.';
  }
}
?>
<div class="reg-card">
  <div class="reg-head">
    <div style="font-size:36px;margin-bottom:8px">🏠</div>
    <h1>Daftar Akun SIPRTLH</h1>
    <p>Buat akun untuk mengajukan permohonan bantuan RTLH</p>
  </div>
  <div class="reg-body">
    <?php if($err): ?><div class="alert alert-danger">⚠️ <?= h($err) ?></div><?php endif; ?>
    <?php if($success): ?><div class="alert alert-success">✅ <?= h($success) ?> <a href="login.php" class="fw-7">Login →</a></div><?php else: ?>
    <form method="POST" novalidate>
      <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
      <div class="form-row form-row-2">
        <div class="form-group col-2"><label class="form-label">NIK (16 digit) <span class="req">*</span></label><input type="text" name="nik" class="form-control" required maxlength="16" pattern="\d{16}" placeholder="3275…" value="<?= h($_POST['nik']??'') ?>"></div>
        <div class="form-group col-2"><label class="form-label">Nama Lengkap <span class="req">*</span></label><input type="text" name="nama" class="form-control" required value="<?= h($_POST['nama']??'') ?>"></div>
        <div class="form-group col-2"><label class="form-label">Email <span class="req">*</span></label><input type="email" name="email" class="form-control" required value="<?= h($_POST['email']??'') ?>"></div>
        <div class="form-group col-2"><label class="form-label">No. HP/WhatsApp</label><input type="tel" name="no_hp" class="form-control" value="<?= h($_POST['no_hp']??'') ?>" placeholder="08xx-xxxx-xxxx"></div>
        <div class="form-group"><label class="form-label">Password <span class="req">*</span></label><input type="password" name="password" class="form-control" required minlength="8" placeholder="Min. 8 karakter"></div>
        <div class="form-group"><label class="form-label">Konfirmasi Password <span class="req">*</span></label><input type="password" name="confirm_password" class="form-control" required placeholder="Ulangi password"></div>
      </div>
      <button type="submit" class="btn btn-primary w-full btn-lg mt-2" style="background:linear-gradient(135deg,var(--navy),var(--blue))">🏠 Buat Akun & Daftar</button>
    </form>
    <?php endif; ?>
    <div style="text-align:center;margin-top:16px;font-size:13px;color:var(--text-3)">Sudah punya akun? <a href="login.php" class="fw-7">Login di sini</a></div>
  </div>
</div>
</body></html>
