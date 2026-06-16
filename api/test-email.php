<?php
require_once dirname(__DIR__).'/includes/functions.php';
require_once dirname(__DIR__).'/includes/mailer.php';
header('Content-Type: application/json');

if(!isLogin()){echo json_encode(['ok'=>false,'msg'=>'Unauthorized']);exit;}
roleRequired(['admin']);

$email = clean($_POST['email'] ?? '');
if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
    echo json_encode(['ok'=>false,'msg'=>'Format email tidak valid']);
    exit;
}

$body = Mailer::template('Test Email', "
<h2>🧪 Email Uji Sistem</h2>
<p>Ini adalah email uji dari sistem <strong>SIPRTLH</strong>.</p>
<p>Jika Anda menerima email ini, berarti konfigurasi SMTP Anda sudah benar.</p>
<div style='background:#d1fae5;padding:14px;border-radius:8px;margin-top:16px;color:#065f46;font-weight:700'>
  ✅ Konfigurasi Email Berhasil!
</div>
<p style='margin-top:16px;font-size:13px;color:#64748b'>Dikirim pada: ".date('d/m/Y H:i:s')."</p>
");

$ok = Mailer::send($email, 'Admin', '🧪 Test Email SIPRTLH - ' . date('d/m/Y H:i'), $body);
echo json_encode(['ok'=>$ok, 'msg'=>$ok?'Email berhasil dikirim':'Gagal mengirim email. Cek konfigurasi SMTP.']);
