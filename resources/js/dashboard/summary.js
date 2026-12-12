import {byId,request,isObject,finite,stateOf,stateLabel,timestamp,el,metaText} from './api.js';
const keys=['level_4','level_3','level_2','level_1','ven_24h','vona_24h','quakes_7d','landslides_30d'];
export function normalizeCounts(data){if(!isObject(data.counts))throw new Error('Ringkasan tidak valid');return Object.fromEntries(keys.map(k=>[k,Number.isInteger(data.counts[k])&&data.counts[k]>=0?data.counts[k]:null]));}
export function startSummary(){
 const header=byId('raksa-global-freshness');if(!header)return;
 let result=null,busy=false,failed=false,disposed=false,controller=null;
 const status=byId('raksa-summary-status'),highlights=byId('raksa-summary-highlights');
 function render(){const state=failed&&result&&stateOf(result.meta)==='LIVE'?'DEGRADED':stateOf(result?.meta);const visible=state!=='EXPIRED_CACHE'&&state!=='UNAVAILABLE';
 header.dataset.state=state;byId('raksa-global-state').textContent=stateLabel(state);byId('raksa-global-time').textContent=`PVMBG: ${timestamp(result?.meta.official_published_at)} | Sinkronisasi: ${timestamp(result?.meta.server_synced_at)}`;
 if(!status)return;status.textContent=stateLabel(state);status.classList.toggle('raksa-alert-warning',state!=='LIVE');status.classList.toggle('raksa-alert-info',state==='LIVE');
 for(const k of keys){const n=byId(`raksa-count-${k}`);if(n)n.textContent=visible?String(result.counts[k]??'—'):'—';}
 byId('raksa-summary-meta').textContent=metaText(result?.meta);
 if(highlights){const items=visible&&Array.isArray(result.data.latest_highlights)?result.data.latest_highlights.slice(0,5):[];const lines=items.map(x=>typeof x==='string'?x:typeof x?.title==='string'?x.title:typeof x?.label==='string'?x.label:null).filter(Boolean);const signature=JSON.stringify(lines);if(highlights.dataset.signature!==signature){highlights.replaceChildren(...(lines.length?lines:['Belum ada sorotan yang dapat ditampilkan.']).map(t=>el('li',t)));highlights.dataset.signature=signature;}}
 }
 async function refresh(){if(busy||disposed)return;busy=true;controller=new AbortController();const btn=byId('raksa-summary-refresh');if(btn)btn.disabled=true;try{const r=await request('summary',{signal:controller.signal});result={...r,counts:normalizeCounts(r.data)};failed=false;}catch{failed=true;}finally{busy=false;if(!disposed){render();if(btn)btn.disabled=false;}}}
 byId('raksa-summary-refresh')?.addEventListener('click',refresh);const timer=setInterval(()=>{if(!document.hidden)refresh();},180000);const age=setInterval(render,15000);
 window.addEventListener('pagehide',e=>{if(!e.persisted){disposed=true;controller?.abort();clearInterval(timer);clearInterval(age);}});refresh();
}
