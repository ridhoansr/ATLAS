document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('atlasQuickExpenseModal');
    if (!modalEl) return;
    const form = document.getElementById('atlasQuickExpenseForm');
    const kategori = document.getElementById('atlasQuickCategory');
    const subkategori = document.getElementById('atlasQuickSubcategory');
    const submit = document.getElementById('atlasQuickSubmit');
    const csrfName = document.querySelector('meta[name="csrf-name"]')?.content;
    const toast = (message, type='success') => {
        if (window.Swal) Swal.fire({toast:true,position:'top',showConfirmButton:false,timer:2600,icon:type,title:message});
        else console.error(message);
    };
    let dataLoaded = false;
    function refreshCsrf(hash) { if (!hash || !csrfName) return; const field=form.querySelector(`[name="${CSS.escape(csrfName)}"]`); if(field) field.value=hash; }
    function renderSubcategories(categoryId) {
        const selected = subkategori.value;
        subkategori.innerHTML = '<option value="">Tanpa subkategori</option>';
        const subs = JSON.parse(subkategori.dataset.items || '[]');
        subs.filter(item => String(item.category_id) === String(categoryId)).forEach(item => {
            const option=document.createElement('option'); option.value=item.id; option.textContent=item.name;
            if(String(item.id)===selected) option.selected=true; subkategori.appendChild(option);
        });
    }
    async function loadData() {
        if (dataLoaded) return;
        kategori.innerHTML='<option value="">Memuat kategori...</option>';
        try {
            const response=await fetch(form.dataset.dataUrl,{headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},credentials:'same-origin'});
            const result=await response.json();
            if(!response.ok || !result.berhasil) throw new Error(result.pesan || 'Kategori gagal dimuat.');
            kategori.innerHTML='<option value="">Pilih kategori</option>';
            result.kategori.forEach(item=>{const option=document.createElement('option');option.value=item.id;option.textContent=item.name;kategori.appendChild(option);});
            subkategori.dataset.items=JSON.stringify(result.subkategori || []); dataLoaded=true;
            refreshCsrf(result.csrfHash);
        } catch(error) { kategori.innerHTML='<option value="">Kategori tidak tersedia</option>'; toast(error.message,'error'); }
    }
    modalEl.addEventListener('show.bs.modal', function () {
        form.reset(); const now=new Date(); document.getElementById('atlasQuickDate').value=new Date(now.getTime()-now.getTimezoneOffset()*60000).toISOString().slice(0,10);
        loadData();
    });
    kategori.addEventListener('change',()=>renderSubcategories(kategori.value));
    form.addEventListener('submit',async function(event){
        event.preventDefault();
        if(!form.reportValidity()) return;
        submit.disabled=true; submit.innerHTML='<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...';
        try {
            const response=await fetch(form.action,{method:'POST',body:new FormData(form),headers:{'X-Requested-With':'XMLHttpRequest','Accept':'application/json'},credentials:'same-origin'});
            const result=await response.json(); refreshCsrf(result.csrfHash);
            if(!response.ok || !result.berhasil) throw new Error(result.pesan || 'Pengeluaran gagal disimpan.');
            bootstrap.Modal.getOrCreateInstance(modalEl).hide(); toast(result.pesan || 'Pengeluaran berhasil disimpan.');
            window.setTimeout(()=>window.location.reload(),1500);
        } catch(error) { toast(error.message,'error'); }
        finally { submit.disabled=false; submit.innerHTML='<i class="bi bi-check2-circle me-2"></i>Simpan Pengeluaran'; }
    });
    const installButton=document.getElementById('atlasInstallPwa'); let installPrompt=null;
    window.addEventListener('beforeinstallprompt',event=>{event.preventDefault();installPrompt=event;if(installButton)installButton.hidden=false;});
    if(installButton) installButton.addEventListener('click',async()=>{if(!installPrompt)return;installPrompt.prompt();await installPrompt.userChoice;installPrompt=null;installButton.hidden=true;});
});
