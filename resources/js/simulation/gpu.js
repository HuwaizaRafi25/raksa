/**
 * Lapisan simulasi yang digambar langsung oleh GPU di dalam peta.
 * Tidak ada gambar kotak perantara, jadi hasil tidak pernah terpotong tepi gambar dan tetap halus di semua zoom.
 */
const EARTH_M = 40075016.686;
const mercX = lon => (lon + 180) / 360;
const mercY = lat => (1 - Math.asinh(Math.tan(lat * Math.PI / 180)) / Math.PI) / 2;
const rgb = hex => [1, 3, 5].map(i => parseInt(hex.slice(i, i + 2), 16) / 255);
const vec3 = color => `vec3(${color.map(v => v.toFixed(4)).join(',')})`;

class GpuLayer {
    constructor(map, id, center, before) {
        this.id = id; this.type = 'custom'; this.renderingMode = '2d'; this.map = map;
        this.origin = [mercX(center.lon), mercY(center.lat)]; this.cosLat = Math.cos(center.lat * Math.PI / 180);
        this.frame = 0; this.before = map.getLayer(before) ? before : undefined;
    }
    mount() { this.map.addLayer(this, this.before); return this; }
    draw(frame) { this.frame = frame; this.map.triggerRepaint(); }
    remove() { if (this.map.getLayer(this.id)) this.map.removeLayer(this.id); }
    onRemove(map, gl) { if (this.program) gl.deleteProgram(this.program); (this.trash ?? []).forEach(free => free(gl)); }

    build(gl, vertex, fragment) {
        const program = gl.createProgram();
        for (const [type, source] of [[gl.VERTEX_SHADER, vertex], [gl.FRAGMENT_SHADER, fragment]]) {
            const shader = gl.createShader(type); gl.shaderSource(shader, `#version 300 es\nprecision highp float;\n${source}`); gl.compileShader(shader);
            if (!gl.getShaderParameter(shader, gl.COMPILE_STATUS)) throw new Error(gl.getShaderInfoLog(shader));
            gl.attachShader(program, shader);
        }
        gl.linkProgram(program); this.program = program; this.places = new Map(); this.trash = [];
        this.vao = gl.createVertexArray(); this.trash.push(g => g.deleteVertexArray(this.vao));
    }
    at(gl, name) { if (!this.places.has(name)) this.places.set(name, gl.getUniformLocation(this.program, name)); return this.places.get(name); }
    buffer(gl, data) { const buffer = gl.createBuffer(); gl.bindBuffer(gl.ARRAY_BUFFER, buffer); gl.bufferData(gl.ARRAY_BUFFER, data, gl.STATIC_DRAW); this.trash.push(g => g.deleteBuffer(buffer)); return buffer; }

    /** Koordinat dihitung relatif terhadap pusat: angka Mercator penuh terlalu besar untuk presisi GPU. */
    matrix({ defaultProjectionData: { mainMatrix: m } }) {
        const [x, y] = this.origin, out = new Float32Array(m);
        for (let i = 0; i < 4; i++) out[12 + i] = m[i] * x + m[4 + i] * y + m[12 + i];
        return out;
    }
    render(gl, args) {
        if (this.broken) return;
        try { if (!this.program) this.setup(gl); } catch (error) { this.broken = true; console.error('[RAKSA] GPU:', error); return; }
        gl.useProgram(this.program); gl.bindVertexArray(this.vao);
        gl.enable(gl.BLEND); gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA); gl.disable(gl.DEPTH_TEST); gl.disable(gl.STENCIL_TEST);
        gl.uniformMatrix4fv(this.at(gl, 'uMatrix'), false, this.matrix(args));
        this.paint(gl, this.map);
        gl.bindVertexArray(null);
    }
}

const exaggeration = map => map.getTerrain()?.exaggeration ?? 1;
const pixelsPerKm = (map, cosLat) => 512 * 2 ** map.getZoom() / (EARTH_M / 1000 * cosLat);

