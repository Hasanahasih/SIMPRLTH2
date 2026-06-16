<?php
/**
 * SIPRTLH - Konfigurasi Sistem
 * Sistem Informasi Penerimaan Bantuan Rumah Tidak Layak Huni
 */

// ── Path & URL ────────────────────────────────────────────
define('BASE_PATH', dirname(__DIR__));
define('BASE_URL',  'http://localhost/rtlh_system');   // ← Sesuaikan dengan URL server Anda

// ── Database ──────────────────────────────────────────────
define('DB_HOST',    'localhost');
define('DB_NAME',    'siprtlh');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');

// ── Session ───────────────────────────────────────────────
define('SESSION_NAME',     'SIPRTLH_SESS');
define('SESSION_LIFETIME', 7200);   // 2 jam

// ── Email SMTP (Update dengan kredensial Anda) ────────────
define('SMTP_HOST',      'smtp.gmail.com');
define('SMTP_PORT',      587);
define('SMTP_USER',      'your-email@gmail.com');
define('SMTP_PASS',      'your-app-password');
define('SMTP_FROM',      'noreply@siprtlh.go.id');
define('SMTP_FROM_NAME', 'SIPRTLH System');
define('SMTP_SECURE',    'tls');

// ── Upload ────────────────────────────────────────────────
define('UPLOAD_DIR',      BASE_PATH . '/assets/uploads/');
define('UPLOAD_URL',      BASE_URL  . '/assets/uploads/');
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024);   // 5 MB
define('ALLOWED_EXT',     ['jpg','jpeg','png','pdf']);

// ── Scoring Threshold ─────────────────────────────────────
define('SKOR_SANGAT_PRIORITAS',  80);
define('SKOR_PRIORITAS',         65);
define('SKOR_DIPERTIMBANGKAN',   50);

// ── Timezone ──────────────────────────────────────────────
date_default_timezone_set('Asia/Jakarta');

// ── Error Reporting (dev: E_ALL | prod: 0) ────────────────
error_reporting(E_ALL);
ini_set('display_errors', 1);
