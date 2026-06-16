<?php
require_once __DIR__ . '/functions.php';

class Mailer {

    // ─── Kirim email (native PHP mail atau PHPMailer) ─────────────────────
    public static function send(string $toEmail, string $toNama, string $subjek, string $body): bool {
        $logId = DB::insert(
            'INSERT INTO email_log(to_email,to_nama,subjek,isi,status) VALUES(?,?,?,?,"pending")',
            [$toEmail, $toNama, $subjek, $body]
        );

        try {
            if (class_exists('PHPMailer\\PHPMailer\\PHPMailer')) {
                $ok = self::sendSMTP($toEmail, $toNama, $subjek, $body);
            } else {
                $ok = self::sendNative($toEmail, $toNama, $subjek, $body);
            }

            DB::exec('UPDATE email_log SET status=?,sent_at=NOW() WHERE id=?',
                [$ok ? 'terkirim' : 'gagal', $logId]);
            return $ok;

        } catch (Throwable $e) {
            DB::exec('UPDATE email_log SET status="gagal",error_msg=? WHERE id=?',
                [$e->getMessage(), $logId]);
            return false;
        }
    }

    private static function sendNative(string $to, string $nama, string $subjek, string $body): bool {
        $from = SMTP_FROM;
        $fromNama = SMTP_FROM_NAME;
        $headers = implode("\r\n", [
            "From: =?UTF-8?B?".base64_encode($fromNama)."?= <$from>",
            "Reply-To: $from",
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset=UTF-8",
            "Content-Transfer-Encoding: base64",
            "X-Mailer: SIPRTLH/2.0",
        ]);
        return mail($to, "=?UTF-8?B?".base64_encode($subjek)."?=", base64_encode($body), $headers);
    }

    private static function sendSMTP(string $to, string $nama, string $subjek, string $body): bool {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($to, $nama);
        $mail->isHTML(true);
        $mail->Subject = $subjek;
        $mail->Body    = $body;
        return $mail->send();
    }

