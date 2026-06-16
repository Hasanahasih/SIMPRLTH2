<?php
$pageTitle='Manajemen Pengguna'; $pageDesc='Kelola akun admin, petugas, dan pemohon'; $activeMenu='users';
require_once 'layout-head.php';
require_once BASE_PATH.'/includes/mailer.php';
if(!$isAdmin){redirect(BASE_URL.'/admin/dashboard.php');}

if($_SERVER['REQUEST_METHOD']==='POST'&&verifyCsrf($_POST['_csrf']??'')){
  $act=clean($_POST['act']??'');
  if($act==='add'){
    $nama=clean($_POST['nama']??'');$nik=clean($_POST['nik']??'');$email=clean($_POST['email']??'');
    $role=clean($_POST['role']??'pemohon');$hp=clean($_POST['no_hp']??'');$pw=$_POST['password']??'Admin@123';
    if(DB::val("SELECT id FROM users WHERE email=?",[$email])){flash('error','Email sudah terdaftar.');}
    elseif(DB::val("SELECT id FROM users WHERE nik=?",[$nik])){flash('error','NIK sudah terdaftar.');}
    else{
      $hash=password_hash($pw,PASSWORD_BCRYPT,['cost'=>12]);
      DB::insert("INSERT INTO users(nik,nama,email,password,role,no_hp,status,email_verified) VALUES(?,?,?,?,?,?,'aktif',1)",
        [$nik,$nama,$email,$hash,$role,$hp]);
      Mailer::kirimRegistrasi(['nama'=>$nama,'email'=>$email,'role'=>$role],$pw);
      logActivity($me['id'],'Tambah User',"$nama ($role)");
      flash('success',"Akun $nama berhasil dibuat. Email sambutan telah dikirim.");
    }
    redirect(BASE_URL.'/admin/users.php');
  }
  if($act==='toggle'){
    $uid=(int)$_POST['uid'];$st=clean($_POST['status']??'aktif');
    if($uid!==$me['id']){DB::exec("UPDATE users SET status=? WHERE id=?",[$st,$uid]);flash('success','Status pengguna diperbarui.');}
    else flash('error','Tidak dapat mengubah status akun sendiri.');
    redirect(BASE_URL.'/admin/users.php');
  }
  if($act==='reset_pw'){
    $uid=(int)$_POST['uid'];$u=DB::row("SELECT * FROM users WHERE id=?",[$uid]);
    if($u){
      $np=ucfirst(substr(md5(uniqid()),0,6)).'@'.rand(10,99);
      DB::exec("UPDATE users SET password=? WHERE id=?",[password_hash($np,PASSWORD_BCRYPT,['cost'=>12]),$uid]);
      Mailer::kirimRegistrasi($u,$np);
      flash('success',"Password direset. Kredensial baru dikirim ke {$u['email']}.");
    }
    redirect(BASE_URL.'/admin/users.php');
  }
}

$rf=clean($_GET['rf']??'');$q=clean($_GET['q']??'');$pg=max(1,(int)($_GET['pg']??1));$per=20;
$w='1=1';$p=[];
if($rf){$w.=' AND role=?';$p[]=$rf;}
if($q){$w.=' AND (nama LIKE ? OR email LIKE ? OR nik LIKE ?)';$p=array_merge($p,["%$q%","%$q%","%$q%"]);}
$total=(int)DB::val("SELECT COUNT(*) FROM users WHERE $w",$p);
$pages=max(1,(int)ceil($total/$per));$off=($pg-1)*$per;
$rows=DB::all("SELECT u.*,(SELECT COUNT(*) FROM permohonan WHERE user_id=u.id) tp FROM users u WHERE $w ORDER BY u.created_at DESC LIMIT $per OFFSET $off",$p);
$rMap=array_column(DB::all("SELECT role,COUNT(*) c FROM users GROUP BY role"),'c','role');
?>

<div class="page-header">
  <div class="ph-left"><h1>👥 Manajemen Pengguna</h1><p>Total <?= array_sum($rMap) ?> akun terdaftar dalam sistem</p></div>
  <div class="ph-right"><button class="btn btn-primary" onclick="openModal('modalAdd')">➕ Tambah Pengguna</button></div>
</div>