/** Butiran abu. Seluruh perjalanan disimpan sekali di GPU; tiap bingkai hanya mencampur dua posisi. */
export class AshLayer extends GpuLayer {
    /** `strength` 0..1 = kepekatan gambar. Letusan kecil digambar lebih tipis. */
    constructor(map, id, center, result, { dark, before, strength = 1 }) {
        super(map, id, center, before);
        const { frames, count, lonlat, phase, altitude } = result, data = new Float32Array(frames * count * 4), up = 1 / (EARTH_M * this.cosLat);
        for (let i = 0; i < phase.length; i++) { data[i * 4] = mercX(lonlat[i * 2]) - this.origin[0]; data[i * 4 + 1] = mercY(lonlat[i * 2 + 1]) - this.origin[1]; data[i * 4 + 2] = altitude[i] * up; data[i * 4 + 3] = phase[i]; }
        Object.assign(this, { frames, count, data, dark, strength });
    }
    setup(gl) {
        this.build(gl, `in vec4 aFrom; in vec4 aTo; uniform mat4 uMatrix; uniform float uMix, uSize, uLift; out float vAir; out float vShow;
            void main() {
                vec3 at = mix(aFrom.xyz, aTo.xyz, uMix); at.z *= uLift;
                vShow = aFrom.w > 0.5 ? 1.0 : (aTo.w > 0.5 ? uMix : 0.0);
                vAir = aTo.w > 1.5 ? (aFrom.w > 1.5 ? 0.0 : 1.0 - uMix) : 1.0;
                gl_Position = vShow > 0.0 ? uMatrix * vec4(at, 1.0) : vec4(2.0, 2.0, 2.0, 1.0);
                gl_PointSize = uSize * mix(0.8, 1.0, vAir);
            }`, `in float vAir; in float vShow; uniform vec3 uAir; uniform float uStrength; out vec4 color;
            void main() {
                float d = length(gl_PointCoord - 0.5) * 2.0; if (d > 1.0) discard;
                float soft = (1.0 - d) * (1.0 - d), a = soft * vShow * uStrength * mix(0.85, 1.0, vAir);
                color = vec4(mix(vec3(0.784, 0.329, 0.0), uAir, vAir) * a, a);
            }`);
        gl.bindVertexArray(this.vao);
        this.store = this.buffer(gl, this.data); this.data = null;
        this.from = gl.getAttribLocation(this.program, 'aFrom'); this.to = gl.getAttribLocation(this.program, 'aTo');
        gl.enableVertexAttribArray(this.from); gl.enableVertexAttribArray(this.to);
    }
    paint(gl, map) {
        const base = Math.min(this.frames - 1, Math.floor(this.frame)), next = Math.min(this.frames - 1, base + 1), stride = this.count * 16;
        gl.bindBuffer(gl.ARRAY_BUFFER, this.store);
        gl.vertexAttribPointer(this.from, 4, gl.FLOAT, false, 0, base * stride); gl.vertexAttribPointer(this.to, 4, gl.FLOAT, false, 0, next * stride);
        const size = Math.max(11, Math.min(120, pixelsPerKm(map, this.cosLat) * 13));
        gl.uniform1f(this.at(gl, 'uMix'), this.frame - base); gl.uniform1f(this.at(gl, 'uSize'), size * map.getPixelRatio()); gl.uniform1f(this.at(gl, 'uLift'), exaggeration(map));
        gl.uniform1f(this.at(gl, 'uStrength'), (this.dark ? 0.15 : 0.17) * this.strength); gl.uniform3fv(this.at(gl, 'uAir'), this.dark ? [0.88, 0.91, 0.93] : [0.2, 0.22, 0.26]);
        gl.drawArrays(gl.POINTS, 0, this.count);
    }
}

