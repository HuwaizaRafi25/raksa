import '../../css/passport.css';
import {emptyState} from './schema.js';
import {readState,updateState,resetState} from './db.js';
import {mountWatchlist} from './watchlist.js';
import {mountPlan} from './plan.js';
import {mountQr} from './qr.js';
import {mountOffline} from './offline.js';
export async function startPassport(){
    const root=document.querySelector('[data-raksa-passport]');if(!root||root.dataset.passportStarted)return;root.dataset.passportStarted='1';
    const status=root.querySelector('[data-passport-status]'),reset=root.querySelector('[data-passport-reset]');
    let queue=Promise.resolve();const modules=[];
    const ctx={state:emptyState(),ready:false,report(msg){status.textContent=msg;},change(fn){const run=queue.then(async()=>{if(!ctx.ready)throw Error('Penyimpanan belum siap.');ctx.state=await updateState(fn);render();ctx.report('Perubahan tersimpan secara lokal.');return ctx.state;});queue=run.catch(()=>{});return run;}};
    function render(){for(const m of modules)m.render?.(ctx.state);reset.disabled=!ctx.ready;}
    modules.push(mountWatchlist(root,ctx));
    modules.push(mountPlan(root,ctx),mountQr(root,ctx));
    reset.addEventListener('click',()=>{if(!confirm('Hapus seluruh Watchlist dan Paspor Siaga di perangkat ini? Tindakan ini tidak dapat dibatalkan.'))return;const run=queue.then(async()=>{ctx.state=await resetState();ctx.ready=true;for(const m of modules)m.reset?.();render();ctx.report('Seluruh data keluarga di perangkat ini telah dihapus.');});queue=run.catch(()=>ctx.report('Penghapusan data gagal.'));});
    try{ctx.state=await readState();ctx.ready=true;render();ctx.report('Penyimpanan lokal siap. Data tidak dikirim ke server.');}catch{ctx.report('Penyimpanan tidak dapat dibaca. Periksa izin browser atau hapus data lokal jika data rusak.');reset.disabled=false;}
    mountOffline(root);
}
