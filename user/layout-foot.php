</div><!-- /user-content -->

<footer style="background:var(--navy);color:rgba(255,255,255,.5);text-align:center;padding:16px;font-size:12.5px;margin-top:40px">
  <p>© <?= date('Y') ?> SIPRTLH — <?= setting('instansi','Dinas Perumahan dan Kawasan Permukiman') ?></p>
  <p style="margin-top:3px">Butuh bantuan? <a href="mailto:<?= setting('email_instansi','admin@siprtlh.go.id') ?>" style="color:rgba(255,255,255,.7)"><?= setting('email_instansi','admin@siprtlh.go.id') ?></a> | <?= setting('telp_instansi','(021) 3456-7890') ?></p>
</footer>

<div class="toast-dock" id="toastDock"></div>

<script>
function toggleDD(id){
  document.querySelectorAll('.dropdown').forEach(d=>{if(d.id!==id)d.classList.remove('open')});
  document.getElementById(id).classList.toggle('open');
}
document.addEventListener('click',e=>{
  if(!e.target.closest('.dropdown')) document.querySelectorAll('.dropdown').forEach(d=>d.classList.remove('open'));
});
function openModal(id){const m=document.getElementById(id);if(m){m.classList.add('open');document.body.style.overflow='hidden';}}
function closeModal(id){const m=document.getElementById(id);if(m){m.classList.remove('open');document.body.style.overflow='';}}
document.addEventListener('keydown',e=>{if(e.key==='Escape') document.querySelectorAll('.modal-bg.open').forEach(m=>{m.classList.remove('open');document.body.style.overflow='';});});
document.addEventListener('click',e=>{if(e.target.classList.contains('modal-bg'))closeModal(e.target.id)});
function toast(title,msg='',type='info'){
  const icons={success:'✅',danger:'❌',warning:'⚠️',info:'ℹ️'};
  const t=document.createElement('div');t.className=`toast t-${type}`;
  t.innerHTML=`<span class="toast-icon">${icons[type]||'ℹ️'}</span><div class="toast-body"><div class="toast-ttl">${title}</div>${msg?`<div class="toast-msg">${msg}</div>`:''}</div><span class="toast-cls" onclick="this.closest('.toast').remove()">×</span>`;
  document.getElementById('toastDock').prepend(t);
  setTimeout(()=>{t.style.transition='opacity .3s,transform .3s';t.style.opacity='0';t.style.transform='translateX(20px)';setTimeout(()=>t.remove(),300)},4500);
}
async function markRead(id){try{await fetch('<?= BASE_URL ?>/api/notif.php?action=read&id='+id,{method:'POST'});}catch(e){}}
</script>
</body>
</html>
