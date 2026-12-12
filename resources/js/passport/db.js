import {emptyState,validateState} from './schema.js';
const NAME='raksa-family-v1', STORE='passport', KEY='family';
let opening;
export function openPassportDB(){
    if(opening)return opening;
    opening=new Promise((resolve,reject)=>{
        let req,blocked=false;
        try{req=indexedDB.open(NAME,1);}catch(e){reject(e);return;}
        req.onupgradeneeded=()=>{if(!req.result.objectStoreNames.contains(STORE))req.result.createObjectStore(STORE);};
        req.onerror=()=>reject(req.error);
        req.onblocked=()=>{blocked=true;reject(new Error('Penyimpanan terkunci. Tutup tab RAKSA lain lalu coba lagi.'));};
        req.onsuccess=()=>{const db=req.result;if(blocked){db.close();return;}db.onversionchange=()=>{db.close();opening=undefined;};resolve(db);};
    }).catch(e=>{opening=undefined;throw e;});
    return opening;
}
export async function readState(){
    const db=await openPassportDB();
    return new Promise((resolve,reject)=>{
        let value;const tx=db.transaction(STORE,'readonly');const req=tx.objectStore(STORE).get(KEY);
        req.onsuccess=()=>{try{value=req.result===undefined?emptyState():validateState(req.result);}catch(e){reject(e);tx.abort();}};
        tx.oncomplete=()=>resolve(value);tx.onabort=tx.onerror=()=>reject(tx.error||new Error('Gagal membaca data lokal.'));
    });
}
// Read-modify-write dalam satu transaksi; tidak overwrite perubahan tab lain dari snapshot lama.
export async function updateState(reducer){
    const db=await openPassportDB();
    return new Promise((resolve,reject)=>{
        let value;const tx=db.transaction(STORE,'readwrite'),store=tx.objectStore(STORE),req=store.get(KEY);
        req.onsuccess=()=>{try{const old=req.result===undefined?emptyState():validateState(req.result);value=validateState(reducer(old));store.put(value,KEY);}catch(e){reject(e);tx.abort();}};
        tx.oncomplete=()=>resolve(value);tx.onabort=tx.onerror=()=>reject(tx.error||new Error('Gagal menyimpan data lokal.'));
    });
}
export async function resetState(){
    const db=await openPassportDB();return new Promise((resolve,reject)=>{const tx=db.transaction(STORE,'readwrite');tx.objectStore(STORE).delete(KEY);tx.oncomplete=()=>resolve(emptyState());tx.onabort=tx.onerror=()=>reject(tx.error||new Error('Gagal menghapus data lokal.'));});
}
