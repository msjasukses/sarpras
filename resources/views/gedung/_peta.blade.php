{{-- Pustaka peta 3D bersama (halaman peta & formulir gedung). Sertakan sebelum @push('scripts') halaman. --}}
@push('styles')
<link href="https://cdn.jsdelivr.net/npm/maplibre-gl@5.24.1/dist/maplibre-gl.css" rel="stylesheet">
<style>
    .peta3d { height: calc(100vh - 250px); min-height: 440px; border-radius: 12px; overflow: hidden; background: #e2e8f0; }
    .peta3d .peta-pesan { position: absolute; inset: 0; z-index: 5; display: flex; align-items: center; justify-content: center; padding: 2rem; text-align: center; background: #f1f5f9; color: #475569; }
</style>
@endpush
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/maplibre-gl@5.24.1/dist/maplibre-gl.js"></script>
<script>
const Peta3D = {
    LAPISAN_OSM: 'building-3d', // lapisan bangunan 3D bawaan gaya peta
    SATELIT: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}?blankTile=false',
    KOSONG: { type: 'FeatureCollection', features: [] },

    /** Buat peta; siap(map) dipanggil setelah gaya peta termuat. Mengembalikan null bila peta tidak bisa dibuat. */
    buat(id, opsi, siap) {
        const el = document.getElementById(id);
        const pesan = teks => {
            const p = document.createElement('div');
            p.className = 'peta-pesan';
            p.textContent = teks;
            el.append(p);
            return p;
        };
        if (!window.maplibregl) { pesan('Peta tidak dapat dimuat. Periksa koneksi internet, lalu muat ulang halaman.'); return null; }

        let map;
        try {
            map = new maplibregl.Map({
                container: id, style: 'https://tiles.openfreemap.org/styles/liberty',
                center: [118, -2.5], zoom: 4, maxPitch: 75, canvasContextAttributes: { antialias: true }, ...opsi,
            });
        } catch (e) {
            pesan('Browser ini tidak mendukung tampilan 3D (WebGL).');
            return null;
        }
        map.addControl(new maplibregl.NavigationControl({ visualizePitch: true }));
        map.addControl(new maplibregl.FullscreenControl());
        map.addControl(new maplibregl.ScaleControl());

        let termuat = false, gagal = null;
        map.on('error', () => { if (!termuat && !gagal) gagal = pesan('Peta tidak dapat dimuat. Periksa koneksi internet, lalu muat ulang halaman.'); });
        map.once('style.load', () => {
            termuat = true;
            gagal?.remove();
            map.resize(); // ukuran wadah bisa berubah selama halaman dimuat
            map.addSource('satelit', {
                type: 'raster', tileSize: 256, maxzoom: 19,
                tiles: [this.SATELIT],
                attribution: 'Citra © Esri, Maxar, Earthstar Geographics',
            });
            map.addLayer({ id: 'satelit', type: 'raster', source: 'satelit', layout: { visibility: 'none' } }, 'building');
            siap(map);
        });
        return map;
    },

    tampil(map, lapisan, ya) { map.setLayoutProperty(lapisan, 'visibility', ya ? 'visible' : 'none'); },

    /** Baca "-6.2, 106.8" atau format derajat Google Maps (6°12'00.0"S 106°49'00.0"E). Hasil {lat, lng} atau null. */
    bacaKoordinat(teks) {
        let lat, lng;
        const dms = [...teks.matchAll(/(\d+)\s*°\s*(?:(\d+)\s*['′’]\s*)?(?:([\d.]+)\s*["″”]\s*)?([NSEWUBT])/gi)];
        if (dms.length === 2) {
            [lat, lng] = dms.map(m => (+m[1] + (+m[2] || 0) / 60 + (+m[3] || 0) / 3600) * (/[SW]/i.test(m[4]) ? -1 : 1));
        } else {
            const m = teks.trim().match(/^\(?\s*(-?\d+(?:\.\d+)?)\s*[,;\s]\s*(-?\d+(?:\.\d+)?)\s*\)?$/);
            if (!m) return null;
            [lat, lng] = [+m[1], +m[2]];
        }
        return Math.abs(lat) <= 90 && Math.abs(lng) <= 180 ? { lat, lng } : null;
    },

    /** Denah gedung; bila belum digambar, pakai kotak perkiraan 20 × 20 m di titik koordinat. */
    denah(g) {
        if (Array.isArray(g.denah) && g.denah.length >= 3) return g.denah;
        const dLat = 10 / 111320, dLng = dLat / Math.max(Math.cos(g.latitude * Math.PI / 180), .01);
        return [[-1, -1], [1, -1], [1, 1], [-1, 1]].map(([x, y]) => [g.longitude + x * dLng, g.latitude + y * dLat]);
    },

    /** Setiap lantai menjadi satu balok ditambah garis pembatas, supaya jumlah lantai terlihat dan bisa diklik. */
    fiturGedung(g) {
        const d = this.denah(g), geometry = { type: 'Polygon', coordinates: [[...d, d[0]]] }, fitur = [];
        for (let i = 0; i < g.jumlah_lantai; i++) {
            const dasar = i * g.tinggi_lantai, atas = dasar + g.tinggi_lantai;
            fitur.push({ type: 'Feature', geometry, properties: { id: g.id, warna: g.warna, dasar, atas: atas - .4 } });
            fitur.push({ type: 'Feature', geometry, properties: { id: g.id, warna: '#334155', dasar: atas - .4, atas } });
        }
        return fitur;
    },

    tambahLapisanGedung(map, daftar) {
        map.addSource('gedung', { type: 'geojson', data: this.KOSONG });
        map.addLayer({
            id: 'gedung', type: 'fill-extrusion', source: 'gedung',
            paint: { 'fill-extrusion-color': ['get', 'warna'], 'fill-extrusion-base': ['get', 'dasar'], 'fill-extrusion-height': ['get', 'atas'] },
        });
        this.filterOsm = map.getFilter(this.LAPISAN_OSM);
        const osm = map.getStyle().layers.find(l => l.id === this.LAPISAN_OSM);
        map.addSource('sekitar', { type: 'geojson', data: this.KOSONG });
        map.addLayer({ id: 'sekitar', type: osm.type, source: 'sekitar', minzoom: osm.minzoom, paint: osm.paint }, this.LAPISAN_OSM);
        map.on('sourcedata', e => { if (e.sourceId === 'openmaptiles' && e.tile) this.isiSekitar(map); });
        this.isiGedung(map, daftar);
    },

    isiGedung(map, daftar) {
        map.getSource('gedung').setData({ type: 'FeatureCollection', features: daftar.flatMap(g => this.fiturGedung(g)) });
        // Sembunyikan bangunan bawaan peta di lokasi yang sama agar tidak bertumpuk
        const titik = daftar.flatMap(g => { // tengah denah + titik antara tengah dan tiap sudut
            const d = this.denah(g), t = this.tengah(d);
            return [t, ...d.map(s => this.tengah([s, t]))];
        });
        this.titikTutup = titik;
        this.tertutup = ['<=', ['distance', { type: 'MultiPoint', coordinates: titik }], 0];
        map.setFilter(this.LAPISAN_OSM, titik.length ? ['all', this.filterOsm, ['!', this.tertutup]] : this.filterOsm);
        this.isiSekitar(map);
    },

    /**
     * Data peta menggabungkan banyak bangunan menjadi satu fitur, jadi menyembunyikan satu bangunan ikut
     * menyembunyikan tetangganya. Tetangga itu digambar ulang di lapisan "sekitar".
     */
    isiSekitar(map) {
        const fitur = !this.titikTutup.length ? [] : map
            .querySourceFeatures('openmaptiles', { sourceLayer: 'building', filter: ['all', this.filterOsm, this.tertutup] })
            .flatMap(f => {
                const { type, coordinates } = f.geometry;
                return (type === 'MultiPolygon' ? coordinates : [coordinates]).map(c => ({
                    type: 'Feature', properties: f.properties, geometry: { type: 'Polygon', coordinates: c },
                }));
            })
            .filter(f => {
                const [denah] = this.daftarDenah(f.geometry);
                return !this.titikTutup.some(t => this.diDalam(t, denah));
            });
        map.getSource('sekitar').setData({ type: 'FeatureCollection', features: fitur });
    },

    tengah(denah) {
        return [0, 1].map(i => denah.reduce((n, t) => n + t[i], 0) / denah.length);
    },

    /** Apakah titik [lng, lat] berada di dalam denah? */
    diDalam([x, y], denah) {
        let dalam = false;
        for (let i = 0, j = denah.length - 1; i < denah.length; j = i++) {
            const [a, b] = denah[i], [c, d] = denah[j];
            if ((b > y) !== (d > y) && x < (c - a) * (y - b) / (d - b) + a) dalam = !dalam;
        }
        return dalam;
    },

    luas(denah) {
        const [x0, y0] = denah[0];
        return Math.abs(denah.reduce((n, p, i) => {
            const q = denah[(i + 1) % denah.length];
            return n + (p[0] - x0) * (q[1] - y0) - (q[0] - x0) * (p[1] - y0);
        }, 0));
    },

    /** Pecah geometri peta menjadi daftar denah. Halaman tengah (lubang) disambung ke tepi luar agar tetap satu garis. */
    daftarDenah(geometri) {
        const poligon = geometri.type === 'MultiPolygon' ? geometri.coordinates : [geometri.coordinates];
        return poligon.map(cincin => {
            let [luar, ...lubang] = cincin.map(c => c.slice(0, -1));
            lubang.forEach(h => {
                let dekat = [Infinity, 0, 0];
                luar.forEach((p, i) => h.forEach((q, j) => {
                    const jarak = (p[0] - q[0]) ** 2 + (p[1] - q[1]) ** 2;
                    if (jarak < dekat[0]) dekat = [jarak, i, j];
                }));
                const [, i, j] = dekat;
                luar = [...luar.slice(0, i + 1), ...h.slice(j), ...h.slice(0, j + 1), ...luar.slice(i)];
            });
            return luar;
        });
    },

    /**
     * Bangunan di data peta sering bergeser beberapa meter dari foto satelit. Cari geseran [lng, lat] yang paling
     * membedakan warna di dalam denah (atap) dengan warna di sekelilingnya. Hasil [0, 0] bila tidak yakin.
     */
    async geseran(daftar) {
        const Z = 18, n = 256 * 2 ** Z, BATAS = 12; // piksel, sekitar 7 m
        const px = ([lng, lat]) => [(lng + 180) / 360 * n, (1 - Math.asinh(Math.tan(lat * Math.PI / 180)) / Math.PI) / 2 * n];
        try {
            const denah = daftar.map(d => d.map(px)), [xs, ys] = [0, 1].map(i => denah.flat().map(p => p[i]));
            const x0 = Math.floor(Math.min(...xs) / 256 - .1), y0 = Math.floor(Math.min(...ys) / 256 - .1), x1 = Math.floor(Math.max(...xs) / 256 + .1), y1 = Math.floor(Math.max(...ys) / 256 + .1);
            if ((x1 - x0 + 1) * (y1 - y0 + 1) > 36) return [0, 0];
            const c = Object.assign(document.createElement('canvas'), { width: (x1 - x0 + 1) * 256, height: (y1 - y0 + 1) * 256 }), k = c.getContext('2d', { willReadFrequently: true });
            const petak = [];
            for (let x = x0; x <= x1; x++) for (let y = y0; y <= y1; y++) petak.push((async () => {
                const gambar = Object.assign(new Image(), { crossOrigin: 'anonymous', src: this.SATELIT.replace('{z}', Z).replace('{y}', y).replace('{x}', x) });
                await gambar.decode();
                k.drawImage(gambar, (x - x0) * 256, (y - y0) * 256);
            })());
            await Promise.all(petak);
            const foto = k.getImageData(0, 0, c.width, c.height).data;

            // Titik contoh di dalam denah dan di pinggir luarnya
            const contoh = denah.map(d => {
                const dalam = [], luar = [], [a, b] = [0, 1].map(i => d.map(p => p[i]));
                for (let x = Math.floor(Math.min(...a)) - 6; x < Math.max(...a) + 6; x++) for (let y = Math.floor(Math.min(...b)) - 6; y < Math.max(...b) + 6; y++) {
                    if (this.diDalam([x, y], d)) dalam.push([x, y]);
                    else if ([[5, 0], [-5, 0], [0, 5], [0, -5]].some(([p, q]) => this.diDalam([x + p, y + q], d))) luar.push([x, y]);
                }
                return { dalam, luar };
            }).filter(s => s.dalam.length > 60);
            const warna = (titik, dx, dy) => {
                const jumlah = [0, 0, 0], kuadrat = [0, 0, 0];
                titik.forEach(([x, y]) => {
                    const i = ((y + dy - y0 * 256) * c.width + x + dx - x0 * 256) * 4;
                    for (let w = 0; w < 3; w++) { jumlah[w] += foto[i + w]; kuadrat[w] += foto[i + w] ** 2; }
                });
                return jumlah.map((j, w) => [j / titik.length, kuadrat[w] / titik.length - (j / titik.length) ** 2]);
            };
            const nilai = (dx, dy) => contoh.reduce((total, s) => {
                const a = warna(s.dalam, dx, dy), b = warna(s.luar, dx, dy);
                return total + s.dalam.length * a.reduce((h, [m, v], w) => h + (m - b[w][0]) ** 2 / (v + b[w][1] + 50), 0);
            }, 0);
            const asal = nilai(0, 0);
            let baik = [asal, 0, 0];
            for (let dx = -BATAS; dx <= BATAS; dx++) for (let dy = -BATAS; dy <= BATAS; dy++) {
                const s = nilai(dx, dy);
                if (s > baik[0]) baik = [s, dx, dy];
            }
            const [s, dx, dy] = baik;
            if (!contoh.length || s < asal * 1.25 || Math.max(Math.abs(dx), Math.abs(dy)) === BATAS) return [0, 0];
            return [dx / n * 360, -dy / n * 360 * Math.cos(daftar[0][0][1] * Math.PI / 180)];
        } catch {
            return [0, 0]; // foto satelit tidak dapat dimuat
        }
    },

    jumlahLantai(tinggi, perLantai = 3.5) {
        return Math.min(Math.max(Math.round((tinggi || perLantai) / perLantai), 1), 100);
    },

    /** Bangunan bawaan peta yang diklik: {denah, tinggi} atau null. */
    bangunanDiklik(map, titik) {
        const f = map.queryRenderedFeatures(titik, { layers: [this.LAPISAN_OSM, 'sekitar'] })[0];
        if (!f) return null;
        // Satu fitur bisa berisi banyak bangunan. Kaki bangunan ada di bawah titik klik pada layar, jadi telusuri ke bawah.
        const daftar = this.daftarDenah(f.geometry);
        for (let y = titik.y; y < map.getContainer().clientHeight + 300; y += 2) {
            const denah = daftar.find(d => this.diDalam(map.unproject([titik.x, y]).toArray(), d));
            if (denah) return { denah, tinggi: f.properties.render_height };
        }
        return null;
    },

    /** Kata-kata nama sekolah dalam bentuk seragam: "SMA Negeri 08 Jakarta" = "SMAN 8 JAKARTA". */
    kataSekolah(nama) {
        return new Set(nama.toLowerCase().replace(/[^a-z0-9]+/g, ' ')
            .replace(/\b(tk|sd|smp|sma|smk|slb|mi|mts|ma)\s?(?:negeri|n)\b/g, '$1n')
            .replace(/\b(tk|sd|smp|sma|smk|slb)(?:s| swasta)\b/g, '$1')
            .replace(/\b0+(\d)/g, '$1').trim().split(' '));
    },

    /** Titik sekolah bernama sama di data peta yang sedang termuat, atau undefined. Koordinat resmi sering meleset. */
    titikSekolah(map, nama, titik, jauh = 1000) {
        const asal = new maplibregl.LngLat(...titik), kata = this.kataSekolah(nama);
        return map.querySourceFeatures('openmaptiles', { sourceLayer: 'poi' })
            .filter(f => f.geometry.type === 'Point' && f.properties.name)
            .map(f => ({ titik: f.geometry.coordinates, jarak: asal.distanceTo(new maplibregl.LngLat(...f.geometry.coordinates)), kata: this.kataSekolah(f.properties.name) }))
            .filter(p => {
                const [kecil, besar] = p.kata.size < kata.size ? [p.kata, kata] : [kata, p.kata];
                return p.jarak < jauh && kecil.size > 1 && [...kecil].every(k => besar.has(k));
            })
            .sort((a, b) => a.jarak - b.jarak)[0]?.titik;
    },

    /** Cari bangunan milik sekolah pada data peta yang sedang termuat. */
    bangunanSekolah(map, nama, titik) {
        const data = lapisan => map.querySourceFeatures('openmaptiles', { sourceLayer: lapisan });
        const cocok = this.titikSekolah(map, nama, titik), pusat = cocok ?? titik;

        const area = data('landuse').filter(f => f.properties.class === 'school')
            .flatMap(f => this.daftarDenah(f.geometry)).filter(d => this.diDalam(pusat, d));
        const bangunan = data('building')
            .flatMap(f => this.daftarDenah(f.geometry).map(denah => ({ denah, tinggi: f.properties.render_height })))
            .filter(b => area.length ? area.some(a => this.diDalam(this.tengah(b.denah), a)) : this.diDalam(pusat, b.denah))
            .sort((a, b) => this.luas(b.denah) - this.luas(a.denah))
            // Data di batas petak peta bisa ganda: buang yang sudah tercakup bangunan lebih besar
            .filter((b, i, semua) => !semua.slice(0, i).some(x => this.diDalam(this.tengah(b.denah), x.denah)));
        return { pusat, cocok: !!cocok, bangunan };
    },
};
</script>
@endpush
