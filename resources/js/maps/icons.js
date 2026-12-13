import { LEVEL_COLORS } from './palette.js';

const ROMAN = { 0: '', 1: 'I', 2: 'II', 3: 'III', 4: 'IV' };

function draw(width, height, paint) {
    const ratio = 2, canvas = document.createElement('canvas');
    canvas.width = width * ratio; canvas.height = height * ratio;
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    ctx.scale(ratio, ratio); paint(ctx);
    return ctx.getImageData(0, 0, canvas.width, canvas.height);
}

function triangle(level, size) {
    const height = size * 0.9;
    return draw(size + 4, height + 4, ctx => {
        ctx.translate(2, 2);
        ctx.beginPath(); ctx.moveTo(size / 2, 0); ctx.lineTo(size, height); ctx.lineTo(0, height); ctx.closePath();
        ctx.lineJoin = 'round';
        ctx.strokeStyle = '#FFFFFF'; ctx.lineWidth = 3.5; ctx.stroke();
        ctx.fillStyle = level ? LEVEL_COLORS[level] : '#FFFFFF'; ctx.fill();
        ctx.strokeStyle = level ? '#10242F' : '#5E727C'; ctx.lineWidth = 1.2; ctx.stroke();
        if (!level) return;
        ctx.fillStyle = level === 4 ? '#FFFFFF' : '#10242F'; ctx.font = `800 ${size * 0.4}px system-ui, sans-serif`; ctx.textAlign = 'center'; ctx.textBaseline = 'alphabetic';
        ctx.fillText(ROMAN[level], size / 2, height - size * 0.12);
    });
}

const SIZES = { 0: 11, 1: 18, 2: 24, 3: 30, 4: 34 };

/** Bentuk sama dengan daftar laporan: segitiga = gunung, lingkaran = gempa, persegi = gerakan tanah. */
export function addIcons(map) {
    for (const level of [0, 1, 2, 3, 4]) map.addImage(`gunung-${level}`, triangle(level, SIZES[level]), { pixelRatio: 2 });
    map.addImage('gerakan-tanah', draw(16, 16, ctx => {
        ctx.fillStyle = '#CC79A7'; ctx.strokeStyle = '#FFFFFF'; ctx.lineWidth = 3; ctx.strokeRect(3, 3, 10, 10); ctx.fillRect(3, 3, 10, 10);
        ctx.strokeStyle = '#5F2545'; ctx.lineWidth = 1.2; ctx.strokeRect(3, 3, 10, 10);
    }), { pixelRatio: 2 });
    map.addImage('arsir', draw(10, 10, ctx => {
        ctx.strokeStyle = 'rgba(163,18,58,0.75)'; ctx.lineWidth = 1.4;
        for (const shift of [-10, 0, 10]) { ctx.beginPath(); ctx.moveTo(shift, 10); ctx.lineTo(shift + 10, 0); ctx.stroke(); }
    }), { pixelRatio: 2 });
}