/** Waktu tiba gelombang. Tepi daerah hitungan memudar, tidak pernah terpotong lurus. */
export const WAVE = [[10, '#78082A', 'Kurang dari 10 menit'], [20, '#B03014', '10 sampai 20 menit'], [30, '#D55E00', '20 sampai 30 menit'], [45, '#E69F00', '30 sampai 45 menit'], [60, '#F0CD6E', '45 sampai 60 menit'], [Infinity, '#A0CEE8', 'Lebih dari 60 menit']];
export class WaveLayer extends GpuLayer {
    constructor(map, id, center, { grid, times, limit, before }) {
        super(map, id, center, before);
        const world = 256 * 2 ** grid.z, left = grid.x0 / world - this.origin[0], top = grid.y0 / world - this.origin[1], w = grid.width / world, h = grid.height / world;
        this.corners = new Float32Array([left, top, 0, 0, left + w, top, 1, 0, left, top + h, 0, 1, left + w, top + h, 1, 1]);
        this.values = Float32Array.from(times, t => (Number.isFinite(t) ? t : -1));
        Object.assign(this, { width: grid.width, height: grid.height, limit });
    }
    setup(gl) {
        const steps = WAVE.slice(1).map(([, color], i) => `c = mix(c, ${vec3(rgb(color))}, smoothstep(${(WAVE[i][0] - 0.8).toFixed(1)}, ${(WAVE[i][0] + 0.8).toFixed(1)}, t));`).join('\n');
        this.build(gl, 'in vec4 aAt; uniform mat4 uMatrix; out vec2 vUv; void main() { vUv = aAt.zw; gl_Position = uMatrix * vec4(aAt.xy, 0.0, 1.0); }', `in vec2 vUv; uniform highp sampler2D uTimes; uniform vec2 uSize; uniform float uNow, uLimit; out vec4 color;
            void main() {
                vec2 p = vUv * uSize - 0.5, f = fract(p); ivec2 at = ivec2(floor(p)), end = ivec2(uSize) - 1;
                float sum = 0.0, sea = 0.0;
                for (int i = 0; i < 4; i++) {
                    ivec2 o = ivec2(i & 1, i >> 1); float v = texelFetch(uTimes, clamp(at + o, ivec2(0), end), 0).r;
                    float w = (o.x == 1 ? f.x : 1.0 - f.x) * (o.y == 1 ? f.y : 1.0 - f.y);
                    if (v >= 0.0) { sum += v * w; sea += w; }
                }
                if (sea < 0.05) discard;
                float t = sum / sea, since = uNow - t; if (since < 0.0) discard;
                vec3 c = ${vec3(rgb(WAVE[0][1]))};
                ${steps}
                float hour = t / 15.0, line = abs(fract(hour - 0.5) - 0.5) / max(fwidth(hour), 1e-4);
                c = mix(c, vec3(1.0), (1.0 - smoothstep(0.6, 1.5, line)) * 0.35 * step(1.0, t));
                // Riak di belakang muka gelombang hanya hiasan gerak; warnanya tetap waktu tiba.
                c += 0.1 * sin(since * 1.6) * exp(-since / 9.0);
                float front = uNow > 0.1 ? 1.0 - smoothstep(0.0, 2.2, since) : 0.0;
                vec2 edge = min(vUv, 1.0 - vUv);
                float a = mix(0.74, 0.95, front) * smoothstep(0.3, 0.7, sea) * smoothstep(0.0, 0.05, min(edge.x, edge.y)) * (1.0 - smoothstep(uLimit * 0.86, uLimit, t));
                color = vec4(mix(c, vec3(1.0), front) * a, a);
            }`);
        gl.bindVertexArray(this.vao);
        this.buffer(gl, this.corners); const at = gl.getAttribLocation(this.program, 'aAt'); gl.enableVertexAttribArray(at); gl.vertexAttribPointer(at, 4, gl.FLOAT, false, 0, 0);
        this.texture = gl.createTexture(); this.trash.push(g => g.deleteTexture(this.texture));
        gl.activeTexture(gl.TEXTURE0); gl.bindTexture(gl.TEXTURE_2D, this.texture);
        gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, false); gl.pixelStorei(gl.UNPACK_PREMULTIPLY_ALPHA_WEBGL, false); gl.pixelStorei(gl.UNPACK_ALIGNMENT, 4);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.R32F, this.width, this.height, 0, gl.RED, gl.FLOAT, this.values); this.values = null;
        for (const [key, value] of [[gl.TEXTURE_MIN_FILTER, gl.NEAREST], [gl.TEXTURE_MAG_FILTER, gl.NEAREST], [gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE], [gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE]]) gl.texParameteri(gl.TEXTURE_2D, key, value);
    }
    paint(gl) {
        gl.activeTexture(gl.TEXTURE0); gl.bindTexture(gl.TEXTURE_2D, this.texture); gl.uniform1i(this.at(gl, 'uTimes'), 0);
        gl.uniform2f(this.at(gl, 'uSize'), this.width, this.height); gl.uniform1f(this.at(gl, 'uNow'), this.frame); gl.uniform1f(this.at(gl, 'uLimit'), this.limit);
        gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
    }
}

