import { el, timestamp } from '../dashboard/api.js';
import { validatePassport } from './schema.js';

export function mountPlan(root, family) {
    const $ = selector => root.querySelector(selector);
    const form = $('[data-plan-form]'), status = $('[data-plan-status]'), assembly = $('#rp-assembly'), contact = $('#rp-contact'), phone = $('#rp-phone'), needs = $('#rp-needs');
    let dirty = false;

    form.addEventListener('input', () => { dirty = true; status.textContent = 'Belum disimpan.'; });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        try {
            const plan = validatePassport({
                assembly_point: assembly.value, out_of_area_contact_name: contact.value, out_of_area_contact_phone: phone.value,
                special_needs: needs.value.split(/\r?\n/).map(line => line.trim()).filter(Boolean), updated_at: new Date().toISOString(),
            });
            dirty = false;
            await family.change(state => ({ ...state, emergency_passport: plan }));
        } catch (error) { dirty = true; status.textContent = error.message || 'Belum tersimpan. Coba lagi.'; }
    });
    $('[data-plan-print]').addEventListener('click', () => {
        if (dirty) { status.textContent = 'Simpan dulu rencananya, lalu cetak.'; form.querySelector('[type="submit"]').focus(); return; }
        window.print();
    });

    return {
        render({ emergency_passport: plan, watchlist }) {
            const rows = [['Berkumpul di', plan.assembly_point], ['Hubungi', [plan.out_of_area_contact_name, plan.out_of_area_contact_phone].filter(Boolean).join(', ')], ['Perlu bantuan khusus', plan.special_needs.join('\n')]];
            $('[data-print-plan]').replaceChildren(...rows.flatMap(([title, value]) => [el('dt', title), el('dd', value || '........................................')]));
            $('[data-print-watch]').replaceChildren(...watchlist.map(item => el('li', `${item.label} (${item.lat.toFixed(4)}, ${item.lon.toFixed(4)})`)));
            $('[data-print-watch-title]').hidden = !watchlist.length;
            if (dirty) return;
            assembly.value = plan.assembly_point; contact.value = plan.out_of_area_contact_name; phone.value = plan.out_of_area_contact_phone; needs.value = plan.special_needs.join('\n');
            status.textContent = plan.updated_at ? `Tersimpan ${timestamp(plan.updated_at)}.` : '';
        },
    };
}
