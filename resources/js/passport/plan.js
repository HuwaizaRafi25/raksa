import {validatePassport} from './schema.js';
export function mountPlan(root,ctx){
    const $=s=>root.querySelector(s),form=$('[data-plan-form]'),fields=$('[data-plan-fields]'),assembly=$('#rp-assembly'),contact=$('#rp-contact'),phone=$('#rp-phone'),needs=$('#rp-needs'),help=$('[data-plan-help]');
    let initialized=false,dirty=false,busy=false;
    const message=t=>help.textContent=t;
    function fill(p){assembly.value=p.assembly_point;contact.value=p.out_of_area_contact_name;phone.value=p.out_of_area_contact_phone;needs.value=p.special_needs.join('\n');dirty=false;}
    function text(tag,value){const n=document.createElement(tag);n.textContent=value;return n;}
    function printState(state){const w=$('[data-print-watch]'),p=$('[data-print-plan]');w.replaceChildren();p.replaceChildren();for(const item of state.watchlist)w.append(text('li',`${item.label} — ${item.lat}, ${item.lon} · ADM4 ${item.adm4||'belum diketahui'}`));if(!state.watchlist.length)w.append(text('li','Belum ada lokasi.'));const x=state.emergency_passport;for(const [k,v] of [['Titik kumpul',x.assembly_point],['Kontak luar kota',x.out_of_area_contact_name],['Nomor kontak',x.out_of_area_contact_phone],['Kebutuhan khusus',x.special_needs.join('; ')],['Diperbarui',x.updated_at]])p.append(text('dt',k),text('dd',v||'Belum diisi'));}
    function render(state){if(!initialized||!dirty){fill(state.emergency_passport);initialized=true;}fields.disabled=busy||!ctx.ready;$('[data-plan-updated]').textContent='Diperbarui: '+(state.emergency_passport.updated_at||'belum disimpan');printState(state);}
    form.addEventListener('input',()=>{dirty=true;message('Perubahan belum disimpan.');});
    form.addEventListener('submit',async e=>{e.preventDefault();if(busy||!ctx.ready)return;busy=true;fields.disabled=true;try{const value=validatePassport({assembly_point:assembly.value,out_of_area_contact_name:contact.value,out_of_area_contact_phone:phone.value,special_needs:needs.value.split(/\r?\n/).map(s=>s.trim()).filter(Boolean),updated_at:new Date().toISOString()});await ctx.change(s=>({...s,emergency_passport:value}));dirty=false;message('Paspor tersimpan.');}catch(e){message(e.message||'Gagal menyimpan paspor.');}finally{busy=false;render(ctx.state);}});
    $('[data-plan-print]').addEventListener('click',()=>{if(dirty){message('Simpan perubahan sebelum mencetak.');return;}if(confirm('Cetak data keluarga yang tersimpan? Pastikan printer atau PDF aman.')){printState(ctx.state);window.print();}});
    return {render,reset(){dirty=false;initialized=false;message('');}};
}
