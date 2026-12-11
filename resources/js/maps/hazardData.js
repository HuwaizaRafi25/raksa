// Kontrak Addendum A.2. Jangan membalik lon/lat secara heuristik.
export const KEYS = ['volcanoes','zones','earthquakes','landslides'];
export const EMPTY = () => ({type:'FeatureCollection',features:[]});
const fail = () => { throw new Error('Kontrak layer tidak valid'); };
const number = x => typeof x === 'number' && Number.isFinite(x);
const str = x => typeof x === 'string' ? x : '';
const validPair = p => Array.isArray(p) && p.length===2 && number(p[0]) && number(p[1]) && Math.abs(p[0])<=180 && Math.abs(p[1])<=90;
function ring(raw) {
    if (!Array.isArray(raw) || !raw.length) fail();
    let pairs = raw;
    if (number(raw[0])) {
        if (raw.length % 2) fail();
        pairs = Array.from({length:raw.length/2},(_,i)=>raw.slice(i*2,i*2+2));
    }
    if (!pairs.every(validPair) || new Set(pairs.map(p=>p.join(','))).size<3) fail();
    pairs = pairs.map(p=>[...p]);
    if (pairs[0].some((x,i)=>x!==pairs.at(-1)[i])) pairs.push([...pairs[0]]);
    if (pairs.length<4) fail();
    return pairs;
}
function polygon(raw) {
    if (!Array.isArray(raw) || !raw.length) fail();
    if (number(raw[0]) || validPair(raw[0])) return [ring(raw)];
    return raw.map(ring);
}
export function geometry(item) {
    const type=item.geometry_type;
    const raw=item.polygonCoords;
    if(type==='Polygon') return {type,coordinates:polygon(raw)};
    if(type==='MultiPolygon' && Array.isArray(raw) && raw.length && raw.every(p=>Array.isArray(p)&&Array.isArray(p[0])&&Array.isArray(p[0][0]))) return {type,coordinates:raw.map(polygon)};
    return fail();
}
export function freshness(meta, header, now=Date.now()) {
    if (!meta || !['LIVE','DEGRADED','STALE_FALLBACK','EXPIRED_CACHE'].includes(meta.state) || typeof meta.stale!=='boolean' || !number(meta.age_seconds) || meta.age_seconds<0 || !['0','1'].includes(header)) fail();
    const synced = Date.parse(meta.server_synced_at);
    if (!Number.isFinite(synced)) fail();
    const age=Math.max(meta.age_seconds,(now-synced)/1000,0);
    const state=meta.state==='EXPIRED_CACHE'||age>3600?'EXPIRED_CACHE':meta.state==='LIVE'&&!meta.stale&&header==='0'&&age<=900?'LIVE':'DEGRADED';
    return {...meta,state,age_seconds:age};
}
const volcanoColors = {1:'#009E73',2:'#E69F00',3:'#D55E00',4:'#B91C1C'};
export function normalize(key,body,header,now) {
    if (!KEYS.includes(key)||!body||!Array.isArray(body.items)) fail();
    const meta=freshness(body.freshness,header,now);
    let omitted=0;
    const features=[];
    const ids=new Set();
    for(const item of body.items){
        if (!item || typeof item!=='object' || (typeof item.id!=='string'&&!number(item.id)) || !str(item.label).trim()) fail();
        const id=String(item.id); if(ids.has(id)) fail(); ids.add(id);
        let geom,color,kind;
        if(key==='zones') {
            if(item.domain==='cap_ven_zone'&&item.is_official===true){kind='cap';color='#B91C1C';}
            else if(item.domain==='ash_plume_estimate'&&item.is_official===false){kind='ash';color='#E69F00';}
            else fail();
            geom=geometry(item);
        } else {
            const expected={volcanoes:'volcano',earthquakes:'earthquake',landslides:'landslide'}[key];
            if(item.domain!==expected) fail();
            if(!validPair([item.lon,item.lat])) { if(key==='landslides'&&(item.lon==null||item.lat==null)){omitted++;continue;} fail(); }
            geom={type:'Point',coordinates:[item.lon,item.lat]};kind=key;
            if(key==='volcanoes') { if(!Number.isInteger(item.level)||!Object.hasOwn(volcanoColors,item.level)||!str(item.status_label)) fail(); color=volcanoColors[item.level]; }
            else color=key==='earthquakes'?'#0072B2':'#CC79A7';
        }
        const properties={id,label:item.label,kind,color,level: number(item.level)?item.level:0,status_label:str(item.status_label),source_label:str(item.source_label)||str(meta.source)||'MAGMA Indonesia, PVMBG',official_published_at:str(item.official_published_at),server_synced_at:str(meta.server_synced_at),disclaimer:kind==='ash'?'Analisis Pendukung Lokal RAKSA — Bukan Status Resmi PVMBG':'', magnitude:number(item.magnitude)?item.magnitude:null,depth_km:number(item.depth_km)?item.depth_km:null,tsunami_potential:typeof item.tsunami_potential==='boolean'?item.tsunami_potential:null,zkgt_level:str(item.zkgt_level)};
        features.push({type:'Feature',id,geometry:geom,properties});
    }
    return {meta,collection:{type:'FeatureCollection',features},omitted};
}