    // ─── Template Dasar ──────────────────────────────────────────────────
    public static function template(string $judul, string $konten): string {
        $instansi = setting('instansi','Dinas Perumahan');
        $tahun    = date('Y');
        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{$judul}</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Segoe UI',Arial,sans-serif;background:#eef2f7;color:#1e293b}
.wrap{max-width:620px;margin:30px auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 8px 32px rgba(0,0,0,.12)}
.head{background:linear-gradient(135deg,#1a3a5c 0%,#1a5276 50%,#2980b9 100%);padding:36px 40px;text-align:center;color:#fff}
.head-logo{font-size:48px;margin-bottom:10px}
.head h1{font-size:24px;font-weight:800;letter-spacing:-.5px}
.head p{font-size:13px;opacity:.8;margin-top:4px}
.body{padding:36px 40px}
.greeting{font-size:16px;font-weight:600;color:#1a3a5c;margin-bottom:8px}
.text{font-size:14px;line-height:1.8;color:#475569;margin-bottom:12px}
.box{background:#f0f7ff;border-left:4px solid #2980b9;border-radius:8px;padding:18px 22px;margin:20px 0}
.box-row{display:flex;justify-content:space-between;align-items:center;padding:7px 0;border-bottom:1px dashed #c7dff0;font-size:13.5px}
.box-row:last-child{border:none;padding-bottom:0}
.box-label{color:#5a7a96;font-weight:600}
.box-val{color:#1a3a5c;font-weight:700;text-align:right}
.btn-wrap{text-align:center;margin:24px 0}
.btn{display:inline-block;background:linear-gradient(135deg,#1a5276,#2980b9);color:#fff!important;padding:14px 32px;border-radius:50px;text-decoration:none;font-weight:700;font-size:14px;letter-spacing:.3px}
.badge-green{background:#d1fae5;color:#065f46;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:700}
.badge-red{background:#fee2e2;color:#991b1b;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:700}
.badge-yellow{background:#fef3c7;color:#92400e;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:700}
.badge-blue{background:#dbeafe;color:#1e40af;padding:3px 12px;border-radius:20px;font-size:12px;font-weight:700}
.divider{height:1px;background:#e2e8f0;margin:20px 0}
.footer{background:#f8fafc;padding:20px 40px;text-align:center;font-size:12px;color:#94a3b8;border-top:1px solid #e2e8f0}
.footer a{color:#2980b9;text-decoration:none}
.warning-box{background:#fffbeb;border:1px solid #fde68a;border-radius:8px;padding:14px 18px;font-size:13px;color:#78350f;margin-top:16px}
</style>
</head>
<body>
<div class="wrap">
  <div class="head">
    <div class="head-logo">🏠</div>
    <h1>SIPRTLH</h1>
    <p>Sistem Informasi Penerimaan Bantuan Rumah Tidak Layak Huni</p>
  </div>
  <div class="body">{$konten}</div>
  <div class="footer">
    <p>Email ini dikirim otomatis oleh sistem — mohon tidak membalas email ini.</p>
    <p style="margin-top:6px">© {$tahun} {$instansi} · <a href="mailto:admin@siprtlh.go.id">admin@siprtlh.go.id</a></p>
  </div>
</div>
</body>
</html>
HTML;
    }

    // ─── Template: Registrasi ─────────────────────────────────────────────
    public static function kirimRegistrasi(array $user, string $password): bool {
        $konten = "
<p class='greeting'>Selamat Datang, {$user['nama']}! 👋</p>
<p class='text'>Akun Anda di <strong>SIPRTLH</strong> telah berhasil dibuat. Gunakan kredensial berikut untuk masuk ke sistem:</p>
<div class='box'>
  <div class='box-row'><span class='box-label'>Email</span><span class='box-val'>{$user['email']}</span></div>
  <div class='box-row'><span class='box-label'>Password</span><span class='box-val'>{$password}</span></div>
  <div class='box-row'><span class='box-label'>Role</span><span class='box-val'>".ucfirst($user['role'])."</span></div>
</div>
<div class='btn-wrap'><a href='".BASE_URL."/login.php' class='btn'>🔐 Login Sekarang</a></div>
<div class='warning-box'>⚠️ <strong>Penting:</strong> Segera ubah password Anda setelah berhasil login pertama kali demi keamanan akun.</div>";
        return self::send($user['email'], $user['nama'], '🏠 Akun SIPRTLH Anda Telah Dibuat', self::template('Akun Dibuat', $konten));
    }

    // ─── Template: Permohonan Diterima ────────────────────────────────────
    public static function kirimPermohonanDiterima(array $user, array $perm): bool {
        $konten = "
<p class='greeting'>Yth. Bapak/Ibu {$user['nama']},</p>
<p class='text'>Permohonan bantuan Rumah Tidak Layak Huni (RTLH) Anda <strong>telah berhasil diterima</strong> dan sedang dalam proses verifikasi oleh tim petugas kami.</p>
<div class='box'>
  <div class='box-row'><span class='box-label'>No. Permohonan</span><span class='box-val'>{$perm['nomor']}</span></div>
  <div class='box-row'><span class='box-label'>Nama Pemohon</span><span class='box-val'>{$perm['nama']}</span></div>
  <div class='box-row'><span class='box-label'>Tanggal Pengajuan</span><span class='box-val'>".date('d/m/Y H:i')."</span></div>
  <div class='box-row'><span class='box-label'>Status</span><span class='box-val'><span class='badge-yellow'>⏳ Menunggu Verifikasi</span></span></div>
</div>
<p class='text'>Simpan nomor permohonan Anda. Anda akan mendapatkan notifikasi email pada setiap perubahan status.</p>
<div class='btn-wrap'><a href='".BASE_URL."/user/permohonan-detail.php?id={$perm['id']}' class='btn'>👁️ Pantau Status Permohonan</a></div>";
        return self::send($user['email'], $user['nama'], "✅ Permohonan {$perm['nomor']} Berhasil Diajukan", self::template('Permohonan Diterima', $konten));
    }

    // ─── Template: Update Status ──────────────────────────────────────────
    public static function kirimUpdateStatus(array $user, array $perm, string $catatan = ''): bool {
        $statMap = [
            'verifikasi' => ['🔍 Sedang Diverifikasi',    'badge-blue',   'Tim kami sedang memverifikasi dokumen permohonan Anda.'],
            'survei'     => ['🏠 Jadwal Survei Lapangan', 'badge-yellow', 'Petugas lapangan akan segera menghubungi Anda untuk jadwal survei.'],
            'penilaian'  => ['📊 Proses Penilaian',       'badge-blue',   'Data permohonan Anda sedang dinilai menggunakan metode SAW.'],
            'disetujui'  => ['✅ DISETUJUI',              'badge-green',  '🎉 Selamat! Permohonan Anda telah disetujui. Tim akan menghubungi Anda segera.'],
            'ditolak'    => ['❌ Tidak Disetujui',        'badge-red',    'Mohon maaf, permohonan Anda belum memenuhi kriteria saat ini. Anda dapat mendaftar kembali pada periode berikutnya.'],
            'selesai'    => ['🎉 Bantuan Selesai',        'badge-green',  'Program bantuan RTLH untuk rumah Anda telah selesai dilaksanakan.'],
        ];
        $s = $statMap[$perm['status']] ?? [ucfirst($perm['status']),'badge-blue',''];
        $catatanHtml = $catatan ? "<div class='divider'></div><p class='text'><strong>Catatan dari Tim:</strong><br>".h($catatan)."</p>" : '';

        $konten = "
<p class='greeting'>Yth. Bapak/Ibu {$user['nama']},</p>
<p class='text'>Terdapat <strong>pembaruan status</strong> untuk permohonan bantuan RTLH Anda.</p>
<div class='box'>
  <div class='box-row'><span class='box-label'>No. Permohonan</span><span class='box-val'>{$perm['nomor']}</span></div>
  <div class='box-row'><span class='box-label'>Status Terkini</span><span class='box-val'><span class='{$s[1]}'>{$s[0]}</span></span></div>
  <div class='box-row'><span class='box-label'>Diperbarui</span><span class='box-val'>".date('d/m/Y H:i')."</span></div>
</div>
<p class='text'>{$s[2]}</p>
{$catatanHtml}
<div class='btn-wrap'><a href='".BASE_URL."/user/permohonan-detail.php?id={$perm['id']}' class='btn'>📋 Lihat Detail Permohonan</a></div>";

        $emoji = ['disetujui'=>'🎉','ditolak'=>'❌','survei'=>'🏠','verifikasi'=>'🔍','penilaian'=>'📊','selesai'=>'✅'][$perm['status']] ?? 'ℹ️';
        return self::send($user['email'], $user['nama'],
            "$emoji Update Status Permohonan {$perm['nomor']}",
            self::template('Update Status', $konten));
    }

    // ─── Template: Reset Password ─────────────────────────────────────────
    public static function kirimResetPassword(array $user, string $token): bool {
        $link = BASE_URL . '/reset-password.php?token=' . $token;
        $konten = "
<p class='greeting'>Yth. Bapak/Ibu {$user['nama']},</p>
<p class='text'>Kami menerima permintaan <strong>reset password</strong> untuk akun Anda. Klik tombol di bawah untuk melanjutkan:</p>
<div class='btn-wrap'><a href='$link' class='btn'>🔐 Reset Password Saya</a></div>
<p class='text' style='text-align:center;font-size:12px;color:#94a3b8'>Link berlaku selama <strong>1 jam</strong></p>
<div class='warning-box'>⚠️ Jika Anda tidak meminta reset password, abaikan email ini. Akun Anda tetap aman.</div>";
        return self::send($user['email'], $user['nama'], '🔐 Reset Password SIPRTLH', self::template('Reset Password', $konten));
    }
}
