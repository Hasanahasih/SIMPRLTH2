<?php
$pageTitle='Ajukan Permohonan Baru'; $activeMenu='ajukan';
require_once 'layout-head.php';
require_once BASE_PATH.'/includes/mailer.php';

// Cek periode aktif
$periode = DB::row("SELECT * FROM periode WHERE status='aktif' LIMIT 1");
if(!$periode){
  flash('warning','Tidak ada periode penerimaan yang aktif saat ini. Silakan coba lagi nanti.');
  redirect(BASE_URL.'/user/dashboard.php');
}

$errors = [];
if($_SERVER['REQUEST_METHOD']==='POST' && verifyCsrf($_POST['_csrf']??'')){
  // Collect & validate
  $d = [
    'nik'          => clean($_POST['nik']??''),
    'nama'         => clean($_POST['nama']??''),
    'tempat_lahir' => clean($_POST['tempat_lahir']??''),
    'tgl_lahir'    => clean($_POST['tgl_lahir']??''),
    'jk'           => clean($_POST['jk']??''),
    'status_kawin' => clean($_POST['status_kawin']??''),
    'pekerjaan'    => clean($_POST['pekerjaan']??''),
    'penghasilan'  => (float)str_replace(['.',','],['',''],$_POST['penghasilan']??'0'),
    'tanggungan'   => (int)($_POST['tanggungan']??0),
    'no_hp'        => clean($_POST['no_hp']??''),
    'email'        => clean($_POST['email']??''),
    'jalan'        => clean($_POST['jalan']??''),
    'rt'           => clean($_POST['rt']??''),
    'rw'           => clean($_POST['rw']??''),
    'kelurahan'    => clean($_POST['kelurahan']??''),
    'kecamatan'    => clean($_POST['kecamatan']??''),
    'kabupaten'    => clean($_POST['kabupaten']??''),
    'provinsi'     => clean($_POST['provinsi']??''),
    'kode_pos'     => clean($_POST['kode_pos']??''),
    'luas_bangunan'=> (float)($_POST['luas_bangunan']??0),
    'luas_tanah'   => (float)($_POST['luas_tanah']??0),
    'status_tanah' => clean($_POST['status_tanah']??'milik'),
    'tahun_bangun' => (int)($_POST['tahun_bangun']??0),
    'kondisi_atap' => (int)($_POST['kondisi_atap']??0),
    'kondisi_dinding'=> (int)($_POST['kondisi_dinding']??0),
    'kondisi_lantai' => (int)($_POST['kondisi_lantai']??0),
    'ada_air_bersih' => (int)($_POST['ada_air_bersih']??0),
    'ada_sanitasi'   => (int)($_POST['ada_sanitasi']??0),
    'ada_listrik'    => (int)($_POST['ada_listrik']??0),
    'catatan_pemohon'=> clean($_POST['catatan_pemohon']??''),
  ];

  // Validasi wajib
  if(strlen($d['nik'])!==16) $errors[]='NIK harus 16 digit.';
  if(!$d['nama']) $errors[]='Nama lengkap wajib diisi.';
  if(!$d['jalan']) $errors[]='Alamat jalan wajib diisi.';
  if(!$d['kecamatan']) $errors[]='Kecamatan wajib diisi.';
  if(!$d['kabupaten']) $errors[]='Kabupaten wajib diisi.';

  // Upload dokumen
  $docs = [];
  $docFields = ['dok_ktp','dok_kk','dok_foto_depan','dok_foto_dalam','dok_foto_belakang','dok_sertifikat','dok_sktm'];
  foreach($docFields as $field){
    if(!empty($_FILES[$field]['name'])){
      $fname = uploadFile($_FILES[$field], $field);
      if($fname===false) $errors[]="File $field tidak valid (max 5MB, format: jpg/png/pdf).";
      else $docs[$field] = $fname;
    }
  }

  if(empty($errors)){
    $nomor = nomorPermohonan();
    $sql="INSERT INTO permohonan(nomor,user_id,periode_id,nik,nama,tempat_lahir,tgl_lahir,jk,status_kawin,pekerjaan,penghasilan,tanggungan,no_hp,email,jalan,rt,rw,kelurahan,kecamatan,kabupaten,provinsi,kode_pos,luas_bangunan,luas_tanah,status_tanah,tahun_bangun,kondisi_atap,kondisi_dinding,kondisi_lantai,ada_air_bersih,ada_sanitasi,ada_listrik,catatan_pemohon,dok_ktp,dok_kk,dok_foto_depan,dok_foto_dalam,dok_foto_belakang,dok_sertifikat,dok_sktm,status)
    VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'diajukan')";
    $params=[$nomor,$me['id'],$periode['id'],$d['nik'],$d['nama'],$d['tempat_lahir'],$d['tgl_lahir'],$d['jk'],$d['status_kawin'],$d['pekerjaan'],$d['penghasilan'],$d['tanggungan'],$d['no_hp'],$d['email'],$d['jalan'],$d['rt'],$d['rw'],$d['kelurahan'],$d['kecamatan'],$d['kabupaten'],$d['provinsi'],$d['kode_pos'],$d['luas_bangunan'],$d['luas_tanah'],$d['status_tanah'],$d['tahun_bangun'],$d['kondisi_atap'],$d['kondisi_dinding'],$d['kondisi_lantai'],$d['ada_air_bersih'],$d['ada_sanitasi'],$d['ada_listrik'],$d['catatan_pemohon'],$docs['dok_ktp']??null,$docs['dok_kk']??null,$docs['dok_foto_depan']??null,$docs['dok_foto_dalam']??null,$docs['dok_foto_belakang']??null,$docs['dok_sertifikat']??null,$docs['dok_sktm']??null];
    $newId = DB::insert($sql,$params);

    // Kirim email konfirmasi
    Mailer::kirimPermohonanDiterima($me,['nomor'=>$nomor,'nama'=>$d['nama'],'id'=>$newId]);
    // Notif admin
    $admins=DB::all("SELECT id FROM users WHERE role='admin' AND status='aktif'");
    foreach($admins as $a) addNotif($a['id'],'Permohonan Baru Masuk',"Permohonan $nomor dari {$d['nama']} perlu diverifikasi.",'warning',BASE_URL.'/admin/permohonan.php');

    logActivity($me['id'],'Ajukan Permohonan',"Nomor: $nomor");
    flash('success',"Permohonan $nomor berhasil diajukan! Email konfirmasi dikirim ke {$me['email']}.");
    redirect(BASE_URL.'/user/permohonan-detail.php?id='.$newId);
  }
}
?>

