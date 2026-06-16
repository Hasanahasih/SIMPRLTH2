<?php
require_once __DIR__ . '/db.php';

// ═══════════════════════════════════════════════════════════════
// SESSION
// ═══════════════════════════════════════════════════════════════
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
    session_set_cookie_params(['lifetime' => SESSION_LIFETIME, 'path' => '/', 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
}

// ═══════════════════════════════════════════════════════════════
// AUTH
// ═══════════════════════════════════════════════════════════════
function isLogin(): bool {
    return !empty($_SESSION['uid']);
}

function me(): ?array {
    if (!isLogin()) return null;
    static $cache = null;
    if ($cache && $cache['id'] == $_SESSION['uid']) return $cache;
    $cache = DB::row('SELECT * FROM users WHERE id=? AND status="aktif"', [$_SESSION['uid']]);
    return $cache;
}

function loginRequired(string $redirect = ''): void {
    if (!isLogin()) {
        $url = $redirect ?: BASE_URL . '/login.php';
        header("Location: $url"); exit;
    }
}

function roleRequired(array $roles): void {
    loginRequired();
    $u = me();
    if (!$u || !in_array($u['role'], $roles)) {
        header('Location: ' . BASE_URL . '/403.php'); exit;
    }
}

function doLogin(string $email, string $pass): array|false {
    $u = DB::row('SELECT * FROM users WHERE email=?', [$email]);
    if (!$u || !password_verify($pass, $u['password']) || $u['status'] !== 'aktif') return false;
    $_SESSION['uid']  = $u['id'];
    $_SESSION['role'] = $u['role'];
    DB::exec('UPDATE users SET last_login=NOW() WHERE id=?', [$u['id']]);
    logActivity($u['id'], 'Login', 'Berhasil masuk');
    return $u;
}

function doLogout(): void {
    if (isLogin()) logActivity($_SESSION['uid'], 'Logout', 'Keluar dari sistem');
    session_destroy();
    header('Location: ' . BASE_URL . '/login.php'); exit;
}

// ═══════════════════════════════════════════════════════════════
// SECURITY
// ═══════════════════════════════════════════════════════════════
function csrfToken(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verifyCsrf(string $t): bool {
    return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}
function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8');
}
function clean(mixed $s): string {
    return trim(htmlspecialchars(strip_tags((string)$s), ENT_QUOTES, 'UTF-8'));
}

// ═══════════════════════════════════════════════════════════════
// FLASH
// ═══════════════════════════════════════════════════════════════
function flash(string $type, string $msg): void {
    $_SESSION['flash'] = compact('type','msg');
}
function getFlash(): ?array {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ═══════════════════════════════════════════════════════════════
// FORMAT
// ═══════════════════════════════════════════════════════════════
function rp(float $n): string {
    return 'Rp ' . number_format($n, 0, ',', '.');
}
function tgl(string|null $d, string $fmt = 'd F Y'): string {
    if (!$d) return '-';
    $bulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $ts = strtotime($d);
    return match($fmt) {
        'd F Y'     => date('d',$ts).' '.$bulan[(int)date('m',$ts)].' '.date('Y',$ts),
        'd/m/Y'     => date('d/m/Y',$ts),
        'd/m/Y H:i' => date('d/m/Y H:i',$ts),
        default     => date($fmt,$ts),
    };
}
function statusBadge(string $s): string {
    $map = [
        'draft'      => ['Draf',            'secondary'],
        'diajukan'   => ['Diajukan',         'primary'],
        'verifikasi' => ['Verifikasi',       'info'],
        'survei'     => ['Survei Lapangan',  'purple'],
        'penilaian'  => ['Penilaian',        'warning'],
        'disetujui'  => ['Disetujui ✓',      'success'],
        'ditolak'    => ['Ditolak ✗',        'danger'],
        'selesai'    => ['Selesai',          'dark'],
        'aktif'      => ['Aktif',            'success'],
        'nonaktif'   => ['Nonaktif',         'secondary'],
        'suspend'    => ['Suspended',        'danger'],
        'belum_buka' => ['Belum Dibuka',     'secondary'],
        'ditutup'    => ['Ditutup',          'warning'],
        'proses'     => ['Proses',           'info'],
        'belum'      => ['Belum Dimulai',    'secondary'],
    ];
    $d = $map[$s] ?? [ucfirst($s), 'secondary'];
    return "<span class='badge badge-{$d[1]}'>{$d[0]}</span>";
}
function kategoriLabel(string|null $k): string {
    if (!$k) return '<span class="badge badge-secondary">-</span>';
    $map = [
        'sangat_prioritas'  => ['Sangat Diprioritaskan','success'],
        'prioritas'         => ['Diprioritaskan',       'primary'],
        'dipertimbangkan'   => ['Dipertimbangkan',      'warning'],
        'tidak_layak'       => ['Tidak Layak',          'danger'],
    ];
    $d = $map[$k] ?? [ucfirst($k),'secondary'];
    return "<span class='badge badge-{$d[1]}'>{$d[0]}</span>";
}

// ═══════════════════════════════════════════════════════════════
// HELPER
// ═══════════════════════════════════════════════════════════════
function nomorPermohonan(): string {
    $y = date('Y');
    $last = DB::val("SELECT nomor FROM permohonan WHERE nomor LIKE 'RTLH-$y-%' ORDER BY id DESC LIMIT 1");
    $seq = $last ? ((int)substr($last,-6)+1) : 1;
    return "RTLH-$y-" . str_pad($seq, 6, '0', STR_PAD_LEFT);
}

function logActivity(int|null $uid, string $aksi, string $detail = ''): void {
    try {
        DB::insert('INSERT INTO activity_log(user_id,aksi,detail,ip,ua) VALUES(?,?,?,?,?)',
            [$uid, $aksi, $detail, $_SERVER['REMOTE_ADDR']??'', $_SERVER['HTTP_USER_AGENT']??'']);
    } catch(Throwable) {}
}

function addNotif(int $uid, string $judul, string $pesan, string $tipe='info', string $url=''): void {
    DB::insert('INSERT INTO notifikasi(user_id,judul,pesan,tipe,url) VALUES(?,?,?,?,?)',
        [$uid,$judul,$pesan,$tipe,$url]);
}

function unreadNotif(int $uid): int {
    return (int)DB::val('SELECT COUNT(*) FROM notifikasi WHERE user_id=? AND is_read=0', [$uid]);
}

function redirect(string $url): never {
    header("Location: $url"); exit;
}

function setting(string $kunci, string $default = ''): string {
    static $cache = [];
    if (!$cache) {
        $rows = DB::all('SELECT kunci,nilai FROM pengaturan');
        foreach ($rows as $r) $cache[$r['kunci']] = $r['nilai'];
    }
    return $cache[$kunci] ?? $default;
}

// ═══════════════════════════════════════════════════════════════
// UPLOAD FILE
// ═══════════════════════════════════════════════════════════════
function uploadFile(array $file, string $prefix = 'file'): string|false {
    if ($file['error'] !== UPLOAD_ERR_OK) return false;
    if ($file['size'] > UPLOAD_MAX_SIZE) return false;
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXT)) return false;
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);
    $fname = $prefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $fname)) return false;
    return $fname;
}