<div class="filter-pills">
  <?php foreach([''=> 'Semua','admin'=>'👑 Admin','petugas'=>'👷 Petugas','pemohon'=>'👤 Pemohon'] as $r=>$l):
    $cnt=$r===''?array_sum($rMap):($rMap[$r]??0);
  ?>
  <a href="?rf=<?= $r ?>" class="fp <?= $rf===$r?'fp-active':'' ?>"><?= $l ?><span class="fp-count"><?= $cnt ?></span></a>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-header">
    <div class="card-title">Daftar Pengguna</div>
    <div class="input-group">
      <span class="ig-icon">🔍</span>
      <input class="form-control" style="width:200px" placeholder="Cari nama/email/NIK…" value="<?= h($q) ?>" oninput="liveQ2(this.value)">
    </div>
  </div>
  <div class="tbl-wrap">
    <table class="tbl">
      <thead><tr><th>#</th><th>Pengguna</th><th>NIK</th><th>Role</th><th>Telepon</th><th>Status</th><th>Permohonan</th><th>Login Terakhir</th><th>Aksi</th></tr></thead>
      <tbody>
      <?php if(empty($rows)): ?>
        <tr><td colspan="9"><div class="empty-state"><div class="es-icon">👤</div><h3>Tidak ada pengguna</h3></div></td></tr>
      <?php else: foreach($rows as $i=>$r):
        $ini=strtoupper(mb_substr($r['nama'],0,1,'UTF-8'));
        $roleColor=['admin'=>'danger','petugas'=>'info','pemohon'=>'secondary'][$r['role']]??'secondary';
        $roleIcon =['admin'=>'👑','petugas'=>'👷','pemohon'=>'👤'][$r['role']]??'👤';
      ?>
      <tr>
        <td class="c-muted fs-xs"><?= $off+$i+1 ?></td>
        <td>
          <div class="fla gap-2">
            <div style="width:36px;height:36px;border-radius:50%;background:var(--navy);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px;flex-shrink:0"><?= $ini ?></div>
            <div><div class="fw-6" style="font-size:13.5px"><?= h($r['nama']) ?></div><div class="fs-xs c-muted"><?= h($r['email']) ?></div></div>
          </div>
        </td>
        <td class="mono"><?= h($r['nik']) ?></td>
        <td><span class="badge badge-<?= $roleColor ?>"><?= $roleIcon ?> <?= ucfirst($r['role']) ?></span></td>
        <td class="fs-sm"><?= h($r['no_hp']??'—') ?></td>
        <td>
          <form method="POST" style="display:inline">
            <input type="hidden" name="_csrf" value="<?= csrfToken() ?>">
            <input type="hidden" name="act" value="toggle">
            <input type="hidden" name="uid" value="<?= $r['id'] ?>">
            <select name="status" class="form-control" style="padding:4px 8px;font-size:12px;width:auto" onchange="this.form.submit()" <?= $r['id']===$me['id']?'disabled':'' ?>>
              <option value="aktif"    <?= $r['status']==='aktif'   ?'selected':'' ?>>✅ Aktif</option>
              <option value="nonaktif" <?= $r['status']==='nonaktif'?'selected':'' ?>>⏸️ Nonaktif</option>
              <option value="suspend"  <?= $r['status']==='suspend' ?'selected':'' ?>>🚫 Suspend</option>
            </select>
          </form>
        </td>
        <td class="tc">
          <?php if($r['role']==='pemohon'): ?>
          <a href="permohonan.php?q=<?= urlencode($r['nama']) ?>" style="font-weight:800;color:var(--blue)"><?= $r['tp'] ?></a>
          <?php else: ?><span class="c-muted">—</span><?php endif; ?>
        </td>
        <td class="fs-xs c-muted"><?= $r['last_login']?tgl($r['last_login'],'d/m/Y H:i'):'Belum pernah' ?></td>
        <td>
          <form method="POST" style="display:inline" onsubmit="return confirm('Reset password akun ini?')">
            <input type="hidden" name="_csrf" value="<?= csrfToken() ?>"><input type="hidden" name="act" value="reset_pw"><input type="hidden" name="uid" value="<?= $r['id'] ?>">
            <button class="btn btn-warning btn-sm btn-icon" title="Reset Password">🔑</button>
          </form>
        </td>
      </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <?php if($pages>1): ?>
  <div style="padding:14px 20px;display:flex;align-items:center;justify-content:space-between">
    <div class="fs-sm c-muted">Tampil <?= $off+1 ?>–<?= min($off+$per,$total) ?> dari <?= $total ?></div>
    <div class="pager">
      <?php for($i=max(1,$pg-2);$i<=min($pages,$pg+2);$i++): ?>
      <div class="pager-item <?= $i===$pg?'active':'' ?>"><a href="?rf=<?= $rf ?>&q=<?= urlencode($q) ?>&pg=<?= $i ?>"><?= $i ?></a></div>
      <?php endfor; ?>
    </div>
  </div>
  <?php endif; ?>
</div>

<!-- Modal Add User -->
<div class="modal-bg" id="modalAdd">
  <div class="modal-box">
    <div class="modal-head"><div class="modal-title">➕ Tambah Pengguna Baru</div><button class="modal-close" onclick="closeModal('modalAdd')">×</button></div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="_csrf" value="<?= csrfToken() ?>"><input type="hidden" name="act" value="add">
        <div class="form-row form-row-2">
          <div class="form-group col-2"><label class="form-label">Nama Lengkap <span class="req">*</span></label><input type="text" name="nama" class="form-control" required placeholder="Nama sesuai KTP"></div>
          <div class="form-group"><label class="form-label">NIK (16 digit) <span class="req">*</span></label><input type="text" name="nik" class="form-control" required maxlength="16" pattern="\d{16}" placeholder="3275…"></div>
          <div class="form-group"><label class="form-label">Role <span class="req">*</span></label>
            <select name="role" class="form-control" required><option value="pemohon">👤 Pemohon</option><option value="petugas">👷 Petugas</option><option value="admin">👑 Admin</option></select>
          </div>
          <div class="form-group"><label class="form-label">Email <span class="req">*</span></label><input type="email" name="email" class="form-control" required placeholder="email@domain.com"></div>
          <div class="form-group"><label class="form-label">No. HP</label><input type="tel" name="no_hp" class="form-control" placeholder="08xx-xxxx-xxxx"></div>
          <div class="form-group col-2"><label class="form-label">Password Awal <span class="req">*</span></label><input type="text" name="password" class="form-control" required value="Admin@123"><div class="form-hint">Password akan dikirim via email. Minta pengguna segera menggantinya.</div></div>
        </div>
        <div class="alert alert-info"><span>📧</span> Email sambutan dengan kredensial login akan otomatis dikirim ke pengguna baru.</div>
      </div>
      <div class="modal-foot"><button type="button" class="btn btn-ghost" onclick="closeModal('modalAdd')">Batal</button><button type="submit" class="btn btn-primary">Buat Akun & Kirim Email</button></div>
    </form>
  </div>
</div>
<script>let _qt2;function liveQ2(v){clearTimeout(_qt2);_qt2=setTimeout(()=>{location.href='?rf=<?= urlencode($rf) ?>&q='+encodeURIComponent(v)},550);}</script>
<?php require_once 'layout-foot.php'; ?>
