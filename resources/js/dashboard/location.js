import {byId,request,validAdm4,validLocation,el,stateOf} from './api.js';
import {normalizeAudit,renderAudit,speakAudit} from './audit.js';
export function startLocation(){
 const input=byId('raksa-village-search');if(!input)return;
 const results=byId('raksa-village-results'),status=byId('raksa-location-help'),gps=byId('raksa-gps-trigger'),pick=byId('raksa-map-pick'),form=byId('raksa-coordinate-form'),lat=byId('raksa-lat'),lon=byId('raksa-lon');
 let searchController,auditController,searchSeq=0,auditSeq=0,timer,engine,pickMode=false,result=null,lastState='UNAVAILABLE',disposed=false;
 const message=t=>status.textContent=t;
 function stopPick(){pickMode=false;pick.setAttribute('aria-pressed','false');}
 function resetSearch(){clearTimeout(timer);searchSeq++;searchController?.abort();results.replaceChildren();}
 function cancelAudit(){auditSeq++;auditController?.abort();result=null;lastState='UNAVAILABLE';window.speechSynthesis?.cancel();renderAudit(null);}
 async function audit(params){
    stopPick();resetSearch();cancelAudit();const id=auditSeq;const ctl=new AbortController();auditController=ctl;message('Memeriksa lokasi melalui server RAKSA…');
    try{const response=await request('audit-location',{params,signal:ctl.signal});if(id!==auditSeq||disposed)return;result={...response,data:normalizeAudit(response.data)};lastState=stateOf(result.meta);renderAudit(result);const p=result.data.location;lat.value=p.lat;lon.value=p.lon;message(lastState==='LIVE'?'Rapor lokasi diterima. Periksa panel Rapor 4 Bahaya.':'Rapor diterima tetapi tidak terkini. Periksa peringatan pada rapor.');
    if(engine&&lastState!=='EXPIRED_CACHE'){try{engine.map.jumpTo({center:[p.lon,p.lat],zoom:Math.max(9,engine.map.getZoom())});}catch{/* Rapor tetap tersedia meski peta gagal bergerak. */}}
    window.dispatchEvent(new CustomEvent('raksa:audit-ready',{detail:{location:{lat:p.lat,lon:p.lon},freshness:lastState}}));
    }catch{if(id!==auditSeq||disposed)return;message('Rapor belum tersedia. Jika desa gagal diresolusi, gunakan GPS, titik peta atau koordinat manual. Ketiadaan data bukan tanda aman.');}
 }
 input.addEventListener('input',()=>{resetSearch();const q=input.value.trim();if(q.length<3){message('Ketik minimal 3 karakter nama desa.');return;}const id=searchSeq;timer=setTimeout(async()=>{const ctl=new AbortController();searchController=ctl;message('Mencari desa…');try{const {data}=await request('villages',{params:{q},signal:ctl.signal,withFreshness:false});if(id!==searchSeq||disposed)return;if(!Array.isArray(data.items))throw new Error();const items=data.items.filter(x=>validAdm4(x?.adm4_code)&&typeof x.label==='string'&&x.label.trim()).slice(0,15);for(const item of items){const b=el('button',item.label,'raksa-btn raksa-btn-secondary text-left w-full justify-start');b.type='button';b.addEventListener('click',()=>{input.value=item.label;audit({adm4:item.adm4_code});});results.append(b);}message(items.length?'Pilih desa dari hasil pencarian.':'Tidak ada hasil. Coba nama lain atau gunakan koordinat.');}catch{if(id===searchSeq&&!disposed)message('Pencarian desa belum tersedia. Gunakan GPS atau koordinat manual.');}},400);});
 gps.addEventListener('click',()=>{if(!navigator.geolocation){message('GPS tidak didukung browser.');return;}stopPick();resetSearch();cancelAudit();const id=auditSeq;message('Menunggu izin lokasi GPS…');navigator.geolocation.getCurrentPosition(p=>{if(id!==auditSeq||disposed)return;const {latitude:a,longitude:b}=p.coords;if(!validLocation(a,b)){message('Koordinat GPS di luar cakupan Indonesia.');return;}audit({lat:a,lon:b});},()=>{if(id===auditSeq&&!disposed)message('GPS tidak tersedia atau izin ditolak. Gunakan pencarian desa atau koordinat.');},{enableHighAccuracy:false,timeout:12000,maximumAge:0});});
 form.addEventListener('submit',e=>{e.preventDefault();const a=lat.value.trim(),b=lon.value.trim();if(!a||!b||!validLocation(Number(a),Number(b))){message('Koordinat harus berada di cakupan Indonesia.');return;}audit({lat:Number(a),lon:Number(b)});});
 pick.addEventListener('click',()=>{pickMode=!pickMode;pick.setAttribute('aria-pressed',String(pickMode));message(pickMode?'Ketuk titik rumah pada peta.':'Pemilihan titik peta dibatalkan.');});
 const onReady=e=>{engine=e.detail;pick.disabled=false;engine.map.on('click',onClick);};
 function onClick(e){if(!pickMode)return;const a=e.lngLat.lat,b=e.lngLat.lng;if(!validLocation(a,b)){message('Pilih titik dalam cakupan Indonesia.');return;}audit({lat:a,lon:b});}
 window.addEventListener('raksa:map-ready',onReady);byId('raksa-audit-speak').addEventListener('click',()=>speakAudit(result));byId('raksa-audit-stop').addEventListener('click',()=>window.speechSynthesis?.cancel());
 const age=setInterval(()=>{const state=stateOf(result?.meta);if(state!==lastState){lastState=state;window.speechSynthesis?.cancel();renderAudit(result);}},10000);
 window.addEventListener('pagehide',e=>{if(!e.persisted){disposed=true;resetSearch();auditController?.abort();clearInterval(age);window.removeEventListener('raksa:map-ready',onReady);window.speechSynthesis?.cancel();}});
}
