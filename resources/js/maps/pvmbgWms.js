const URL='https://vsi.esdm.go.id/data/api/public/geohazard/map-layer/wms';
const SOURCE='raksa-pvmbg-wms', LAYER='raksa-pvmbg-wms';
const byId=id=>document.getElementById(id);
const direct=(node,name)=>[...node.children].find(child=>child.localName===name)?.textContent?.trim();
export function addPvmbgWmsLayer(map,layerName,allowed){
    if(!allowed.has(layerName))throw new Error('Layer tidak terverifikasi');
    removeWms(map);
    const params=`service=WMS&request=GetMap&version=1.1.1&tiled=true&layers=${encodeURIComponent(layerName)}&styles=&format=image/png&transparent=true&srs=EPSG:3857&width=256&height=256&bbox={bbox-epsg-3857}`;
    map.addSource(SOURCE,{type:'raster',tiles:[`${URL}?${params}`],tileSize:256,attribution:'<a href="https://magma.esdm.go.id/">MAGMA Indonesia, PVMBG</a> (WMS)'});
    const before=['raksa-cap-fill','raksa-ash-fill','raksa-volcanoes'].find(id=>map.getLayer(id));
    map.addLayer({id:LAYER,type:'raster',source:SOURCE,paint:{'raster-opacity':0.6}},before);
}
function removeWms(map){if(map.getLayer(LAYER))map.removeLayer(LAYER);if(map.getSource(SOURCE))map.removeSource(SOURCE);}
function supported(layer){
    for(let node=layer;node&&node.localName==='Layer';node=node.parentElement){
        const codes=[...node.children].filter(c=>['SRS','CRS'].includes(c.localName)).flatMap(c=>c.textContent.trim().split(/\s+/));if(codes.includes('EPSG:3857'))return true;
    }return false;
}
export function initWms(map){
    const button=byId('raksa-wms-load'),select=byId('raksa-wms-select'),status=byId('raksa-wms-status');if(!button)return ()=>{};
    let allowed=new Set(),controller=null,disposed=false,loaded=false;button.disabled=false;
    const onError=e=>{if(e.sourceId===SOURCE||e.source?.id===SOURCE)status.textContent='Tile WMS gagal dimuat. Jangan simpulkan wilayah aman.';};map.on('error',onError);
    const onSource=e=>{if(e.sourceId===SOURCE&&e.isSourceLoaded&&loaded===false){loaded=true;status.textContent='Layer dimuat; kesegaran dan kelengkapan data tidak diverifikasi. Rujuk legenda PVMBG.';}};map.on('sourcedata',onSource);
    const onLoad=async()=>{
        if(controller)return;controller=new AbortController();button.disabled=true;status.textContent='Meminta daftar layer resmi…';const timeout=setTimeout(()=>controller?.abort(),12000);
        try{
            const res=await fetch(`${URL}?service=WMS&request=GetCapabilities&version=1.1.1`,{signal:controller.signal,credentials:'omit'});if(!res.ok)throw new Error();
            const text=await res.text();if(text.length>4000000)throw new Error();
            const xml=new DOMParser().parseFromString(text,'application/xml');if(xml.querySelector('parsererror'))throw new Error();
            if(!['WMT_MS_Capabilities','WMS_Capabilities'].includes(xml.documentElement.localName))throw new Error();
            const layers=[...xml.getElementsByTagNameNS('*','Layer')].map(layer=>({name:direct(layer,'Name'),title:direct(layer,'Title'),ok:supported(layer)})).filter(l=>l.name&&l.ok);
            if(disposed)return;removeWms(map);allowed=new Set();select.replaceChildren(new Option('Tidak ditampilkan',''));
            for(const l of layers){if(allowed.has(l.name))continue;allowed.add(l.name);select.append(new Option(l.title||l.name,l.name));}
            select.disabled=!allowed.size;status.textContent=allowed.size?'Pilih layer. Periksa legenda resmi sebelum menggunakan informasi.':'Tidak ada layer EPSG:3857 yang terverifikasi.';
        }catch{if(!disposed){removeWms(map);allowed.clear();select.replaceChildren(new Option('Tidak ditampilkan',''));select.disabled=true;status.textContent='Daftar WMS tidak tersedia (jaringan, CORS, atau format respons). Gunakan sumber resmi.';}}
        finally{clearTimeout(timeout);controller=null;if(!disposed)button.disabled=false;}
    };
    const onChange=()=>{try{loaded=false;if(!select.value){removeWms(map);status.textContent='Layer WMS tidak ditampilkan.';return;}status.textContent='Memuat tile WMS; belum terverifikasi.';addPvmbgWmsLayer(map,select.value,allowed);}catch{removeWms(map);status.textContent='Layer WMS gagal diaktifkan.';}};
    const observer=new MutationObserver(()=>{if(document.documentElement.dataset.mode!=='pakar'&&select.value){select.value='';onChange();}});observer.observe(document.documentElement,{attributes:true,attributeFilter:['data-mode']});
    button.addEventListener('click',onLoad);select.addEventListener('change',onChange);
    return ()=>{disposed=true;controller?.abort();observer.disconnect();button.removeEventListener('click',onLoad);select.removeEventListener('change',onChange);map.off('error',onError);map.off('sourcedata',onSource);removeWms(map);};
}
