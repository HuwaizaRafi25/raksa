import {validateState} from './schema.js';
export const QR_PREFIX='RAKSA1:';
export const QR_LIMIT=1200;
export function encodePassport(state){
 const json=JSON.stringify(validateState(state));const bytes=new TextEncoder().encode(json);let raw='';for(const b of bytes)raw+=String.fromCharCode(b);
 const value=QR_PREFIX+btoa(raw).replace(/\+/g,'-').replace(/\//g,'_').replace(/=+$/,'');
 if(value.length>QR_LIMIT)throw Error(`QR terlalu panjang (${value.length}/${QR_LIMIT} karakter). Ringkas isian secara manual tanpa menghapus informasi penting.`);
 return value;
}
// Untuk uji interoperabilitas; bukan import otomatis ke IndexedDB.
export function decodePassport(value){
 if(typeof value!=='string'||value.length>QR_LIMIT||!value.startsWith(QR_PREFIX))throw Error('Prefix atau panjang QR tidak valid.');
 const body=value.slice(QR_PREFIX.length);if(!/^[A-Za-z0-9_-]+$/.test(body)||body.length%4===1)throw Error('Base64URL tidak valid.');
 const raw=atob(body.replace(/-/g,'+').replace(/_/g,'/'));const bytes=Uint8Array.from(raw,c=>c.charCodeAt(0));
 const canonical=btoa(raw).replace(/\+/g,'-').replace(/\//g,'_').replace(/=+$/,'');if(canonical!==body)throw Error('Base64URL tidak kanonis.');
 return validateState(JSON.parse(new TextDecoder('utf-8',{fatal:true}).decode(bytes)));
}
