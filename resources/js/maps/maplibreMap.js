import maplibregl from 'maplibre-gl';
import 'maplibre-gl/dist/maplibre-gl.css';

const HOME = { center: [118, -2.5], zoom: 4, pitch: 0, bearing: 0 };
const OSM = '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a> (ODbL)';
const TOPO = `${OSM} | DEM: SRTM, Sonny | © <a href="https://opentopomap.org/about">OpenTopoMap</a> (CC BY-SA)`;
export class RaksaMap {
    constructor(container) {
        this.map = new maplibregl.Map({
            container, ...HOME, maxZoom: 18, maxPitch: 65, renderWorldCopies: false,
            attributionControl: false, cooperativeGestures: true,
            style: { version: 8, sources: {
                'basemap-osm': { type: 'raster', tiles: ['https://tile.openstreetmap.org/{z}/{x}/{y}.png'], tileSize: 256, maxzoom: 19, attribution: OSM },
            }, layers: [{ id: 'basemap-osm', type: 'raster', source: 'basemap-osm' }] },
        });
        this.map.addControl(new maplibregl.NavigationControl({visualizePitch: true}), 'top-right');
        this.map.addControl(new maplibregl.ScaleControl({unit:'metric'}));
        this.map.addControl(new maplibregl.AttributionControl({compact:false}));
    }
    setBasemap(value) {
        if (!['osm','topo'].includes(value)) return;
        const map = this.map;
        if (value === 'topo' && !map.getSource('basemap-topo')) {
            map.addSource('basemap-topo', {type:'raster', tiles:['https://a.tile.opentopomap.org/{z}/{x}/{y}.png'], tileSize:256,maxzoom:17, attribution:TOPO});
            map.addLayer({id:'basemap-topo',type:'raster',source:'basemap-topo'}, 'basemap-osm');
        }
        for (const key of ['osm','topo']) if (map.getLayer(`basemap-${key}`)) map.setLayoutProperty(`basemap-${key}`,'visibility',key===value?'visible':'none');
    }
    setTerrain(enabled) {
        const map = this.map;
        if (enabled && !map.getSource('raksa-dem')) map.addSource('raksa-dem', {type:'raster-dem',tiles:['https://s3.amazonaws.com/elevation-tiles-prod/terrarium/{z}/{x}/{y}.png'],tileSize:256,encoding:'terrarium',maxzoom:15,attribution:'<a href="https://registry.opendata.aws/terrain-tiles/">AWS Terrain Tiles</a> / Mapzen, sumber elevasi beragam'});
        map.setTerrain(enabled ? {source:'raksa-dem',exaggeration:1} : null);
        map.jumpTo({pitch:enabled?48:0,bearing:0});
    }
    reset() { this.map.jumpTo({...HOME,pitch:this.map.getTerrain()?48:0}); }
    destroy() { this.map.remove(); }
}
