# SIPRTLH — Sistem Informasi Penerimaan Bantuan Rumah Tidak Layak Huni
**Versi:** 2.0 | **Teknologi:** PHP 8.0+, MySQL 5.7+, HTML5/CSS3/JS

---

## 🚀 CARA INSTALASI

### 1. Persyaratan Server
- PHP >= 8.0
- MySQL >= 5.7 / MariaDB >= 10.3
- Apache/Nginx dengan mod_rewrite
- Extension: PDO, PDO_MySQL, mbstring, openssl, fileinfo

### 2. Upload File
```
htdocs/ atau www/
└── rtlh_system/         ← Letakkan semua file di sini
```

### 3. Import Database
1. Buka **phpMyAdmin** atau MySQL client
2. Buat database baru (opsional, sudah ada di SQL)
3. Import file: `database.sql`

### 4. Konfigurasi
Edit file `includes/config.php`:
```php
// URL Aplikasi
define('BASE_URL', 'http://localhost/rtlh_system');

// Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'siprtlh');
define('DB_USER', 'root');
define('DB_PASS', '');

// Email SMTP (Gmail App Password)
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');
```

### 5. Setup Email Gmail (untuk notifikasi)
1. Aktifkan **2-Factor Authentication** di akun Gmail
2. Buka: myaccount.google.com → Security → App Passwords
3. Generate password untuk "Mail" → Copy ke `SMTP_PASS`

### 6. Buat Folder Upload
```
assets/uploads/   ← chmod 755 (Linux/Mac)
```

---

## 🔑 AKUN LOGIN DEMO

| Role    | Email                    | Password  |
|---------|--------------------------|-----------|
| Admin   | admin@siprtlh.go.id      | Admin@123 |
| Petugas | petugas1@siprtlh.go.id   | Admin@123 |
| Pemohon | ahmad.fauzi@gmail.com    | Admin@123 |

---

## 📁 STRUKTUR FILE

```
rtlh_system/
├── index.php               ← Entry point (auto-redirect)
├── login.php               ← Halaman login
├── register.php            ← Pendaftaran pemohon
├── logout.php              ← Proses logout
├── forgot-password.php     ← Lupa password
├── reset-password.php      ← Reset password via token
├── 403.php                 ← Halaman forbidden
├── database.sql            ← Script database lengkap
├── .htaccess               ← Konfigurasi Apache
│
├── includes/
│   ├── config.php          ← Konfigurasi sistem ⚠️ EDIT INI
│   ├── db.php              ← Koneksi database PDO
│   ├── functions.php       ← Helper functions + SAW Engine
│   ├── mailer.php          ← Email service + templates
│   └── helpers.php         ← Helper tambahan
│
├── assets/
│   ├── css/
│   │   └── main.css        ← Stylesheet utama
│   └── uploads/            ← Folder upload dokumen
│
├── admin/                  ← Panel Admin & Petugas
│   ├── layout-head.php     ← Header/sidebar layout
│   ├── layout-foot.php     ← Footer layout + JS
│   ├── dashboard.php       ← Dashboard statistik
│   ├── permohonan.php      ← Kelola permohonan
│   ├── permohonan-detail.php ← Detail permohonan
│   ├── penilaian.php       ← Penilaian SAW
│   ├── survei.php          ← Laporan survei lapangan
│   ├── bantuan.php         ← Realisasi bantuan
│   ├── periode.php         ← Kelola periode penerimaan
│   ├── users.php           ← Manajemen pengguna
│   ├── kriteria.php        ← Kelola kriteria & bobot
│   ├── laporan.php         ← Laporan & statistik
│   ├── email-log.php       ← Log email terkirim
│   ├── settings.php        ← Pengaturan sistem
│   └── profil.php          ← Profil admin/petugas
│
├── user/                   ← Portal Pemohon
│   ├── layout-head.php     ← Header user
│   ├── layout-foot.php     ← Footer user
│   ├── dashboard.php       ← Dashboard pemohon
│   ├── ajukan.php          ← Form ajukan permohonan
│   ├── permohonan.php      ← Riwayat permohonan
│   ├── permohonan-detail.php ← Detail permohonan
│   └── profil.php          ← Profil pemohon
│
└── api/
    ├── notif.php           ← API notifikasi
    └── test-email.php      ← API test email
```

---

## ✨ FITUR LENGKAP

### 👑 Admin
- Dashboard dengan grafik tren & distribusi
- Kelola semua permohonan (filter, search, pagination)
- Update status + kirim email notifikasi otomatis
- Tugaskan petugas survei
- Proses penilaian metode SAW (hitung skor)
- Kelola kriteria & bobot penilaian
- Manajemen user (tambah, reset password)
- Laporan statistik tahunan + export
- Log semua email terkirim + preview
- Periode penerimaan bantuan
- Realisasi bantuan
- Pengaturan sistem + test email SMTP

### 👷 Petugas
- Dashboard
- Lihat & update status permohonan
- Input laporan survei lapangan
- Penilaian SAW

### 👤 Pemohon
- Registrasi mandiri
- Ajukan permohonan dengan upload dokumen
- Pantau status permohonan real-time
- Terima notifikasi email otomatis
- Lihat hasil penilaian & skor SAW

---

## 📧 TEMPLATE EMAIL OTOMATIS
1. **Registrasi** — Sambutan + kredensial akun
2. **Permohonan Diterima** — Konfirmasi pengajuan
3. **Update Status** — Setiap perubahan status
4. **Reset Password** — Link reset via token

---

## 🔒 KEAMANAN
- Password di-hash dengan bcrypt (cost=12)
- CSRF token di semua form
- PDO Prepared Statements (anti SQL injection)
- Validasi role di setiap halaman
- Upload file dengan validasi tipe & ukuran
- .htaccess: block akses folder sensitif

---

## 📊 METODE SAW (Simple Additive Weighting)
8 kriteria aktif dengan total bobot 100%:
| Kode | Kriteria | Bobot | Tipe |
|------|----------|-------|------|
| C1 | Tingkat Penghasilan | 25% | Cost |
| C2 | Kondisi Atap | 15% | Cost |
| C3 | Kondisi Dinding | 15% | Cost |
| C4 | Kondisi Lantai | 10% | Cost |
| C5 | Akses Air Bersih | 10% | Benefit |
| C6 | Akses Sanitasi | 10% | Benefit |
| C7 | Jumlah Tanggungan | 8% | Benefit |
| C8 | Status Kepemilikan | 7% | Benefit |

**Kategori Hasil:**
- ≥ 80 → Sangat Diprioritaskan
- ≥ 65 → Diprioritaskan
- ≥ 50 → Dipertimbangkan
- < 50 → Tidak Layak

---

## 🐛 TROUBLESHOOTING
- **Error DB**: Pastikan database `siprtlh` sudah diimport
- **Email gagal**: Cek konfigurasi SMTP di settings.php, gunakan Gmail App Password
- **Upload gagal**: Pastikan folder `assets/uploads/` writable (`chmod 755`)
- **Halaman blank**: Aktifkan `display_errors` di config.php untuk debug

---

*Dibuat dengan ❤️ — SIPRTLH v2.0*
