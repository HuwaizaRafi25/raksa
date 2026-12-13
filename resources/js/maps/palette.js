// Palet Okabe-Ito. Setiap warna bahaya selalu disertai bentuk atau angka.
export const OKABE = Object.freeze({ blue: '#0072B2', sky: '#56B4E9', green: '#009E73', yellow: '#F0E442', orange: '#E69F00', vermillion: '#D55E00', purple: '#CC79A7' });

// Tingkat aktivitas gunung api resmi (1-4); 0 = belum diketahui.
export const LEVEL_COLORS = Object.freeze({ 0: '#8A9AA3', 1: '#009E73', 2: '#E69F00', 3: '#D55E00', 4: '#A3123A' });
export const LEVEL_NAMES = Object.freeze({ 0: 'Belum diketahui', 1: 'Normal', 2: 'Waspada', 3: 'Siaga', 4: 'Awas' });

// Kerawanan titik 0-4. Terang ke gelap agar urutannya terbaca tanpa membedakan rona.
export const ZONE_COLORS = Object.freeze({ 0: '#FFFFFF', 1: '#CFE8F7', 2: '#86C5E8', 3: '#E69F00', 4: '#B33F00' });
export const ZONE_NAMES = Object.freeze({ 0: 'Tidak tercatat', 1: 'Sangat rendah', 2: 'Rendah', 3: 'Menengah', 4: 'Tinggi' });

export const MAP_THEME = Object.freeze({
    light: { sea: '#CBE1EC', land: '#FBFAF6', wood: '#E2EBDD', town: '#EDEAE2', road: '#FFFFFF', roadEdge: '#D5D3CA', other: '#DDE7EB', province: '#8FA5AF', regency: '#C0CBD0', text: '#10242F', subtle: '#4C6471', halo: '#FFFFFF', seaText: '#3F7391', river: '#A8CFE2', shade: '#2F5266', shine: '#FFFFFF', slope: '#5B7C8A', quake: '#0072B2', tsunami: '#A3123A', ash: '#5B6F7A', ashEdge: '#3E525D', coast: '#9DB8C5', sky: '#8FC1DC', horizon: '#E4EFF5' },
    dark: { sea: '#061C29', land: '#214453', wood: '#234C51', town: '#2B505E', road: '#426673', roadEdge: '#0F2834', other: '#0B2836', province: '#5B7C8A', regency: '#2F4F5C', text: '#EDF5F8', subtle: '#AFC4CE', halo: '#0B2430', seaText: '#7FB0CB', river: '#24566E', shade: '#03121B', shine: '#34606F', slope: '#16333F', quake: '#56B4E9', tsunami: '#FF7A9C', ash: '#C5D3DA', ashEdge: '#E3ECF0', coast: '#3E6A7B', sky: '#03101A', horizon: '#0E2C3C' },
});

/** Lapisan bahaya yang perlu versi terang agar tetap terlihat di peta gelap. */
export const hazardPaint = c => ({
    gempa: { 'circle-color': ['case', ['get', 'tsunami'], c.tsunami, c.quake], 'circle-stroke-color': ['case', ['get', 'tsunami'], c.tsunami, c.quake] },
    'abu-isi': { 'fill-color': c.ash },
    'abu-garis': { 'line-color': c.ashEdge },
});
