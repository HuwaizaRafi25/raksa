import {MAX_WATCH,validCoordinates,validAdm4,upsertWatch,removeWatch} from './schema.js';
import {request} from '../dashboard/api.js';
export function mountWatchlist(root,ctx){
    const $=s=>root.querySelector(s),form=$('[data-watch-form]'),fields=$('[data-watch-fields]'),list=$('[data-watch-list]'),results=$('[data-watch-results]'),help=$('[data-watch-help]'),label=$('#rp-label'),village=$('#rp-village'),lat=$('#rp-lat'),lon=$('#rp-lon'),cancel=$('[data-watch-cancel]');
    let editing=null,adm4='',timer,ctl,seq=0,busy=false;
    const message=s=>help.textContent=s;
    const setAdm4=v=>{adm4=v;$('[data-watch-adm4]').textContent='ADM4: '+(v||'belum diketahui');};
    const cancelSearch=()=>{seq++;clearTimeout(timer);ctl?.abort();results.replaceChildren();};
    function resetForm(){cancelSearch();form.reset();editing=null;setAdm4('');cancel.hidden=true;$('[data-watch-legend]').textContent='Tambah titik pantau';message('');}
    function edit(item){if(busy)return;resetForm();editing=item.slot;label.value=item.label;lat.value=item.lat;lon.value=item.lon;setAdm4(item.adm4);cancel.hidden=false;$('[data-watch-legend]').textContent=`Edit titik ${item.slot}`;render(ctx.state);label.focus();}
    function button(text,fn){const b=document.createElement('button');b.type='button';b.className='raksa-btn raksa-btn-secondary';b.textContent=text;b.addEventListener('click',fn);return b;}
    function render(state){
        list.replaceChildren();$('[data-watch-count]').textContent=`${state.watchlist.length} / ${MAX_WATCH}`;
        if(!state.watchlist.length){const p=document.createElement('p');p.textContent='Belum ada titik pantau tersimpan.';list.append(p);}
        for(const item of state.watchlist){const row=document.createElement('div');row.className='rp-watch-row';const text=document.createElement('div');const name=document.createElement('strong');name.textContent=`${item.slot}. ${item.label}`;const coords=document.createElement('p');coords.className='text-sm';coords.textContent=`${item.lat}, ${item.lon} · ADM4: ${item.adm4||'belum diketahui'}`;text.append(name,coords);const actions=document.createElement('div');actions.className='flex flex-wrap gap-2';actions.append(button('Edit',()=>edit(item)),button('Hapus',async()=>{if(busy||!confirm(`Hapus titik pantau ${item.slot}?`))return;try{await ctx.change(s=>removeWatch(s,item.slot));resetForm();render(ctx.state);}catch{message('Titik gagal dihapus.');}}));row.append(text,actions);list.append(row);}
        fields.disabled=busy||!ctx.ready;$('[data-watch-save]').disabled=busy||(!editing&&state.watchlist.length>=MAX_WATCH);
        if(state.watchlist.length>=MAX_WATCH&&!editing)message('Lima lokasi sudah tersimpan. Edit atau hapus lokasi untuk menambah.');
    }
    cancel.addEventListener('click',()=>{resetForm();render(ctx.state);});
    [lat,lon].forEach(e=>e.addEventListener('input',()=>{cancelSearch();setAdm4('');}));
    village.addEventListener('input',()=>{
        cancelSearch();const q=village.value.trim();if(q.length<3){message('Ketik minimal 3 karakter.');return;}const id=seq;
        timer=setTimeout(async()=>{ctl=new AbortController();message('Mencari desa…');try{const {data}=await request('villages',{params:{q},signal:ctl.signal,withFreshness:false});if(id!==seq)return;const items=Array.isArray(data.items)?data.items.filter(x=>validAdm4(x?.adm4_code)&&typeof x.label==='string').slice(0,15):[];for(const item of items){results.append(button(item.label,async()=>{cancelSearch();const selected=seq;ctl=new AbortController();message('Meresolusi koordinat desa…');try{const {data}=await request('audit-location',{params:{adm4:item.adm4_code},signal:ctl.signal});if(selected!==seq)return;const l=data.location;if(!validCoordinates(l?.lat,l?.lon))throw Error();lat.value=l.lat;lon.value=l.lon;setAdm4(item.adm4_code);village.value=item.label;message('Koordinat desa siap disimpan. Ini bukan penilaian tingkat bahaya.');}catch{if(selected===seq)message('Resolusi desa gagal. Masukkan koordinat manual atau GPS.');}}));}message(items.length?'Pilih desa.':'Desa tidak ditemukan.');}catch{if(id===seq)message('Pencarian tidak tersedia. Gunakan koordinat manual atau GPS.');}},400);
    });
    $('[data-watch-gps]').addEventListener('click',()=>{cancelSearch();const id=seq;if(!navigator.geolocation){message('GPS tidak didukung.');return;}message('Menunggu izin lokasi…');navigator.geolocation.getCurrentPosition(p=>{if(id!==seq)return;const a=p.coords.latitude,b=p.coords.longitude;if(!validCoordinates(a,b)){message('Koordinat di luar cakupan Indonesia.');return;}lat.value=a;lon.value=b;setAdm4('');message('GPS siap. Periksa koordinat sebelum menyimpan.');},()=>{if(id===seq)message('GPS gagal atau izin ditolak. Gunakan koordinat manual.');},{timeout:12000,maximumAge:0});});
    form.addEventListener('submit',async e=>{e.preventDefault();if(!ctx.ready||busy||!form.reportValidity())return;cancelSearch();const a=lat.value,b=lon.value;if(!a||!b||!validCoordinates(Number(a),Number(b))){message('Koordinat tidak valid.');return;}const targetSlot=editing, name=label.value, code=adm4;busy=true;render(ctx.state);try{const isEdit=targetSlot!==null;await ctx.change(s=>{const slot=targetSlot??[1,2,3,4,5].find(k=>!s.watchlist.some(x=>x.slot===k));return upsertWatch(s,{slot,label:name,lat:Number(a),lon:Number(b),adm4:code},isEdit);});resetForm();message('Lokasi tersimpan di perangkat.');}catch(e){message(e.message||'Gagal menyimpan lokasi.');}finally{busy=false;render(ctx.state);}});
    return {render,reset:resetForm};
}
