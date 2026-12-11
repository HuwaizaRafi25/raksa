import { KEYS, EMPTY, normalize } from './hazardData.js';
const names={volcanoes:'Gunung api',zones:'Zona CAP / estimasi abu',earthquakes:'Gempa bumi',landslides:'Gerakan tanah'};
const byId=id=>document.getElementById(id);
const element=(tag,text)=>{const el=document.createElement(tag);el.textContent=text;return el;};
const geoFilter=['in',['geometry-type'],['literal',['Polygon','MultiPolygon']]];
const sourceId=key=>`raksa-hazard-${key}`;
const ids={volcanoes:['raksa-volcanoes'],earthquakes:['raksa-earthquakes'],landslides:['raksa-landslides'],cap:['raksa-cap-fill','raksa-cap-hatch','raksa-cap-line'],ash:['raksa-ash-fill','raksa-ash-line']};
const timestamp=v=>typeof v==='string'&&Number.isFinite(Date.parse(v))?v:'—';
function symbol(map,id,draw){
    const canvas=document.createElement('canvas');canvas.width=canvas.height=36;
    const ctx=canvas.getContext('2d'); if(!ctx) throw new Error('Canvas tidak tersedia');
    draw(ctx);map.addImage(id,ctx.getImageData(0,0,36,36),{pixelRatio:2});
}
function makeSymbols(map){
    const colors=['#009E73','#E69F00','#D55E00','#B91C1C'];
    for(let i=1;i<=4;i++)symbol(map,`raksa-volcano-${i}`,ctx=>{
        ctx.fillStyle=colors[i-1];ctx.strokeStyle='#0F172A';ctx.lineWidth=2;ctx.beginPath();ctx.moveTo(18,2);ctx.lineTo(34,32);ctx.lineTo(2,32);ctx.closePath();ctx.fill();ctx.stroke();
        ctx.fillStyle=i===4?'#FFFFFF':'#020617';ctx.font='bold 16px sans-serif';ctx.textAlign='center';ctx.fillText(String(i),18,26);
    });
    symbol(map,'raksa-quake',ctx=>{ctx.fillStyle='#0072B2';ctx.strokeStyle='#FFFFFF';ctx.lineWidth=3;ctx.beginPath();ctx.arc(18,18,12,0,Math.PI*2);ctx.fill();ctx.stroke();});
    symbol(map,'raksa-landslide',ctx=>{ctx.fillStyle='#CC79A7';ctx.strokeStyle='#0F172A';ctx.lineWidth=2;ctx.fillRect(6,6,24,24);ctx.strokeRect(6,6,24,24);});
    // Pangkat dua menjaga pengulangan pola kompatibel dengan fill-pattern.
    const size=16, data=new Uint8Array(size*size*4);
    for(let y=0;y<size;y++)for(let x=0;x<size;x++){const i=(y*size+x)*4;if((x+y)%8<2){data[i]=127;data[i+1]=29;data[i+2]=29;data[i+3]=225;}}
    map.addImage('raksa-cap-stripes',{width:size,height:size,data});
}
export class HazardLayerManager {
    constructor(map){
        this.map=map;this.records=new Map();this.handlers=[];this.destroyed=false;this.current=null;this.selected=null;
        this.banner=byId('raksa-hazard-banner');this.select=byId('raksa-feature-select');this.detail=byId('raksa-feature-detail');this.refreshBtn=byId('raksa-hazard-refresh');
        for(const key of KEYS)map.addSource(sourceId(key),{type:'geojson',data:EMPTY()});
        makeSymbols(map);
        for(const kind of ['cap','ash']){
            const filter=['all',geoFilter,['==',['get','kind'],kind]];
            map.addLayer({id:`raksa-${kind}-fill`,source:sourceId('zones'),type:'fill',filter,paint:{'fill-color':['get','color'],'fill-opacity':kind==='cap'?0.20:0.15}});
            if(kind==='cap')map.addLayer({id:'raksa-cap-hatch',source:sourceId('zones'),type:'fill',filter,paint:{'fill-pattern':'raksa-cap-stripes','fill-opacity':0.55}});
            map.addLayer({id:`raksa-${kind}-line`,source:sourceId('zones'),type:'line',filter,paint:{'line-color':['get','color'],'line-width':2,...(kind==='ash'?{'line-dasharray':[2,2]}:{})}});
        }
        for(const [key,icon] of [['volcanoes',['concat','raksa-volcano-',['to-string',['get','level']]]],['earthquakes','raksa-quake'],['landslides','raksa-landslide']]){
            map.addLayer({id:`raksa-${key}`,type:'symbol',source:sourceId(key),layout:{'icon-image':icon,'icon-allow-overlap':true,'icon-size':1.15}});
        }
        for(const group of Object.values(ids))for(const layer of group){
            const enter=()=>{map.getCanvas().style.cursor='pointer';};const leave=()=>{map.getCanvas().style.cursor='';};
            const click=e=>{const p=e.features?.[0]?.properties;if(p)this.showFeature(String(p.id),p.kind==='cap'||p.kind==='ash'?'zones':p.kind,false,true);};
            for(const [event,fn] of [['mouseenter',enter],['mouseleave',leave],['click',click]]){map.on(event,layer,fn);this.handlers.push([event,layer,fn]);}
        }
        this.toggle=byId('raksa-hazard-toggle');this.toggle.disabled=false;this.refreshBtn.disabled=false;
        this.onToggle=e=>{const key=e.target.dataset.hazardKey;if(!ids[key])return;for(const id of ids[key])map.setLayoutProperty(id,'visibility',e.target.checked?'visible':'none');this.renderList();};
        this.onSelect=()=>{const val=this.options?.get(this.select.value);if(val)this.showFeature(val.id,val.key,true,true);else this.clearDetail();};
        this.onRefresh=()=>this.refresh();
        this.toggle.addEventListener('change',this.onToggle);this.select.addEventListener('change',this.onSelect);this.refreshBtn.addEventListener('click',this.onRefresh);
        this.timer=setInterval(()=>{if(!document.hidden)this.refresh();},180000);
        this.ageTimer=setInterval(()=>this.renderStatus(),15000);
        this.onVisibility=()=>{if(!document.hidden)this.refresh();};document.addEventListener('visibilitychange',this.onVisibility);
        this.refresh();
    }
    effective(record){
        if(!record?.meta)return 'UNAVAILABLE';
        const age=Math.max(record.meta.age_seconds+(Date.now()-record.at)/1000,(Date.now()-Date.parse(record.meta.server_synced_at))/1000);
        if(age>3600||record.meta.state==='EXPIRED_CACHE')return 'EXPIRED_CACHE';
        return record.failed||record.meta.state!=='LIVE'||age>900?'DEGRADED':'LIVE';
    }
    async refresh(){
        if(this.destroyed||this.current)return;
        const controller=new AbortController();this.current=controller;this.refreshBtn.disabled=true;
        const timeout=setTimeout(()=>controller.abort(),12000);
        await Promise.all(KEYS.map(async key=>{
            try{
                const res=await fetch(`/api/v1/raksa/layers/${key}`,{signal:controller.signal,headers:{Accept:'application/json'},credentials:'same-origin'});
                if(!res.ok)throw new Error('HTTP error');
                const result=normalize(key,await res.json(),res.headers.get('X-Data-Stale'));
                if(this.destroyed)return;
                this.records.set(key,{...result,at:Date.now(),failed:false,hidden:false});
                this.map.getSource(sourceId(key)).setData(result.meta.state==='EXPIRED_CACHE'?EMPTY():result.collection);
            }catch{
                if(this.destroyed)return;
                const previous=this.records.get(key);
                if(previous)this.records.set(key,{...previous,failed:true});else this.records.set(key,{failed:true});
            }
        }));
        clearTimeout(timeout);if(this.destroyed)return;this.current=null;this.refreshBtn.disabled=false;this.renderStatus(true);
    }
    renderStatus(force=false){
        if(this.destroyed)return;
        const rows=byId('raksa-layer-status');const states=[];let changed=force;
        const nextRows=[];
        for(const key of KEYS){
            const record=this.records.get(key),state=this.effective(record);states.push(state);
            if(state==='EXPIRED_CACHE'&&!record.hidden){this.map.getSource(sourceId(key)).setData(EMPTY());record.hidden=true;changed=true;}
            const label=state==='LIVE'?'LIVE':state==='DEGRADED'?'CACHE — bukan data terkini':state==='EXPIRED_CACHE'?'Cache kedaluwarsa — layer disembunyikan':'Belum tersedia';
            nextRows.push(`${names[key]}: ${label}${record?.meta?` | Publikasi: ${timestamp(record.meta.official_published_at)} | Sinkronisasi: ${timestamp(record.meta.server_synced_at)}`:''}${record?.omitted?` | ${record.omitted} objek tanpa koordinat tidak dipetakan`:''}`);
        }
        const signature=JSON.stringify(nextRows);
        if(signature!==this.lastRows){rows.replaceChildren(...nextRows.map(text=>element('p',text)));this.lastRows=signature;}
        const good=states.every(s=>s==='LIVE');
        this.banner.classList.toggle('raksa-alert-warning',!good);this.banner.classList.toggle('raksa-alert-info',good);
        const bannerText=good?'Snapshot layer LIVE dari server. Ketiadaan simbol bukan tanda aman.':'Sebagian atau seluruh layer tidak terkini / belum tersedia. Cache kedaluwarsa disembunyikan. Ketiadaan simbol bukan tanda aman.';
        if(this.banner.textContent!==bannerText)this.banner.textContent=bannerText;
        if(changed)this.renderList();else if(this.selected)this.showFeature(this.selected.id,this.selected.key,false);
    }
    visible(kind){return this.toggle.querySelector(`[data-hazard-key="${kind}"]`)?.checked===true;}
    renderList(){
        const old=this.selected;this.options=new Map();this.select.replaceChildren(element('option','Pilih objek peta'));this.select.options[0].value='';let index=0;
        for(const key of KEYS){const record=this.records.get(key);if(!record?.collection||this.effective(record)==='EXPIRED_CACHE')continue;
            for(const f of record.collection.features){if(!this.visible(f.properties.kind))continue;const option=element('option',`${names[key]} — ${f.properties.label}`);option.value=String(++index);this.options.set(option.value,{key,id:String(f.id)});this.select.append(option);}}
        this.select.disabled=!index;
        if(old)this.showFeature(old.id,old.key,false);else this.clearDetail();
    }
    clearDetail(){delete this.detail.dataset.signature;this.selected=null;this.select.value='';this.detail.replaceChildren(element('p','Pilih objek untuk melihat informasi sumber dan waktu publikasi.'));}
    showFeature(id,key,move,notify=false){
        const record=this.records.get(key),state=this.effective(record);
        const feature=record?.collection?.features.find(f=>String(f.id)===id);
        if(!feature||state==='EXPIRED_CACHE'||!this.visible(feature.properties.kind)){this.clearDetail();return;}
        const p=feature.properties;this.selected={id,key};
        for(const [value,option] of this.options??[])if(option.id===id&&option.key===key)this.select.value=value;
        const lines=[p.label,p.status_label,p.disclaimer,`Kesegaran: ${state==='LIVE'?'LIVE':'CACHE — bukan data terkini'}`,`Sumber: ${p.source_label}`,`Publikasi resmi: ${timestamp(p.official_published_at)}`,`Sinkronisasi server: ${timestamp(p.server_synced_at)}`];
        if(p.magnitude!==null)lines.push(`Magnitudo: ${p.magnitude}`);if(p.depth_km!==null)lines.push(`Kedalaman: ${p.depth_km} km`);
        if(p.tsunami_potential!==null)lines.push(`Potensi tsunami menurut laporan: ${p.tsunami_potential?'Ya':'Tidak'} (bukan penilaian lokasi Anda)`);if(p.zkgt_level)lines.push(`ZKGT: ${p.zkgt_level}`);
        const content=lines.filter(Boolean);
        if(this.detail.dataset.signature!==JSON.stringify(content)){this.detail.replaceChildren(...content.map((text,i)=>element(i===0?'h3':'p',text)));this.detail.dataset.signature=JSON.stringify(content);}
        if(move){if(feature.geometry.type==='Point')this.map.jumpTo({center:feature.geometry.coordinates,zoom:Math.max(7,this.map.getZoom())});else{const positions=feature.geometry.type==='Polygon'?feature.geometry.coordinates.flat():feature.geometry.coordinates.flat(2);const lons=positions.map(p=>p[0]),lats=positions.map(p=>p[1]);let bounds=[Infinity,Infinity,-Infinity,-Infinity];for(let i=0;i<lons.length;i++){bounds=[Math.min(bounds[0],lons[i]),Math.min(bounds[1],lats[i]),Math.max(bounds[2],lons[i]),Math.max(bounds[3],lats[i])];}this.map.fitBounds([[bounds[0],bounds[1]],[bounds[2],bounds[3]]],{padding:35,maxZoom:12,duration:0});}}
        if(notify) window.dispatchEvent(new CustomEvent('raksa:hazard-selected',{detail:{id,key,properties:{...p},freshness:state}}));
    }
    destroy(){
        this.destroyed=true;this.current?.abort();clearInterval(this.timer);clearInterval(this.ageTimer);
        for(const [event,layer,fn] of this.handlers)this.map.off(event,layer,fn);
        this.toggle.removeEventListener('change',this.onToggle);this.select.removeEventListener('change',this.onSelect);this.refreshBtn.removeEventListener('click',this.onRefresh);document.removeEventListener('visibilitychange',this.onVisibility);this.map.getCanvas().style.cursor='';
    }
}
