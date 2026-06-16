<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Login — SIPRTLH</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="assets/css/main.css">
<style>
body{background:linear-gradient(135deg,#0a1f38 0%,#0f2744 40%,#1a3a5c 70%,#1e4d78 100%);min-height:100vh;display:flex;align-items:center;justify-content:center;position:relative;overflow:hidden}
.bg-orbs span{position:fixed;border-radius:50%;background:rgba(41,128,185,.08);animation:orb linear infinite}
.bg-orbs span:nth-child(1){width:320px;height:320px;top:-80px;left:-80px;animation-duration:30s}
.bg-orbs span:nth-child(2){width:240px;height:240px;bottom:-60px;right:-60px;animation-duration:24s}
.bg-orbs span:nth-child(3){width:160px;height:160px;top:40%;left:5%;animation-duration:36s}
@keyframes orb{0%{transform:translate(0,0) rotate(0deg)}50%{transform:translate(30px,-20px) rotate(180deg)}100%{transform:translate(0,0) rotate(360deg)}}
.login-wrap{width:100%;max-width:980px;display:grid;grid-template-columns:1fr 1fr;background:#fff;border-radius:22px;overflow:hidden;box-shadow:0 30px 80px rgba(0,0,0,.35);position:relative;z-index:1;margin:20px}
/* ─ Left Panel ─ */
.login-left{background:linear-gradient(155deg,#0a1f38 0%,#1a3a5c 50%,#2471a3 100%);padding:44px 40px;display:flex;flex-direction:column;position:relative;overflow:hidden}
.login-left::before{content:'';position:absolute;width:300px;height:300px;border-radius:50%;border:60px solid rgba(255,255,255,.04);top:-80px;right:-80px}
.login-left::after{content:'';position:absolute;width:200px;height:200px;border-radius:50%;border:40px solid rgba(255,255,255,.04);bottom:-40px;left:-40px}
.lp-brand{position:relative;z-index:1}
.lp-icon{width:60px;height:60px;background:rgba(255,255,255,.12);border-radius:16px;display:flex;align-items:center;justify-content:center;font-size:28px;margin-bottom:18px;border:1px solid rgba(255,255,255,.14);backdrop-filter:blur(8px)}
.lp-title{font-size:30px;font-weight:800;color:#fff;line-height:1.1;margin-bottom:6px;font-family:'DM Serif Display',Georgia,serif}
.lp-sub{font-size:13px;color:rgba(255,255,255,.6);line-height:1.6;max-width:280px}
.lp-features{margin-top:auto;position:relative;z-index:1}
.lp-feat{display:flex;align-items:flex-start;gap:12px;padding:12px 0;border-bottom:1px solid rgba(255,255,255,.07)}
.lp-feat:last-child{border:none;padding-bottom:0}
.lp-feat-icon{width:38px;height:38px;background:rgba(255,255,255,.1);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0}
.lp-feat-text h4{font-size:13.5px;font-weight:700;color:#fff;margin-bottom:1px}
.lp-feat-text p{font-size:12px;color:rgba(255,255,255,.55)}
.lp-badge{display:inline-flex;align-items:center;gap:5px;background:rgba(46,213,115,.15);border:1px solid rgba(46,213,115,.25);border-radius:99px;padding:5px 12px;color:#4ade80;font-size:11.5px;font-weight:700;margin-bottom:18px}
/* ─ Right Panel ─ */
.login-right{padding:44px 44px}
.lr-head{margin-bottom:28px}
.lr-head h2{font-size:25px;font-weight:800;color:#0f172a;line-height:1.2}
.lr-head p{font-size:13.5px;color:#64748b;margin-top:5px}
.role-tabs{display:flex;background:#f1f5f9;border-radius:10px;padding:4px;gap:4px;margin-bottom:26px}
.role-tab{flex:1;padding:8px;border-radius:7px;font-size:12.5px;font-weight:600;color:#64748b;cursor:pointer;text-align:center;transition:all .2s;border:none;background:none}
.role-tab.active{background:#fff;color:#1a5276;box-shadow:0 1px 6px rgba(0,0,0,.1)}
.input-icon{position:relative}
.input-icon .ico{position:absolute;left:12px;top:50%;transform:translateY(-50%);font-size:15px;pointer-events:none}
.input-icon input{padding-left:38px}
.eye-toggle{position:absolute;right:12px;top:50%;transform:translateY(-50%);cursor:pointer;font-size:15px;color:#94a3b8;padding:2px}
.eye-toggle:hover{color:#64748b}
.login-btn{
  width:100%;background:linear-gradient(135deg,#1a3a5c,#2471a3,#2980b9);
  color:#fff;border:none;padding:12px;border-radius:10px;
  font-size:15px;font-weight:700;cursor:pointer;
  display:flex;align-items:center;justify-content:center;gap:8px;
  transition:all .25s;margin-top:4px;
  font-family:'Instrument Sans',sans-serif;
}
.login-btn:hover{transform:translateY(-1px);box-shadow:0 8px 24px rgba(26,82,118,.32)}
.login-btn:active{transform:none}
.divider-or{text-align:center;position:relative;margin:20px 0}
.divider-or::before{content:'';position:absolute;left:0;right:0;top:50%;height:1px;background:#e2e8f0}
.divider-or span{position:relative;background:#fff;padding:0 12px;font-size:12px;color:#94a3b8}
.register-link{text-align:center;font-size:13px;color:#64748b;margin-top:16px}
.register-link a{color:#1a5276;font-weight:700}
.demo-box{margin-top:22px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:14px 16px}
.demo-box-head{font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.8px;color:#94a3b8;margin-bottom:10px;display:flex;align-items:center;gap:6px}
.demo-row{display:flex;justify-content:space-between;align-items:center;padding:6px 0;border-bottom:1px dashed #e2e8f0;font-size:12.5px}
.demo-row:last-child{border:none;padding-bottom:0}
.demo-role{font-weight:700;color:#1a5276}
.demo-email{color:#64748b;font-family:monospace;font-size:12px}
.demo-fill{font-size:11px;font-weight:700;color:#2980b9;cursor:pointer;padding:2px 8px;border-radius:5px;background:#e0f2fe;border:none;font-family:inherit}
.demo-fill:hover{background:#bae6fd}
.demo-pass{color:#475569;font-size:11px;text-align:center;margin-top:8px;padding-top:6px;border-top:1px solid #e2e8f0}
@media(max-width:720px){.login-wrap{grid-template-columns:1fr;max-width:440px}.login-left{display:none}}
</style>
</head>
<body>
<?php
require_once 'includes/functions.php';
// Redirect kalau sudah login
if (isLogin()) {
    $u = me();
    redirect($u['role'] === 'pemohon' ? BASE_URL.'/user/dashboard.php' : BASE_URL.'/admin/dashboard.php');
}
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['_csrf'] ?? '')) {
        $err = 'Token keamanan tidak valid. Refresh halaman dan coba lagi.';
    } else {
        $email = clean($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';
        if (!$email || !$pass) {
            $err = 'Email dan password wajib diisi.';
        } else {
            $u = doLogin($email, $pass);
            if ($u) {
                redirect($u['role'] === 'pemohon' ? BASE_URL.'/user/dashboard.php' : BASE_URL.'/admin/dashboard.php');
            } else {
                $err = 'Email atau password salah, atau akun Anda tidak aktif.';
            }
        }
    }
}
?>

<div class="bg-orbs"><span></span><span></span><span></span></div>

<div class="login-wrap">
  <!-- LEFT PANEL -->
  <div class="login-left">
    <div class="lp-brand">
      <div class="lp-badge">🟢 Sistem Aktif & Online</div>
      <div class="lp-icon">🏠</div>
      <div class="lp-title">SIPRTLH</div>
      <p class="lp-sub">Sistem Informasi Penerimaan Bantuan Rumah Tidak Layak Huni — Transparan, Terukur, Akuntabel.</p>
    </div>
    <div class="lp-features">
      <div class="lp-feat">
        <div class="lp-feat-icon">📋</div>
        <div class="lp-feat-text">
          <h4>Pendaftaran Online 24/7</h4>
          <p>Ajukan permohonan kapan saja dari mana saja</p>
        </div>
      </div>
      <div class="lp-feat">
        <div class="lp-feat-icon">📊</div>
        <div class="lp-feat-text">
          <h4>Metode SAW Terstandarisasi</h4>
          <p>Penilaian objektif berdasarkan 8 kriteria terbobot</p>
        </div>
      </div>
      <div class="lp-feat">
        <div class="lp-feat-icon">📧</div>
        <div class="lp-feat-text">
          <h4>Notifikasi Email Otomatis</h4>
          <p>Update status realtime langsung ke inbox Anda</p>
        </div>
      </div>
      <div class="lp-feat">
        <div class="lp-feat-icon">🔒</div>
        <div class="lp-feat-text">
          <h4>Keamanan Data Terjamin</h4>
          <p>Enkripsi bcrypt & proteksi CSRF aktif</p>
        </div>
      </div>
    </div>
  </div>

  <!-- RIGHT PANEL -->
  <div class="login-right">
    <div class="lr-head">
      <h2>Selamat Datang 👋</h2>
      <p>Masuk ke akun Anda untuk mengakses sistem SIPRTLH</p>
    </div>

    <?php if ($err): ?>
    <div class="alert alert-danger" style="margin-bottom:18px">
      <span>⚠️</span>
      <span><?= h($err) ?></span>
    </div>
    <?php endif; ?>

    <?php $flash = getFlash(); if ($flash): ?>
    <div class="alert alert-<?= $flash['type'] ?>" style="margin-bottom:18px">
      <?= h($flash['msg']) ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="loginForm" autocomplete="on" novalidate>
      <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">

      <div class="form-group">
        <label class="form-label" for="email">Alamat Email</label>
        <div class="input-icon">
          <span class="ico">✉️</span>
          <input type="email" id="email" name="email" class="form-control"
            placeholder="nama@email.com"
            value="<?= h($_POST['email'] ?? '') ?>"
            autocomplete="email" required>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" style="display:flex;justify-content:space-between;align-items:center">
          <span>Password</span>
          <a href="forgot-password.php" style="font-size:12px;font-weight:600;color:var(--blue-light)">Lupa password?</a>
        </label>
        <div class="input-icon">
          <span class="ico">🔒</span>
          <input type="password" id="pwField" name="password" class="form-control"
            placeholder="Masukkan password Anda"
            autocomplete="current-password" required>
          <span class="eye-toggle" id="eyeToggle" title="Tampilkan/Sembunyikan">👁️</span>
        </div>
      </div>

      <div style="display:flex;align-items:center;gap:8px;margin-bottom:18px">
        <input type="checkbox" id="remember" name="remember" style="width:16px;height:16px;accent-color:var(--blue);cursor:pointer">
        <label for="remember" style="font-size:13px;color:var(--text-3);cursor:pointer;user-select:none">Ingat saya di perangkat ini</label>
      </div>

      <button type="submit" class="login-btn" id="loginBtn">
        <span id="btnLabel">Masuk ke Sistem →</span>
        <span class="spinner" id="btnSpinner" style="display:none"></span>
      </button>
    </form>

    <div class="register-link">
      Belum punya akun? <a href="register.php">Daftar sebagai Pemohon</a>
    </div>

    <!-- Demo Accounts -->
    <div class="demo-box">
      <div class="demo-box-head">🧪 Akun Demo — Semua Password: <code style="background:#e2e8f0;padding:1px 6px;border-radius:4px">Admin@123</code></div>
      <div class="demo-row">
        <span class="demo-role">👑 Admin</span>
        <span class="demo-email">admin@siprtlh.go.id</span>
        <button class="demo-fill" onclick="fillDemo('admin@siprtlh.go.id')">Isi</button>
      </div>
      <div class="demo-row">
        <span class="demo-role">👷 Petugas</span>
        <span class="demo-email">petugas1@siprtlh.go.id</span>
        <button class="demo-fill" onclick="fillDemo('petugas1@siprtlh.go.id')">Isi</button>
      </div>
      <div class="demo-row">
        <span class="demo-role">👤 Pemohon</span>
        <span class="demo-email">ahmad.fauzi@gmail.com</span>
        <button class="demo-fill" onclick="fillDemo('ahmad.fauzi@gmail.com')">Isi</button>
      </div>
    </div>
  </div>
</div>

<script>
// Password toggle
document.getElementById('eyeToggle').addEventListener('click', function() {
  const f = document.getElementById('pwField');
  f.type = f.type === 'password' ? 'text' : 'password';
  this.textContent = f.type === 'password' ? '👁️' : '🙈';
});

// Demo fill
function fillDemo(email) {
  document.getElementById('email').value = email;
  document.getElementById('pwField').value = 'Admin@123';
}

// Submit loading state
document.getElementById('loginForm').addEventListener('submit', function() {
  document.getElementById('btnLabel').textContent = 'Memproses...';
  document.getElementById('btnSpinner').style.display = 'inline-block';
  document.getElementById('loginBtn').disabled = true;
});
</script>
</body>
</html>
