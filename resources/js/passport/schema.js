// Bab 8. Tidak menambah field pada payload lintas platform.
export const VERSION = 1;
export const MAX_WATCH = 5;
export const validCoordinates = (lat,lon) => typeof lat==='number' && typeof lon==='number' && Number.isFinite(lat) && Number.isFinite(lon) && lat>=-11.5 && lat<=6.5 && lon>=94.5 && lon<=141.5;
export const validAdm4 = v => typeof v==='string' && /^\d{2}\.\d{2}\.\d{2}\.\d{4}$/.test(v);
const fail = msg => { throw new Error(msg); };
const object = x => x!==null && typeof x==='object' && !Array.isArray(x);
function string(v,max,required=false){
    if(typeof v!=='string' || v.length>max || (required && !v.trim())) fail('Isian kosong atau terlalu panjang.');
    return v.trim();
}
export const emptyPassport = () => ({assembly_point:'',out_of_area_contact_name:'',out_of_area_contact_phone:'',special_needs:[],updated_at:''});
export const emptyState = () => ({schema_version:VERSION,watchlist:[],emergency_passport:emptyPassport()});
export function validateWatch(x){
    if(!object(x)||!Number.isInteger(x.slot)||x.slot<1||x.slot>MAX_WATCH||!validCoordinates(x.lat,x.lon)) fail('Slot atau koordinat titik pantau tidak valid.');
    // Kode kosong untuk lokasi manual/GPS; konfirmasi sentinel dengan Role 3.
    if(x.adm4!==''&&!validAdm4(x.adm4)) fail('Kode ADM4 tidak valid.');
    return {slot:x.slot,label:string(x.label,100,true),lat:x.lat,lon:x.lon,adm4:x.adm4};
}
export function validatePassport(x){
    if(!object(x)||!Array.isArray(x.special_needs)||x.special_needs.length>20) fail('Format kebutuhan khusus tidak valid.');
    const updated=string(x.updated_at,40);
    if(updated && (!/^\d{4}-\d{2}-\d{2}T/.test(updated)||!Number.isFinite(Date.parse(updated)))) fail('Waktu pembaruan tidak valid.');
    return {assembly_point:string(x.assembly_point,200),out_of_area_contact_name:string(x.out_of_area_contact_name,100),out_of_area_contact_phone:string(x.out_of_area_contact_phone,50),special_needs:x.special_needs.map(v=>string(v,200,true)),updated_at:updated};
}
export function validateState(x){
    if(!object(x)||x.schema_version!==VERSION||!Array.isArray(x.watchlist)||x.watchlist.length>MAX_WATCH) fail('Versi atau struktur data Paspor Siaga tidak valid.');
    const watchlist=x.watchlist.map(validateWatch).sort((a,b)=>a.slot-b.slot);
    if(new Set(watchlist.map(x=>x.slot)).size!==watchlist.length) fail('Slot titik pantau ganda.');
    return {schema_version:VERSION,watchlist,emergency_passport:validatePassport(x.emergency_passport)};
}
export function upsertWatch(state,item,editing=false){
    const s=validateState(state),w=validateWatch(item),exists=s.watchlist.some(x=>x.slot===w.slot);
    if(exists!==editing) fail('Slot sudah berubah. Muat ulang daftar dan coba kembali.');
    return validateState({...s,watchlist:[...s.watchlist.filter(x=>x.slot!==w.slot),w]});
}
export function removeWatch(state,slot){const s=validateState(state);return validateState({...s,watchlist:s.watchlist.filter(x=>x.slot!==slot)});}
