<?php
/**
 * User Layout — Header + Navbar
 * Digunakan di setiap halaman user/pemohon
 */
require_once dirname(__DIR__).'/includes/functions.php';
roleRequired(['pemohon']);
$me = me();
$initial = strtoupper(mb_substr($me['nama'],0,1,'UTF-8'));
$unread = unreadNotif($me['id']);
$myPermohonan = (int)DB::val("SELECT COUNT(*) FROM permohonan WHERE user_id=?",[$me['id']]);
$myDisetujui  = (int)DB::val("SELECT COUNT(*) FROM permohonan WHERE user_id=? AND status='disetujui'",[$me['id']]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= h($pageTitle??'Dashboard') ?> — SIPRTLH</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
<style>
.user-topbar{background:var(--navy);padding:0 28px;height:56px;display:flex;align-items:center;gap:16px;position:sticky;top:0;z-index:900}
.ut-brand{display:flex;align-items:center;gap:10px;text-decoration:none}
.ut-brand span{font-size:20px}
.ut-brand h1{font-size:17px;font-weight:800;color:#fff}
.ut-nav{flex:1;display:flex;align-items:center;gap:4px}
.ut-link{display:flex;align-items:center;gap:6px;padding:7px 13px;border-radius:var(--r-sm);color:rgba(255,255,255,.6);font-size:13px;font-weight:600;text-decoration:none;transition:all .2s}
.ut-link:hover{background:rgba(255,255,255,.1);color:#fff}
.ut-link.active{background:rgba(255,255,255,.15);color:#fff}
.ut-actions{display:flex;align-items:center;gap:6px}
.ut-btn{width:34px;height:34px;border-radius:8px;border:1px solid rgba(255,255,255,.15);background:rgba(255,255,255,.08);display:flex;align-items:center;justify-content:center;cursor:pointer;color:rgba(255,255,255,.7);font-size:15px;position:relative;transition:all .2s}
.ut-btn:hover{background:rgba(255,255,255,.15);color:#fff}
.ut-notif-dot{position:absolute;top:-3px;right:-3px;background:var(--red);color:#fff;font-size:9px;font-weight:800;min-width:16px;height:16px;border-radius:99px;display:flex;align-items:center;justify-content:center;border:2px solid var(--navy);padding:0 3px}
.user-hero{background:linear-gradient(135deg,var(--navy),var(--blue));padding:28px;color:#fff}
.user-hero h2{font-size:22px;font-weight:800;margin-bottom:4px}
.user-hero p{font-size:13.5px;opacity:.75}
.user-content{max-width:1100px;margin:0 auto;padding:24px 28px}
.notif-dropdown-panel{position:absolute;right:0;top:calc(100% + 10px);background:#fff;border:1px solid var(--border);border-radius:var(--r-lg);box-shadow:var(--shadow-lg);min-width:320px;max-height:380px;overflow-y:auto;z-index:1000;opacity:0;visibility:hidden;transform:translateY(-8px) scale(.97);transition:all .2s var(--ease)}
.dropdown.open .notif-dropdown-panel{opacity:1;visibility:visible;transform:none}
</style>
</head>
<body style="background:var(--bg)">

<!-- TOP NAVBAR -->
<nav class="user-topbar">
  <a href="<?= BASE_URL ?>/user/dashboard.php" class="ut-brand">
    <span>🏠</span><h1>SIPRTLH</h1>
  </a>
  <div class="ut-nav">
    <a href="<?= BASE_URL ?>/user/dashboard.php" class="ut-link <?= ($activeMenu??'')==='dashboard'?'active':'' ?>">📊 Dashboard</a>
    <a href="<?= BASE_URL ?>/user/permohonan.php" class="ut-link <?= ($activeMenu??'')==='permohonan'?'active':'' ?>">📋 Permohonan Saya</a>
    <a href="<?= BASE_URL ?>/user/ajukan.php" class="ut-link <?= ($activeMenu??'')==='ajukan'?'active':'' ?>">➕ Ajukan Baru</a>
    <a href="<?= BASE_URL ?>/user/profil.php" class="ut-link <?= ($activeMenu??'')==='profil'?'active':'' ?>">👤 Profil</a>
  </div>
  <div class="ut-actions">
    <!-- Notifikasi -->
    <div class="dropdown" id="ddNotifUser" style="position:relative">
      <button class="ut-btn" onclick="toggleDD('ddNotifUser')">
        🔔<?php if($unread>0): ?><span class="ut-notif-dot"><?= $unread ?></span><?php endif; ?>
      </button>
      <div class="notif-dropdown-panel">
        <div style="padding:12px 14px;font-weight:700;font-size:14px;border-bottom:1px solid var(--border)">
          Notifikasi <?php if($unread>0): ?><span class="badge badge-danger"><?= $unread ?></span><?php endif; ?>
        </div>
        <?php
        $notifs=DB::all("SELECT * FROM notifikasi WHERE user_id=? ORDER BY created_at DESC LIMIT 8",[$me['id']]);
        $nicons=['success'=>'✅','warning'=>'⚠️','danger'=>'❌','info'=>'ℹ️'];
        if(empty($notifs)): ?>
        <div style="padding:24px;text-align:center;color:var(--text-3);font-size:13px">🔕 Tidak ada notifikasi</div>
        <?php else: foreach($notifs as $n): ?>
        <a href="<?= h($n['url']?:BASE_URL.'/user/dashboard.php') ?>" onclick="markRead(<?= $n['id'] ?>)"
           style="display:flex;gap:10px;padding:11px 14px;border-bottom:1px solid var(--border);background:<?= !$n['is_read']?'#f0f7ff':'transparent' ?>;text-decoration:none">
          <span style="font-size:18px"><?= $nicons[$n['tipe']]??'ℹ️' ?></span>
          <div>
            <div style="font-size:13px;font-weight:700;color:var(--text)"><?= h($n['judul']) ?></div>
            <div style="font-size:12px;color:var(--text-3)"><?= h($n['pesan']) ?></div>
            <div style="font-size:11px;color:var(--text-4);margin-top:2px"><?= tgl($n['created_at'],'d/m/Y H:i') ?></div>
          </div>
        </a>
        <?php endforeach; endif; ?>
      </div>
    </div>
    <!-- User -->
    <div class="dropdown" id="ddUserMenu" style="position:relative">
      <button class="ut-btn" onclick="toggleDD('ddUserMenu')" style="width:auto;padding:0 10px;gap:6px;font-size:12.5px">
        <span style="width:26px;height:26px;border-radius:50%;background:rgba(255,255,255,.2);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:900;font-size:12px"><?= $initial ?></span>
        <span style="color:rgba(255,255,255,.85)"><?= h(explode(' ',$me['nama'])[0]) ?></span>
      </button>
      <div class="dropdown-panel" style="min-width:190px">
        <div style="padding:10px 14px;border-bottom:1px solid var(--border)">
          <div style="font-weight:700;font-size:13px"><?= h($me['nama']) ?></div>
          <div style="font-size:11.5px;color:var(--text-3)"><?= h($me['email']) ?></div>
        </div>
        <a href="<?= BASE_URL ?>/user/profil.php" class="dp-item">👤 Profil Saya</a>
        <div class="dp-divider"></div>
        <a href="<?= BASE_URL ?>/logout.php" class="dp-item" style="color:var(--red)" onclick="return confirm('Yakin logout?')">🚪 Logout</a>
      </div>
    </div>
  </div>
</nav>

<?php $fl=getFlash(); if($fl): ?>
<div style="padding:10px 28px;background:var(--bg)">
  <div class="alert alert-<?= $fl['type'] ?>"><?= ['success'=>'✅','error'=>'❌','warning'=>'⚠️','info'=>'ℹ️'][$fl['type']]??'' ?> <?= h($fl['msg']) ?></div>
</div>
<?php endif; ?>

<div class="user-content">
