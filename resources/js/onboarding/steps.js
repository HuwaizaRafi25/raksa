// Tur singkat per halaman. Judul = apa yang bisa dilakukan; kunci = atribut data-onboarding di halaman.
const STEPS = {
    map: ['Petanya bisa diketuk', 'Ketuk gunung, gempa, atau titik mana pun untuk melihat keadaannya.'],
    krb: ['Lihat daerah rawan', 'Warnai peta menurut kawasan rawan letusan, gempa, tsunami, longsor, atau likuefaksi dari PVMBG.'],
    layers: ['Atur petanya', 'Ganti ke satelit atau OpenStreetMap, nyalakan 3D, angin, dan garis patahan.'],
    finder: ['Cari apa saja', 'Nama gunung, nama desa, menu, atau pertanyaan seperti “Merapi aman gak?”.'],
    place: ['Cek tempat tinggalmu', 'Cari desa, pakai GPS, atau pilih di peta untuk melihat seberapa rawan dan apa yang harus dilakukan.'],
    now: ['Yang terjadi sekarang', 'Ringkasan laporan resmi terbaru di seluruh Indonesia.'],
    feed: ['Daftar kejadian', 'Ketuk satu kejadian untuk melihat tempatnya di peta.'],
    'report-types': ['Pilih jenis laporan', 'Letusan, abu penerbangan, gempa, gerakan tanah, atau siaran pers.'],
    'report-filter': ['Persempit', 'Saring menurut gunung, kekuatan gempa, tanggal, atau kata kunci.'],
    'volcano-search': ['Cari gunung', 'Ketik nama gunung atau kabupatennya.'],
    'volcano-status': ['Tingkat dan jarak aman', 'Tingkat aktivitas terakhir dari PVMBG dan radius yang harus dijauhi.'],
    'sim-tabs': ['Pilih bahaya', 'Abu, lahar, tsunami, atau gempa.'],
    'sim-form': ['Atur keadaannya', 'Pilih gunung atau pusat gempa, lalu hitungan berjalan sendiri.'],
    'sim-result': ['Baca hasilnya', 'Kota mana yang kena dan kapan. Ini hitungan RAKSA, bukan peringatan resmi.'],
    'guide-menu': ['Pilih bahayanya', 'Di bawahnya ada arti tingkat gunung dan KRB, tas siaga, latihan, dan arti istilah.'],
    rumor: ['Tempel kabar atau tanya', 'Pakai bahasa sehari-hari. RAKSA mencari jawabannya di laporan resmi PVMBG dan BMKG.'],
    releases: ['Klarifikasi resmi', 'Siaran pers dan bantahan kabar keliru dari PVMBG.'],
    'family-places': ['Simpan tempat keluarga', 'Sampai lima tempat, lalu periksa semuanya sekaligus.'],
    'family-plan': ['Sepakati rencana', 'Titik kumpul, kontak luar kota, dan siapa yang perlu dibantu.'],
    'family-carry': ['Bawa rencananya', 'Cetak, pindahkan ke aplikasi, atau buka tanpa internet.'],
};

export function tourSteps() {
    const steps = [...document.querySelectorAll('[data-onboarding]')]
        .filter(node => STEPS[node.dataset.onboarding] && node.checkVisibility())
        .map(element => { const [title, description] = STEPS[element.dataset.onboarding]; return { element, popover: { title, description } }; });
    const help = document.querySelector('.raksa-call');
    return [...steps, { element: help, popover: { title: 'Darurat', description: 'Tombol ini langsung menelepon 112.' } }];
}
