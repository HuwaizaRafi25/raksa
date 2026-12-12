import {encodePassport} from './qrCodec.js';
export function mountQr(root,ctx){
 const $=s=>root.querySelector(s),gen=$('[data-qr-generate]'),close=$('[data-qr-close]'),preview=$('[data-qr-preview]'),canvas=$('[data-qr-canvas]'),help=$('[data-qr-help]');let seq=0;
 function clear(){seq++;preview.hidden=true;close.hidden=true;canvas.width=0;canvas.height=0;help.textContent='';gen.disabled=!ctx.ready;}
 gen.addEventListener('click',async()=>{clear();if(!ctx.ready||!confirm('QR berisi data pribadi tanpa enkripsi. Buat untuk dibagikan kepada keluarga tepercaya?'))return;const id=seq;gen.disabled=true;try{const value=encodePassport(ctx.state);const {default:QRCode}=await import('qrcode');if(id!==seq)return;const tmp=document.createElement('canvas');await QRCode.toCanvas(tmp,value,{errorCorrectionLevel:'M',width:400,margin:4,color:{dark:'#000000',light:'#FFFFFF'}});if(id!==seq)return;canvas.width=tmp.width;canvas.height=tmp.height;canvas.getContext('2d').drawImage(tmp,0,0);preview.hidden=false;close.hidden=false;help.textContent=`QR siap dipindai (${value.length}/1200 karakter).`;}catch(e){if(id===seq)help.textContent=e.message||'QR gagal dibuat.';}finally{if(id===seq)gen.disabled=!ctx.ready;}});
 close.addEventListener('click',clear);window.addEventListener('pagehide',clear);return {render:clear,reset:clear};
}