<div class="page-header">
  <div class="ph-left"><h1>📝 Formulir Permohonan Bantuan RTLH</h1><p>Periode: <strong><?= h($periode['nama']) ?></strong> · Tutup: <?= tgl($periode['tgl_tutup']) ?></p></div>
</div>

<?php if(!empty($errors)): ?>
<div class="alert alert-danger mb-3">
  <span>❌</span>
  <div><strong>Terdapat <?= count($errors) ?> kesalahan:</strong><ul style="margin:6px 0 0 16px">
  <?php foreach($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?>
  </ul></div>
</div>
<?php endif; ?>

<!-- Stepper -->
<div class="card mb-3">
  <div class="card-body" style="padding:16px">
    <div class="stepper">
      <?php $steps=[['Data Pribadi','👤'],['Alamat','📍'],['Kondisi Rumah','🏠'],['Dokumen','📎'],['Konfirmasi','✅']];
      foreach($steps as $i=>[$l,$ico]): ?>
      <div class="step-item <?= $i===0?'active':'' ?>" id="step<?= $i ?>">
        <div class="step-circle" id="sc<?= $i ?>"><?= $ico ?></div>
        <div class="step-label"><?= $l ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<form method="POST" enctype="multipart/form-data" id="formAjukan" novalidate>
<input type="hidden" name="_csrf" value="<?= csrfToken() ?>">

<!-- STEP 0: DATA PRIBADI -->
<div class="card mb-3" id="formStep0">
  <div class="card-header"><div class="card-title">👤 Data Diri Pemohon</div></div>
  <div class="card-body">
    <div class="form-row form-row-2">
      <div class="form-group"><label class="form-label">NIK (16 digit) <span class="req">*</span></label><input type="text" name="nik" class="form-control" maxlength="16" pattern="\d{16}" required placeholder="3275…" value="<?= h($_POST['nik']??$me['nik']) ?>"></div>
      <div class="form-group"><label class="form-label">Nama Lengkap <span class="req">*</span></label><input type="text" name="nama" class="form-control" required value="<?= h($_POST['nama']??$me['nama']) ?>"></div>
      <div class="form-group"><label class="form-label">Tempat Lahir</label><input type="text" name="tempat_lahir" class="form-control" value="<?= h($_POST['tempat_lahir']??'') ?>" placeholder="Jakarta"></div>
      <div class="form-group"><label class="form-label">Tanggal Lahir</label><input type="date" name="tgl_lahir" class="form-control" value="<?= h($_POST['tgl_lahir']??'') ?>"></div>
      <div class="form-group"><label class="form-label">Jenis Kelamin <span class="req">*</span></label>
        <select name="jk" class="form-control" required>
          <option value="L" <?= ($_POST['jk']??'')==='L'?'selected':'' ?>>Laki-laki</option>
          <option value="P" <?= ($_POST['jk']??'')==='P'?'selected':'' ?>>Perempuan</option>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Status Perkawinan <span class="req">*</span></label>
        <select name="status_kawin" class="form-control" required>
          <option value="belum_kawin">Belum Kawin</option>
          <option value="kawin" selected>Kawin</option>
          <option value="cerai_hidup">Cerai Hidup</option>
          <option value="cerai_mati">Cerai Mati</option>
        </select>
      </div>
      <div class="form-group"><label class="form-label">Pekerjaan</label><input type="text" name="pekerjaan" class="form-control" value="<?= h($_POST['pekerjaan']??'') ?>" placeholder="Buruh, Pedagang, dll."></div>
      <div class="form-group"><label class="form-label">Penghasilan/Bulan (Rp)</label><input type="number" name="penghasilan" class="form-control" value="<?= h($_POST['penghasilan']??'0') ?>" min="0" placeholder="1500000"></div>
      <div class="form-group"><label class="form-label">Jumlah Tanggungan</label><input type="number" name="tanggungan" class="form-control" value="<?= h($_POST['tanggungan']??'0') ?>" min="0" max="20"></div>
      <div class="form-group"><label class="form-label">No. HP/WhatsApp</label><input type="tel" name="no_hp" class="form-control" value="<?= h($_POST['no_hp']??$me['no_hp']??'') ?>" placeholder="08xx-xxxx-xxxx"></div>
      <div class="form-group col-2"><label class="form-label">Email (untuk notifikasi)</label><input type="email" name="email" class="form-control" value="<?= h($_POST['email']??$me['email']) ?>"></div>
    </div>
  </div>
</div>

<!-- STEP 1: ALAMAT -->
<div class="card mb-3" id="formStep1">
  <div class="card-header"><div class="card-title">📍 Alamat Rumah yang Diajukan</div></div>
  <div class="card-body">
    <div class="form-group"><label class="form-label">Jalan / Gang / Nomor Rumah <span class="req">*</span></label><textarea name="jalan" class="form-control" rows="2" required placeholder="Jl. Merdeka No. 12, Gang Mawar…"><?= h($_POST['jalan']??'') ?></textarea></div>
    <div class="form-row form-row-3">
      <div class="form-group"><label class="form-label">RT</label><input type="text" name="rt" class="form-control" maxlength="5" value="<?= h($_POST['rt']??'') ?>" placeholder="001"></div>
      <div class="form-group"><label class="form-label">RW</label><input type="text" name="rw" class="form-control" maxlength="5" value="<?= h($_POST['rw']??'') ?>" placeholder="002"></div>
      <div class="form-group"><label class="form-label">Kode Pos</label><input type="text" name="kode_pos" class="form-control" maxlength="10" value="<?= h($_POST['kode_pos']??'') ?>" placeholder="14110"></div>
    </div>
    <div class="form-row form-row-2">
      <div class="form-group"><label class="form-label">Kelurahan/Desa</label><input type="text" name="kelurahan" class="form-control" value="<?= h($_POST['kelurahan']??'') ?>" placeholder="Cilincing"></div>
      <div class="form-group"><label class="form-label">Kecamatan <span class="req">*</span></label><input type="text" name="kecamatan" class="form-control" required value="<?= h($_POST['kecamatan']??'') ?>" placeholder="Cilincing"></div>
      <div class="form-group"><label class="form-label">Kabupaten/Kota <span class="req">*</span></label><input type="text" name="kabupaten" class="form-control" required value="<?= h($_POST['kabupaten']??'') ?>" placeholder="Jakarta Utara"></div>
      <div class="form-group"><label class="form-label">Provinsi</label><input type="text" name="provinsi" class="form-control" value="<?= h($_POST['provinsi']??'DKI Jakarta') ?>" placeholder="DKI Jakarta"></div>
    </div>
  </div>
</div>

<!-- STEP 2: KONDISI RUMAH -->
<div class="card mb-3" id="formStep2">
  <div class="card-header"><div class="card-title">🏠 Kondisi Bangunan</div></div>
  <div class="card-body">
    <div class="form-row form-row-3">
      <div class="form-group"><label class="form-label">Luas Bangunan (m²)</label><input type="number" name="luas_bangunan" class="form-control" value="<?= h($_POST['luas_bangunan']??'0') ?>" min="0" step="0.1"></div>
      <div class="form-group"><label class="form-label">Luas Tanah (m²)</label><input type="number" name="luas_tanah" class="form-control" value="<?= h($_POST['luas_tanah']??'0') ?>" min="0" step="0.1"></div>
      <div class="form-group"><label class="form-label">Tahun Dibangun</label><input type="number" name="tahun_bangun" class="form-control" value="<?= h($_POST['tahun_bangun']??'2000') ?>" min="1900" max="<?= date('Y') ?>"></div>
      <div class="form-group"><label class="form-label">Status Kepemilikan Tanah</label>
        <select name="status_tanah" class="form-control">
          <option value="milik">Milik Sendiri</option><option value="sewa">Sewa</option><option value="menumpang">Menumpang</option><option value="lainnya">Lainnya</option>
        </select>
      </div>
    </div>
    <div class="form-section mt-3">🏚️ Tingkat Kerusakan</div>
    <div class="form-row form-row-3">
      <?php foreach([['kondisi_atap','Atap'],['kondisi_dinding','Dinding'],['kondisi_lantai','Lantai']] as [$fn,$lbl]): ?>
      <div class="form-group"><label class="form-label"><?= $lbl ?></label>
        <select name="<?= $fn ?>" class="form-control">
          <option value="0">Rusak Berat</option><option value="1">Rusak Ringan</option><option value="2">Baik</option>
        </select>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="form-section mt-3">🚿 Fasilitas Dasar</div>
    <div class="form-row form-row-3">
      <?php foreach([['ada_air_bersih','Air Bersih Layak'],['ada_sanitasi','Sanitasi/MCK'],['ada_listrik','Jaringan Listrik']] as [$fn,$lbl]): ?>
      <div class="form-group">
        <label class="form-label"><?= $lbl ?></label>
        <div class="fla gap-3" style="margin-top:8px">
          <label style="display:flex;align-items:center;gap:6px;cursor:pointer"><input type="radio" name="<?= $fn ?>" value="1"> Ada</label>
          <label style="display:flex;align-items:center;gap:6px;cursor:pointer"><input type="radio" name="<?= $fn ?>" value="0" checked> Tidak Ada</label>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="form-group mt-2"><label class="form-label">Catatan Tambahan</label><textarea name="catatan_pemohon" class="form-control" rows="3" placeholder="Informasi tambahan tentang kondisi rumah…"><?= h($_POST['catatan_pemohon']??'') ?></textarea></div>
  </div>
</div>

<!-- STEP 3: DOKUMEN -->
<div class="card mb-3" id="formStep3">
  <div class="card-header"><div class="card-title">📎 Upload Dokumen Pendukung</div></div>
  <div class="card-body">
    <div class="alert alert-info mb-3"><span>ℹ️</span> Format: JPG, PNG, atau PDF. Maks. 5MB per file. Pastikan dokumen jelas dan dapat dibaca.</div>
    <div class="form-row form-row-2">
      <?php $docList=[['dok_ktp','KTP Pemohon','Wajib','danger'],['dok_kk','Kartu Keluarga (KK)','Wajib','danger'],['dok_foto_depan','Foto Tampak Depan Rumah','Wajib','danger'],['dok_foto_dalam','Foto Bagian Dalam Rumah','Disarankan','warning'],['dok_foto_belakang','Foto Tampak Belakang','Opsional','secondary'],['dok_sertifikat','Sertifikat/Bukti Kepemilikan Tanah','Opsional','secondary'],['dok_sktm','SKTM (Surat Keterangan Tidak Mampu)','Disarankan','warning']]; ?>
      <?php foreach($docList as [$fn,$lbl,$req,$rc]): ?>
      <div class="form-group">
        <label class="form-label"><?= $lbl ?> <span class="badge badge-<?= $rc ?> ms-1" style="font-size:10px"><?= $req ?></span></label>
        <input type="file" name="<?= $fn ?>" class="form-control" accept=".jpg,.jpeg,.png,.pdf" style="padding:7px">
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- SUBMIT -->
<div class="card mb-4">
  <div class="card-body">
    <div class="alert alert-warning mb-3"><span>⚠️</span> Pastikan semua data yang Anda isi sudah benar. Permohonan yang telah diajukan tidak dapat diedit kembali.</div>
    <div style="display:flex;align-items:center;gap:8px;margin-bottom:16px">
      <input type="checkbox" id="agreeCheck" style="width:16px;height:16px;accent-color:var(--blue);cursor:pointer">
      <label for="agreeCheck" style="font-size:13.5px;cursor:pointer">Saya menyatakan bahwa semua data yang diisi adalah <strong>benar dan dapat dipertanggungjawabkan</strong>.</label>
    </div>
    <div class="fla gap-3">
      <a href="<?= BASE_URL ?>/user/dashboard.php" class="btn btn-ghost">← Batal</a>
      <button type="submit" id="submitBtn" class="btn btn-primary btn-lg" disabled>
        <span id="submitLabel">📤 Ajukan Permohonan</span>
        <span class="spinner" id="submitSpinner" style="display:none"></span>
      </button>
    </div>
  </div>
</div>
</form>

<script>
document.getElementById('agreeCheck').addEventListener('change',function(){
  document.getElementById('submitBtn').disabled=!this.checked;
});
document.getElementById('formAjukan').addEventListener('submit',function(){
  document.getElementById('submitLabel').textContent='⏳ Mengirim...';
  document.getElementById('submitSpinner').style.display='inline-block';
  document.getElementById('submitBtn').disabled=true;
});
</script>
<?php require_once 'layout-foot.php'; ?>