/** Guncangan gempa: rumus yang sama dengan `intensity()` dihitung per piksel, memudar ke luar. */
export class ShakeLayer extends GpuLayer {
    constructor(map, id, source, { reachKm, colors, before }) {
        super(map, id, source, before);
        const half = reachKm * 1000 / (EARTH_M * this.cosLat); this.source = source; this.reach = reachKm; this.colors = colors;
        this.corners = new Float32Array([-half, -half, -1, -1, half, -half, 1, -1, -half, half, -1, 1, half, half, 1, 1]);
    }
    setup(gl) {
        const entries = Object.entries(this.colors), steps = entries.slice(1).map(([level, color]) => `c = mix(c, ${vec3(rgb(color))}, smoothstep(${level}.0 - 0.05, ${level}.0 + 0.05, mmi));`).join('\n');
        this.build(gl, 'in vec4 aAt; uniform mat4 uMatrix; out vec2 vAt; void main() { vAt = aAt.zw; gl_Position = uMatrix * vec4(aAt.xy, 0.0, 1.0); }', `in vec2 vAt; uniform float uReach, uDepth, uMag, uWave; out vec4 color;
            void main() {
                float d = length(vAt) * uReach, r = max(1.0, sqrt(d * d + uDepth * uDepth)), near = -0.209 + 2.042 * exp(uMag - 5.0);
                float mmi = 2.085 + 1.428 * uMag - 1.402 * log(sqrt(r * r + near * near)) + (r > 50.0 ? 0.078 * log(r / 50.0) : 0.0);
                vec3 c = ${vec3(rgb(entries[0][1]))};
                ${steps}
                float rim = 1.0 - smoothstep(0.82, 1.0, length(vAt)), passed = smoothstep(0.0, uReach * 0.03, uWave - d);
                float a = smoothstep(2.6, 3.1, mmi) * rim * mix(0.3, 0.6, passed);
                float w = abs(uWave - d) / fwidth(d), ring = uWave > 0.0 ? (1.0 - smoothstep(1.5, 3.5, w)) * rim : 0.0;
                color = mix(vec4(c * a, a), vec4(0.0, 0.447, 0.698, 1.0), ring);
            }`);
        gl.bindVertexArray(this.vao);
        this.buffer(gl, this.corners); const at = gl.getAttribLocation(this.program, 'aAt'); gl.enableVertexAttribArray(at); gl.vertexAttribPointer(at, 4, gl.FLOAT, false, 0, 0);
    }
    paint(gl) {
        for (const [name, value] of [['uReach', this.reach], ['uDepth', this.source.depthKm], ['uMag', this.source.magnitude], ['uWave', this.frame]]) gl.uniform1f(this.at(gl, name), value);
        gl.drawArrays(gl.TRIANGLE_STRIP, 0, 4);
    }
}

