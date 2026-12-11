import {byId,isObject,validLocation,field,addField,renderMeta,metaText,stateOf,analysisLabel,el,finite} from './api.js';
export function normalizeAudit(data){
 const loc=data?.location;
 if(!isObject(loc)||!validLocation(loc.lat,loc.lon??loc.lng)||!isObject(data.official_pvmbg_zones))throw new Error('Kontrak audit lokasi tidak valid');
 if(loc.lon!=null&&loc.lng!=null&&loc.lon!==loc.lng)throw new Error('Koordinat tidak konsisten');
 return {...data,location:{...loc,lon:loc.lon??loc.lng}};
}
export function renderAudit(result){
 const panel=byId('raksa-citizen-report');if(!panel)return;
 const banner=byId('raksa-audit-state'),content=byId('raksa-audit-content');const state=renderMeta(banner,result?.meta);
 content.replaceChildren();byId('raksa-audit-meta').textContent=metaText(result?.meta);
 const speak=byId('raksa-audit-speak');speak.disabled=true;
 if(!result||state==='EXPIRED_CACHE'){content.append(el('p',result?'Rapor kedaluwarsa. Periksa kembali lokasi.':'Belum ada rapor lokasi yang dapat ditampilkan. Ketiadaan data bukan tanda aman.'));return;}
 const d=result.data,z=d.official_pvmbg_zones,l=d.location;
 content.append(el('h3',[l.village_name,l.regency,l.province].filter(x=>typeof x==='string'&&x).join(', ')||'Lokasi yang diperiksa','font-semibold'),el('p',`${l.lat.toFixed(5)}, ${l.lon.toFixed(5)}`,'raksa-mono text-sm'));
 const official=el('section',undefined,'space-y-2');official.append(el('h3','Zona resmi PVMBG','font-semibold'));
 for(const [title,key] of [['Gunung api — KRB','volcano_krb'],['Gempa bumi — KRB','earthquake_krb'],['Tsunami — KRB','tsunami_krb'],['Gerakan tanah — ZKGT','ground_movement_zkgt']])addField(official,title,z[key]);
 content.append(official);
 if(z.volcano_advisory!=null){const block=el('section',undefined,'raksa-alert raksa-alert-warning');block.append(el('h3','Pemodelan / Prakiraan Sementara — bukan KRB resmi','font-semibold'),el('p',field(z.volcano_advisory),'whitespace-pre-wrap break-words text-sm'));content.append(block);}
 const near=el('section',undefined,'space-y-2');near.append(el('h3','Kejadian dan gunung api terdekat','font-semibold'));
 const v=d.nearest_volcano,q=d.nearest_recent_quake;
 if(isObject(v)){addField(near,'Gunung api terdekat',{name:v.name,status_label:v.status_label,distance_km:v.distance_km,in_official_radius:v.in_official_radius});}else addField(near,'Gunung api terdekat',null);
 if(isObject(q)){addField(near,'Gempa terdekat dalam data',{title:q.title,magnitude:q.magnitude,depth_km:q.depth_km,surface_distance_km:q.surface_distance_km,hypocenter_km:q.hypocenter_km});}else addField(near,'Gempa terdekat dalam data',null);
 content.append(near);
 const local=el('section',undefined,'space-y-2');local.append(el('h3',analysisLabel,'raksa-disclaimer font-semibold'));const w=d.weather_and_compound;
 if(isObject(w)){const score=Number.isInteger(w.rain_slope_score_1_to_5)&&w.rain_slope_score_1_to_5>=1&&w.rain_slope_score_1_to_5<=5?w.rain_slope_score_1_to_5:null;addField(local,'Indeks hujan–lereng (skala 1–5)',{score,label:w.rain_slope_label,rain_1h_mm:w.rain_1h_mm,rain_24h_mm:w.rain_24h_mm,slope_deg:w.slope_deg,elevation_m:w.elevation_m,wind_speed_kmh:w.wind_speed_kmh,wind_to_deg:w.wind_to_deg});if(w.disclaimer)local.append(el('p',field(w.disclaimer),'text-xs'));}else addField(local,'Indeks hujan–lereng',null);
 if(isObject(v))addField(local,'Estimasi sektor abu',{in_ash_plume_sector:v.in_ash_plume_sector,ash_eta_minutes:v.ash_eta_minutes});
 if(isObject(q))addField(local,'Estimasi selisih kedatangan gelombang S–P (detik) — bukan hitung mundur peringatan',q.sp_lead_time_sec);
 local.append(el('p','Pelengkap: BMKG dan Open-Meteo (CC BY 4.0). Estimasi tidak menjamin keselamatan.','text-xs'));content.append(local);
 const actions=Array.isArray(d.citizen_actions_3_steps)?d.citizen_actions_3_steps.filter(x=>typeof x==='string'&&x.trim()):[];
 if(state==='LIVE'&&actions.length===3){const section=el('section',undefined,'space-y-2');section.append(el('h3','Panduan tindakan pendukung RAKSA','font-semibold'));const list=el('ol',undefined,'list-decimal pl-5 space-y-1');list.append(...actions.map(x=>el('li',x,'text-sm')));section.append(list);content.append(section);speak.disabled=!(('speechSynthesis' in window)&&('SpeechSynthesisUtterance' in window));}
 else content.append(el('p','Panduan tindakan lokasi belum tersedia atau tidak terkini. Ikuti arahan resmi PVMBG dan BPBD.','text-sm'));
}
export function speakAudit(result){if(!result||stateOf(result.meta)!=='LIVE'||!('speechSynthesis' in window)||!('SpeechSynthesisUtterance' in window))return;const actions=result.data.citizen_actions_3_steps;if(!Array.isArray(actions)||actions.length!==3||!actions.every(x=>typeof x==='string'&&x.trim()))return;window.speechSynthesis.cancel();const u=new SpeechSynthesisUtterance(`Panduan pendukung RAKSA, bukan peringatan resmi PVMBG. ${actions.join('. ')}. Ikuti arahan resmi PVMBG dan BPBD.`);u.lang='id-ID';window.speechSynthesis.speak(u);}
