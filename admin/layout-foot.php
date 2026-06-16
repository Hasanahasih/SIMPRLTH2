  </div><!-- /page-body -->
</div><!-- /main-col -->
</div><!-- /app-shell -->

<!-- Toast Dock -->
<div class="toast-dock" id="toastDock"></div>

<script>
// ── Sidebar Toggle ─────────────────────────────────────────────────────────
function toggleSidebar(){
  const sb = document.getElementById('sidebar');
  sb.classList.toggle('mob-open');
}

// ── Dropdown Toggle ────────────────────────────────────────────────────────
function toggleDD(id){
  document.querySelectorAll('.dropdown').forEach(d=>{if(d.id!==id)d.classList.remove('open')});
  document.getElementById(id).classList.toggle('open');
}
document.addEventListener('click',e=>{
  if(!e.target.closest('.dropdown')) document.querySelectorAll('.dropdown').forEach(d=>d.classList.remove('open'));
});

// ── Modal ──────────────────────────────────────────────────────────────────
function openModal(id){const m=document.getElementById(id);if(m){m.classList.add('open');document.body.style.overflow='hidden';}}
function closeModal(id){const m=document.getElementById(id);if(m){m.classList.remove('open');document.body.style.overflow='';}}
document.addEventListener('keydown',e=>{
  if(e.key==='Escape') document.querySelectorAll('.modal-bg.open').forEach(m=>{m.classList.remove('open');document.body.style.overflow='';});
});
document.addEventListener('click',e=>{if(e.target.classList.contains('modal-bg'))closeModal(e.target.id)});

// ── Toast ──────────────────────────────────────────────────────────────────
function toast(title,msg='',type='info'){
  const icons={success:'✅',danger:'❌',warning:'⚠️',info:'ℹ️'};
  const t=document.createElement('div');
  t.className=`toast t-${type}`;
  t.innerHTML=`<span class="toast-icon">${icons[type]||'ℹ️'}</span>
    <div class="toast-body"><div class="toast-ttl">${title}</div>${msg?`<div class="toast-msg">${msg}</div>`:''}</div>
    <span class="toast-cls" onclick="this.closest('.toast').remove()">×</span>`;
  document.getElementById('toastDock').prepend(t);
  setTimeout(()=>{t.style.transition='opacity .3s,transform .3s';t.style.opacity='0';t.style.transform='translateX(20px)';setTimeout(()=>t.remove(),300)},4500);
}

// ── Notifikasi ─────────────────────────────────────────────────────────────
async function markNotifRead(id){
  try{await fetch('<?= BASE_URL ?>/api/notif.php?action=read&id='+id,{method:'POST'});}catch(e){}
}
async function markAllRead(){
  const r=await fetch('<?= BASE_URL ?>/api/notif.php?action=read_all',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'user_id=<?= $me['id'] ?>'});
  const d=await r.json();
  if(d.ok){document.querySelectorAll('.notif-dot,.tb-notif-dot').forEach(el=>el.remove());toast('Notifikasi','Semua ditandai dibaca.','success');toggleDD('ddNotif');}
}

// ── Confirm Delete ─────────────────────────────────────────────────────────
function confirmDel(url,nama){
  if(confirm(`Hapus "${nama}"?\nTindakan ini tidak dapat dibatalkan.`)) window.location.href=url;
}

// ── Table search ───────────────────────────────────────────────────────────
function liveSearch(q,tblId){
  document.querySelectorAll('#'+tblId+' tbody tr').forEach(r=>{
    r.style.display=r.textContent.toLowerCase().includes(q.toLowerCase())?'':'none';
  });
}

// ── Number format ──────────────────────────────────────────────────────────
function rp(n){return'Rp '+Number(n).toLocaleString('id-ID')}
</script>
</body>
</html>
