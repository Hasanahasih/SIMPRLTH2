<?php
/**
 * Admin Layout — Header + Sidebar
 * Digunakan di setiap halaman admin/petugas
 *
 * Variabel yang diperlukan sebelum include:
 *   $pageTitle  string  Judul halaman
 *   $activeMenu string  Key menu aktif
 */
require_once dirname(__DIR__).'/includes/functions.php';
roleRequired(['admin','petugas']);
$me = me();
$isAdmin = $me['role'] === 'admin';
$isPetugas = $me['role'] === 'petugas';
$initial = strtoupper(mb_substr($me['nama'],0,1,'UTF-8'));
$unread = unreadNotif($me['id']);

// Hitung badge permohonan pending
$pendingCount = (int)\DB::val("SELECT COUNT(*) FROM permohonan WHERE status IN ('diajukan','verifikasi')");
$surveiCount  = (int)\DB::val("SELECT COUNT(*) FROM permohonan WHERE status='survei' AND petugas_id=?",[$me['id']]);

// Notifikasi dropdown
$notifs = DB::all("SELECT * FROM notifikasi WHERE user_id=? ORDER BY created_at DESC LIMIT 8",[$me['id']]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= h($pageTitle??'Dashboard') ?> — SIPRTLH</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js" defer></script>
<style>
/* Extra admin styles */
.notif-panel{min-width:340px;max-height:420px;overflow-y:auto}
.notif-item{padding:11px 14px;border-bottom:1px solid var(--border);display:flex;gap:10px;cursor:pointer;transition:background .12s;text-decoration:none}
.notif-item:hover{background:var(--bg)}
.notif-item.unread{background:#f0f7ff}
.notif-icon{font-size:20px;flex-shrink:0;margin-top:1px}
.notif-body{flex:1;min-width:0}
.notif-title{font-size:13px;font-weight:700;color:var(--text);truncate:hidden}
.notif-msg{font-size:12px;color:var(--text-3);margin-top:1px;line-height:1.4}
.notif-time{font-size:11px;color:var(--text-4);margin-top:3px}
.notif-dot{width:8px;height:8px;border-radius:50%;background:var(--blue-light);flex-shrink:0;margin-top:5px}
</style>
</head>
<body>
<div class="app-shell">

<!-- ═══════ SIDEBAR ═══════ -->
<aside class="sidebar" id="sidebar">
  <!-- Brand -->
  <div class="sb-brand">
    <a href="<?= BASE_URL ?>/admin/dashboard.php" style="display:flex;align-items:center;gap:12px;text-decoration:none">
      <div class="sb-brand-icon">🏠</div>
      <div class="sb-brand-text">
        <h2>SIPRTLH</h2>
        <span>Panel <?= ucfirst($me['role']) ?></span>
      </div>
    </a>
  </div>

  <!-- User chip -->
  <div class="sb-role-chip">
    <div class="sb-role-avatar"><?= $initial ?></div>
    <div class="sb-role-info">
      <div class="sb-role-name" title="<?= h($me['nama']) ?>"><?= h($me['nama']) ?></div>
      <div class="sb-role-badge"><?= ucfirst($me['role']) ?> · Aktif</div>
    </div>
  </div>

  <!-- Nav -->
  <nav class="sb-nav">
    <div class="sb-section">Menu Utama</div>

    <div class="sb-item">
      <a href="<?= BASE_URL ?>/admin/dashboard.php" class="sb-link <?= ($activeMenu??'')=='dashboard'?'active':'' ?>">
        <span class="sb-icon">📊</span> Dashboard
      </a>
    </div>
    <div class="sb-item">
      <a href="<?= BASE_URL ?>/admin/permohonan.php" class="sb-link <?= ($activeMenu??'')=='permohonan'?'active':'' ?>">
        <span class="sb-icon">📋</span> Permohonan
        <?php if ($pendingCount>0): ?><span class="sb-badge"><?= $pendingCount ?></span><?php endif; ?>
      </a>
    </div>
    <div class="sb-item">
      <a href="<?= BASE_URL ?>/admin/survei.php" class="sb-link <?= ($activeMenu??'')=='survei'?'active':'' ?>">
        <span class="sb-icon">🔍</span> Survei Lapangan
        <?php if ($surveiCount>0 && $isPetugas): ?><span class="sb-badge"><?= $surveiCount ?></span><?php endif; ?>
      </a>
    </div>
    <div class="sb-item">
      <a href="<?= BASE_URL ?>/admin/penilaian.php" class="sb-link <?= ($activeMenu??'')=='penilaian'?'active':'' ?>">
        <span class="sb-icon">⭐</span> Penilaian SAW
      </a>
    </div>

    <?php if ($isAdmin): ?>
    <div class="sb-item">
      <a href="<?= BASE_URL ?>/admin/bantuan.php" class="sb-link <?= ($activeMenu??'')=='bantuan'?'active':'' ?>">
        <span class="sb-icon">🏗️</span> Realisasi Bantuan
      </a>
    </div>
    <div class="sb-item">
      <a href="<?= BASE_URL ?>/admin/periode.php" class="sb-link <?= ($activeMenu??'')=='periode'?'active':'' ?>">
        <span class="sb-icon">📅</span> Periode Penerimaan
      </a>
    </div>

    <div class="sb-section" style="margin-top:8px">Administrasi</div>
    <div class="sb-item">
      <a href="<?= BASE_URL ?>/admin/users.php" class="sb-link <?= ($activeMenu??'')=='users'?'active':'' ?>">
        <span class="sb-icon">👥</span> Manajemen User
      </a>
    </div>
    <div class="sb-item">
      <a href="<?= BASE_URL ?>/admin/kriteria.php" class="sb-link <?= ($activeMenu??'')=='kriteria'?'active':'' ?>">
        <span class="sb-icon">⚙️</span> Kriteria & Bobot
      </a>
    </div>
    <div class="sb-item">
      <a href="<?= BASE_URL ?>/admin/laporan.php" class="sb-link <?= ($activeMenu??'')=='laporan'?'active':'' ?>">
        <span class="sb-icon">📈</span> Laporan & Statistik
      </a>
    </div>
    <div class="sb-item">
      <a href="<?= BASE_URL ?>/admin/email-log.php" class="sb-link <?= ($activeMenu??'')=='emaillog'?'active':'' ?>">
        <span class="sb-icon">✉️</span> Log Email
      </a>
    </div>
    <div class="sb-item">
      <a href="<?= BASE_URL ?>/admin/settings.php" class="sb-link <?= ($activeMenu??'')=='settings'?'active':'' ?>">
        <span class="sb-icon">🔧</span> Pengaturan
      </a>
    </div>
    <?php endif; ?>

    <div class="sb-section" style="margin-top:8px">Akun</div>
    <div class="sb-item">
      <a href="<?= BASE_URL ?>/admin/profil.php" class="sb-link <?= ($activeMenu??'')=='profil'?'active':'' ?>">
        <span class="sb-icon">👤</span> Profil Saya
      </a>
    </div>
  </nav>

  <!-- Footer Logout -->
  <div class="sb-footer">
    <a href="<?= BASE_URL ?>/logout.php" class="sb-logout"
       onclick="return confirm('Yakin ingin keluar dari sistem?')">
      <span>🚪</span> Keluar dari Sistem
    </a>
  </div>
</aside>

<!-- ═══════ MAIN COLUMN ═══════ -->
<div class="main-col">

  <!-- TOPBAR -->
  <div class="topbar">
    <button class="topbar-menu-btn" onclick="toggleSidebar()">☰</button>
    <div class="topbar-title">
      <h1><?= h($pageTitle??'Dashboard') ?></h1>
      <?php if (!empty($pageDesc)): ?><p><?= h($pageDesc) ?></p><?php endif; ?>
    </div>
    <div class="topbar-right">

      <!-- Notifikasi -->
      <div class="dropdown" id="ddNotif">
        <button class="tb-btn" onclick="toggleDD('ddNotif')">
          🔔<?php if ($unread>0): ?><span class="tb-notif-dot"><?= $unread ?></span><?php endif; ?>
        </button>
        <div class="dropdown-panel notif-panel" style="min-width:340px">
          <div style="padding:12px 14px;font-weight:700;font-size:14px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center">
            Notifikasi <?php if ($unread>0): ?><span class="badge badge-danger"><?= $unread ?> baru</span><?php endif; ?>
          </div>
          <?php if (empty($notifs)): ?>
            <div style="padding:30px;text-align:center;color:var(--text-3);font-size:13px">🔕 Tidak ada notifikasi</div>
          <?php else: foreach ($notifs as $n):
            $icons = ['success'=>'✅','warning'=>'⚠️','danger'=>'❌','info'=>'ℹ️'];
          ?>
          <a class="notif-item <?= !$n['is_read']?'unread':'' ?>" href="<?= h($n['url']?:'')?:BASE_URL.'/admin/dashboard.php' ?>"
             onclick="markNotifRead(<?= $n['id'] ?>)">
            <div class="notif-icon"><?= $icons[$n['tipe']]??'ℹ️' ?></div>
            <div class="notif-body">
              <div class="notif-title"><?= h($n['judul']) ?></div>
              <div class="notif-msg"><?= h($n['pesan']) ?></div>
              <div class="notif-time"><?= tgl($n['created_at'],'d/m/Y H:i') ?></div>
            </div>
            <?php if (!$n['is_read']): ?><div class="notif-dot"></div><?php endif; ?>
          </a>
          <?php endforeach; endif; ?>
          <div style="padding:10px 14px;text-align:center;border-top:1px solid var(--border)">
            <button onclick="markAllRead()" style="font-size:12px;font-weight:600;color:var(--blue-light);background:none;border:none;cursor:pointer">✓ Tandai semua dibaca</button>
          </div>
        </div>
      </div>

      <!-- User Menu -->
      <div class="dropdown" id="ddUser">
        <button class="tb-btn" onclick="toggleDD('ddUser')" style="width:auto;padding:0 10px;gap:8px;font-size:13px">
          <span style="width:28px;height:28px;border-radius:50%;background:var(--navy);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:12px;flex-shrink:0"><?= $initial ?></span>
          <span><?= h(explode(' ',$me['nama'])[0]) ?></span>
          <span style="color:var(--text-3)">▾</span>
        </button>
        <div class="dropdown-panel" style="min-width:200px">
          <div style="padding:12px 14px;border-bottom:1px solid var(--border)">
            <div style="font-weight:700;font-size:13px"><?= h($me['nama']) ?></div>
            <div style="font-size:12px;color:var(--text-3)"><?= h($me['email']) ?></div>
          </div>
          <a href="<?= BASE_URL ?>/admin/profil.php" class="dp-item">👤 Profil Saya</a>
          <a href="<?= BASE_URL ?>/admin/profil.php?tab=pw" class="dp-item">🔒 Ganti Password</a>
          <div class="dp-divider"></div>
          <a href="<?= BASE_URL ?>/logout.php" class="dp-item" style="color:var(--red)"
             onclick="return confirm('Yakin logout?')">🚪 Logout</a>
        </div>
      </div>
    </div>
  </div>

  <!-- FLASH MESSAGE -->
  <?php $fl = getFlash(); if ($fl): ?>
  <div style="padding:0 28px;margin-top:14px">
    <div class="alert alert-<?= $fl['type'] ?>">
      <?= ['success'=>'✅','error'=>'❌','warning'=>'⚠️','info'=>'ℹ️'][$fl['type']]??'' ?>
      <?= h($fl['msg']) ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- PAGE BODY -->
  <div class="page-body">
