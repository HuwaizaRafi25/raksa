/* RAKSA: cache publik Paspor Siaga saja. Tidak menyimpan API, QR, PII, tile, POST. */
const PREFIX='raksa-passport-shell-v1-', META='raksa-passport-shell-meta-v1', POINTER='/__raksa_passport_cache_pointer__', SHELL='/paspor-siaga';
const origin=self.location.origin;
self.addEventListener('install',e=>e.waitUntil(self.skipWaiting()));
self.addEventListener('activate',e=>e.waitUntil(self.clients.claim()));
function publicAsset(path){return typeof path==='string'&&/^assets\/[A-Za-z0-9_.-]+\.(?:js|css|woff2?|png|svg|webp)$/.test(path);}
function absolute(path){return new URL(path,origin).href;}
async function activeCache(){const meta=await caches.open(META),r=await meta.match(absolute(POINTER));if(!r)return null;const name=await r.text();return name.startsWith(PREFIX)&&await caches.has(name)?caches.open(name):null;}
async function fetchPublic(path){const r=await fetch(absolute(path),{cache:'no-store',credentials:'omit',redirect:'error'});if(!r.ok||r.type!=='basic'||r.headers.has('Content-Range'))throw Error('Aset publik gagal');return r;}
function manifestAssets(m){
 const files=new Set(),visited=new Set();
 function walk(key,dynamic=false){const token=key+'|'+dynamic;if(visited.has(token))return;visited.add(token);const x=m[key];if(!x||!publicAsset(x.file))throw Error('Manifest tidak valid');files.add('/build/'+x.file);for(const f of [...(x.css||[]),...(x.assets||[])]){if(!publicAsset(f))throw Error('Aset manifest tidak valid');files.add('/build/'+f);}for(const child of x.imports||[])walk(child,dynamic);if(dynamic)for(const child of x.dynamicImports||[])walk(child,true);}
 walk('resources/js/app.js');walk('resources/css/app.css');walk('resources/js/passport/index.js',true);
 return [...files];
}
async function warm(){
 const manifest=await (await fetchPublic('/build/manifest.json')).json();const files=manifestAssets(manifest);
 const shell=await fetchPublic(SHELL);const html=await shell.clone().text();
 if(!shell.headers.get('Content-Type')?.includes('text/html')||!html.includes('data-raksa-passport')||!html.includes('/build/'+manifest['resources/js/app.js'].file)||!html.includes('/build/'+manifest['resources/css/app.css'].file))throw Error('Shell tidak sesuai dengan manifest build');
 const cacheName=PREFIX+Date.now()+'-'+Math.random().toString(36).slice(2);const cache=await caches.open(cacheName);
 try{
   // Aset yang diperlukan wajib sukses. Cache baru dipublikasikan setelah seluruhnya siap.
   for(const f of files){const r=await fetchPublic(f);await cache.put(absolute(f),r);}
   for(const f of ['/images/brand/logo-raksa.webp','/images/brand/logo-raksa.png','/images/patterns/batik-kawung-raksa.svg']){try{await cache.put(absolute(f),await fetchPublic(f));}catch{/* Dekorasi tidak wajib untuk akses formulir. */}}
   await cache.put(absolute(SHELL),shell);const meta=await caches.open(META);await meta.put(absolute(POINTER),new Response(cacheName));
 }catch(e){await caches.delete(cacheName);throw e;}
 for(const name of await caches.keys())if(name.startsWith(PREFIX)&&name!==cacheName)await caches.delete(name);
}
let pending=Promise.resolve();
self.addEventListener('message',e=>{if(e.data?.type!=='RAKSA_PASSPORT_WARM'||!e.ports[0]||!e.source?.url)return;const u=new URL(e.source.url);if(u.origin!==origin||u.pathname!==SHELL)return;const port=e.ports[0];const task=pending.then(warm);pending=task.catch(()=>{});e.waitUntil(task.then(()=>port.postMessage({ok:true}),()=>port.postMessage({ok:false})));});
self.addEventListener('fetch',e=>{
 const req=e.request,u=new URL(req.url);if(req.method!=='GET'||u.origin!==origin)return;
 if(req.mode==='navigate'&&u.pathname===SHELL&&!u.search){e.respondWith((async()=>{try{return await fetch(req);}catch{const cache=await activeCache(),stored=await cache?.match(absolute(SHELL));return stored||new Response('Paspor Siaga belum disiapkan untuk akses offline. Sambungkan perangkat ke internet.',{status:503,headers:{'Content-Type':'text/plain; charset=utf-8'}});}})());return;}
 if(u.search||(!/^\/build\/assets\/[A-Za-z0-9_.-]+\.(?:js|css|woff2?|png|svg|webp)$/.test(u.pathname)&&!/^\/images\/(?:brand|patterns)\/[A-Za-z0-9_.-]+$/.test(u.pathname)))return;
 e.respondWith((async()=>{try{return await fetch(req);}catch{const cache=await activeCache(),stored=await cache?.match(req.url);return stored||Response.error();}})());
});