// ═══════════════════════════════════════════════════════════════
// SAW SCORING ENGINE
// ═══════════════════════════════════════════════════════════════
function hitungSkorSAW(int $permohonanId): float {
    $p = DB::row('SELECT * FROM permohonan WHERE id=?', [$permohonanId]);
    if (!$p) return 0;

    $kriteria = DB::all('SELECT * FROM kriteria WHERE aktif=1 ORDER BY urutan');
    if (!$kriteria) return 0;

    // Ambil semua nilai untuk normalisasi
    $allPermohonan = DB::all('SELECT id FROM permohonan WHERE status NOT IN ("draft","ditolak")');

    $nilaiMatriks = [];
    foreach ($kriteria as $k) {
        $nilaiArr = [];
        foreach ($allPermohonan as $pp) {
            $nilaiArr[$pp['id']] = getNilaiKriteria($k['kode'], $pp['id']);
        }
        $nilaiMatriks[$k['id']] = $nilaiArr;
    }

    $skor = 0;
    DB::exec('DELETE FROM penilaian WHERE permohonan_id=?', [$permohonanId]);

    foreach ($kriteria as $k) {
        $nilaiArr = $nilaiMatriks[$k['id']];
        $nilaiTarget = $nilaiArr[$permohonanId] ?? 0;

        // Normalisasi SAW
        if ($k['tipe'] === 'benefit') {
            $max = max($nilaiArr) ?: 1;
            $normal = $nilaiTarget / $max;
        } else {
            $min = min(array_filter($nilaiArr, fn($v) => $v > 0)) ?: 1;
            $normal = $nilaiTarget > 0 ? ($min / $nilaiTarget) : 0;
        }

        $terbobot = $normal * ($k['bobot'] / 100);
        $skor += $terbobot;

        DB::insert('INSERT INTO penilaian(permohonan_id,kriteria_id,nilai_mentah,nilai_normal,nilai_terbobot,dinilai_oleh) VALUES(?,?,?,?,?,?)',
            [$permohonanId, $k['id'], $nilaiTarget, $normal, $terbobot, $_SESSION['uid'] ?? null]);
    }

    $skorFinal = round($skor * 100, 4);

    // Tentukan kategori
    $kategori = 'tidak_layak';
    if ($skorFinal >= SKOR_SANGAT_PRIORITAS)  $kategori = 'sangat_prioritas';
    elseif ($skorFinal >= SKOR_PRIORITAS)     $kategori = 'prioritas';
    elseif ($skorFinal >= SKOR_DIPERTIMBANGKAN) $kategori = 'dipertimbangkan';

    DB::exec('UPDATE permohonan SET total_skor=?,kategori=?,status="penilaian" WHERE id=?',
        [$skorFinal, $kategori, $permohonanId]);

    return $skorFinal;
}

function getNilaiKriteria(string $kode, int $pid): float {
    $p = DB::row('SELECT * FROM permohonan WHERE id=?', [$pid]);
    if (!$p) return 0;
    return match($kode) {
        'C1' => (float)$p['penghasilan'],
        'C2' => (int)$p['kondisi_atap'],
        'C3' => (int)$p['kondisi_dinding'],
        'C4' => (int)$p['kondisi_lantai'],
        'C5' => (int)$p['ada_air_bersih'],
        'C6' => (int)$p['ada_sanitasi'],
        'C7' => (float)$p['tanggungan'],
        'C8' => match($p['status_tanah']) { 'milik'=>1,'sewa'=>0.5,'menumpang'=>0.3,default=>0.2 },
        default => 0,
    };
}