/** Aliran menyusuri lembah: pita halus setebal beberapa piksel, dengan gelombang lumpur yang bergerak ke hilir. */
export class FlowLayer extends GpuLayer {
    constructor(map, id, center, paths, { maxKm, before }) {
        super(map, id, center, before);
        const up = 1 / (EARTH_M * this.cosLat), vertices = []; this.strips = [];
        for (const path of paths) {
            const points = smooth(path), first = vertices.length / 8;
            // Pangkal dan muara meruncing. Cabang tidak, karena ujungnya menyatu dengan alur induk.
            const start = points[0].km, last = points.at(-1), thin = p => Math.max(0.06, Math.min(1, (p.km - start) / 0.9, last.joins ? 1 : (last.km - p.km) / 0.5));
            points.forEach((p, i) => {
                const a = points[Math.max(0, i - 1)], b = points[Math.min(points.length - 1, i + 1)];
                const x = mercX(p.lon) - this.origin[0], y = mercY(p.lat) - this.origin[1], dx = mercX(b.lon) - mercX(a.lon), dy = mercY(b.lat) - mercY(a.lat), length = Math.hypot(dx, dy) || 1;
                for (const side of [-1, 1]) vertices.push(x, y, p.elevation * up, side * thin(p), dx / length, dy / length, p.minutes, p.km);
            });
            this.strips.push([first, points.length * 2]);
        }
        this.data = new Float32Array(vertices); this.maxKm = maxKm;
    }
    setup(gl) {
        this.build(gl, `in vec4 aAt; in vec4 aWay; uniform mat4 uMatrix; uniform float uLift, uWidth, uStep; uniform vec2 uView; out float vSide, vMinute, vKm;
            void main() {
                vec4 here = uMatrix * vec4(aAt.xy, aAt.z * uLift, 1.0), ahead = uMatrix * vec4(aAt.xy + aWay.xy * uStep, aAt.z * uLift, 1.0);
                vec2 way = normalize((ahead.xy / ahead.w - here.xy / here.w) * uView + 1e-9);
                here.xy += vec2(-way.y, way.x) * aAt.w * uWidth / uView * here.w * (1.0 - 0.35 * smoothstep(0.0, 4.0, 4.0 - aWay.w));
                vSide = sign(aAt.w); vMinute = aWay.z; vKm = aWay.w; gl_Position = here;
            }`, `in float vSide, vMinute, vKm; uniform float uNow, uMaxKm; out vec4 color;
            void main() {
                float since = uNow - vMinute; if (since < 0.0) discard;
                float edge = 1.0 - smoothstep(0.7, 1.0, abs(vSide)), tail = 1.0 - smoothstep(uMaxKm * 0.8, uMaxKm, vKm);
                float wave = 0.5 + 0.5 * sin(since * 2.2), head = 1.0 - smoothstep(0.0, 1.6, since);
                vec3 c = mix(mix(vec3(0.47, 0.17, 0.0), vec3(0.66, 0.29, 0.02), wave), vec3(0.95, 0.62, 0.0), head);
                float a = edge * tail; color = vec4(c * a, a);
            }`);
        gl.bindVertexArray(this.vao); this.buffer(gl, this.data); this.data = null;
        [['aAt', 0], ['aWay', 16]].forEach(([name, offset]) => { const at = gl.getAttribLocation(this.program, name); gl.enableVertexAttribArray(at); gl.vertexAttribPointer(at, 4, gl.FLOAT, false, 32, offset); });
    }
    paint(gl, map) {
        const ratio = map.getPixelRatio(), zoom = map.getZoom();
        gl.uniform1f(this.at(gl, 'uLift'), map.getTerrain() ? exaggeration(map) : 0); gl.uniform1f(this.at(gl, 'uNow'), this.frame); gl.uniform1f(this.at(gl, 'uMaxKm'), this.maxKm);
        gl.uniform1f(this.at(gl, 'uWidth'), Math.max(3.2, Math.min(16, 2 ** (zoom - 10) * 3.4)) * ratio); gl.uniform1f(this.at(gl, 'uStep'), 2e-3 / 2 ** zoom);
        gl.uniform2f(this.at(gl, 'uView'), gl.drawingBufferWidth, gl.drawingBufferHeight);
        for (const [first, count] of this.strips) gl.drawArrays(gl.TRIANGLE_STRIP, first, count);
    }
}

/** Jalur per petak bergerigi; rata-rata bergerak membuatnya mengalir. Waktu dan jarak tidak diubah. */
export function smooth(path, reach = 3) {
    return path.map((p, i) => {
        const r = Math.min(reach, i, path.length - 1 - i), part = path.slice(i - r, i + r + 1);
        return { ...p, lat: part.reduce((sum, q) => sum + q.lat, 0) / part.length, lon: part.reduce((sum, q) => sum + q.lon, 0) / part.length };
    });
}
