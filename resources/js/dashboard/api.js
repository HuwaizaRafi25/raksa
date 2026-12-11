import { freshness } from '../maps/hazardData.js';
export const byId = id => document.getElementById(id);
export const isObject = x => !!x && typeof x === 'object' && !Array.isArray(x);
export const finite = x => typeof x === 'number' && Number.isFinite(x);
export const validLocation = (lat,lon) => finite(lat)&&finite(lon)&&lat>=-11.5&&lat<=6.5&&lon>=94.5&&lon<=141.5;
export const validAdm4 = x => typeof x==='string' && /^\d{2}\.\d{2}\.\d{2}\.\d{4}$/.test(x);
export const validId = x => typeof x==='string' && /^[A-Za-z0-9_-]{1,100}$/.test(x);
export const timestamp = x => typeof x==='string'&&Number.isFinite(Date.parse(x))?x:'—';
export const label = x => typeof x==='string'&&x.trim()?x:'Belum tersedia';
export const analysisLabel='Analisis Pendukung Lokal RAKSA — Bukan Status Resmi PVMBG';
export const officialLabel='Sumber data resmi: MAGMA Indonesia, PVMBG';
export const disclaimer='Aplikasi RAKSA bukan merupakan kanal peringatan resmi PVMBG. Ikuti arahan resmi PVMBG dan BPBD setempat.';
export function stateOf(meta,now=Date.now()) {
    if(!meta)return 'UNAVAILABLE';
    const age=Math.max(meta.age_seconds+(now-meta.receivedAt)/1000,(now-Date.parse(meta.server_synced_at))/1000);
    return meta.state==='EXPIRED_CACHE'||age>3600?'EXPIRED_CACHE':meta.state==='LIVE'&&age<=900?'LIVE':'DEGRADED';
}
export const stateLabel = state => ({LIVE:'LIVE — snapshot server',DEGRADED:'CACHE — bukan data terkini',EXPIRED_CACHE:'Cache kedaluwarsa — jangan dijadikan dasar keputusan',UNAVAILABLE:'Data belum tersedia'})[state]||'Data belum tersedia';
export async function request(path,{params={},signal,method='GET',body,withFreshness=true}={}) {
    const url=new URL(`/api/v1/raksa/${path}`,location.origin);
    for(const [k,v] of Object.entries(params))url.searchParams.set(k,String(v));
    const ctl=new AbortController();const abort=()=>ctl.abort();
    if(signal?.aborted)ctl.abort();else signal?.addEventListener('abort',abort,{once:true});
    const timer=setTimeout(abort,15000);
    try {
        const res=await fetch(url,{method,signal:ctl.signal,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json',...(body?{'Content-Type':'application/json'}:{})},...(body?{body:JSON.stringify(body)}:{})});
        if(!res.ok)throw new Error(`HTTP ${res.status}`);
        const data=await res.json();if(!isObject(data))throw new Error('Respons bukan objek');
        let meta=null;
        if(withFreshness)meta={...freshness(data.freshness,res.headers.get('X-Data-Stale')),receivedAt:Date.now()};
        return {data,meta};
    }finally{clearTimeout(timer);signal?.removeEventListener('abort',abort);}
}
export function el(tag,text,cls){const node=document.createElement(tag);if(text!==undefined)node.textContent=text;if(cls)node.className=cls;return node;}
export function field(value,depth=0){
    if(value===null||value===undefined||value==='')return 'Belum tersedia';
    if(typeof value==='string')return value;
    if(finite(value))return String(value);
    if(typeof value==='boolean')return value?'Ya':'Tidak';
    if(depth>=5)return '[Detail bertingkat — lihat sumber resmi]';
    if(Array.isArray(value))return value.length?value.map(v=>field(v,depth+1)).join('\n'):'Tidak ada rincian dalam respons';
    if(isObject(value))return Object.keys(value).length?Object.entries(value).map(([k,v])=>`${k}: ${field(v,depth+1)}`).join('\n'):'Tidak ada rincian dalam respons';
    return 'Belum tersedia';
}
export function addField(parent,title,value){const block=el('div',undefined,'rounded-raksa-md border border-border-default p-3 min-w-0');block.append(el('h3',title,'text-sm font-semibold'),el('p',field(value),'text-sm whitespace-pre-wrap break-words'));parent.append(block);}
export function metaText(meta){return `${officialLabel}\nPublikasi resmi: ${timestamp(meta?.official_published_at)}\nSinkronisasi server: ${timestamp(meta?.server_synced_at)}\n${disclaimer}`;}
export function renderMeta(banner,meta,override){const state=override||stateOf(meta);banner.dataset.state=state;banner.classList.toggle('raksa-alert-warning',state!=='LIVE');banner.classList.toggle('raksa-alert-info',state==='LIVE');banner.textContent=stateLabel(state);return state;}
