@extends('layouts.app')
@section('title', 'Denah ' . $gedung->nama)
@section('actions')
    <a href="{{ route('gedung.3d', ['nama' => $gedung->nama]) }}" class="btn btn-outline-secondary"><i class="bi bi-badge-3d"></i> Lihat 3D</a>
    <button type="button" class="btn btn-primary" id="simpan" disabled><i class="bi bi-check-lg"></i> <span>Simpan</span></button>
@endsection

@section('content')
<div class="row g-3">
    <div class="col-lg-9">
        <div class="d-flex flex-wrap gap-2 mb-2 align-items-center">
            <div class="btn-group btn-group-sm" id="alat" role="group" aria-label="Alat gambar">
                <button type="button" class="btn" data-alat="pilih" title="Pilih & geser (V)"><i class="bi bi-cursor"></i> Pilih</button>
                <button type="button" class="btn" data-alat="ruang" title="Gambar ruang: tarik kotak (R)"><i class="bi bi-bounding-box"></i> Ruang</button>
                <button type="button" class="btn" data-alat="tembok" title="Gambar tembok: tarik garis (T)"><i class="bi bi-dash-lg"></i> Tembok</button>
                <button type="button" class="btn" data-alat="jendela" title="Klik tembok untuk menambah jendela (J)"><i class="bi bi-window"></i> Jendela</button>
                <button type="button" class="btn" data-alat="pintu" title="Klik tembok untuk menambah pintu (P)"><i class="bi bi-door-open"></i> Pintu</button>
                <button type="button" class="btn" data-alat="hapus" title="Klik ruang, tembok, jendela, atau pintu untuk menghapus (H)"><i class="bi bi-eraser"></i> Hapus</button>
            </div>
            <label class="small text-muted ms-1" for="jenisBaru">Jenis ruang:</label>
            <select id="jenisBaru" class="form-select form-select-sm w-auto"></select>
            <div class="btn-group btn-group-sm ms-auto" id="tabLantai" role="group" aria-label="Lantai"></div>
        </div>
        <div class="kanvas-denah" id="wadah">
            <svg id="denah" aria-label="Denah lantai"></svg>
            <div class="petunjuk small" id="petunjuk"></div>
        </div>
        <div class="small text-muted mt-2">Kisi 0,5 m, garis tebal tiap 5 m. Gulir untuk memperbesar, geser bidang kosong (atau klik kanan lalu geser) untuk berpindah. Tombol Delete menghapus yang dipilih.</div>
        <div class="text-danger small" id="galat" role="alert"></div>
    </div>
    <div class="col-lg-3">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold" id="judulProperti">Properti</div>
            <div class="card-body small" id="properti"></div>
        </div>
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Ruangan di {{ $gedung->nama }}</div>
            <div class="list-group list-group-flush" id="daftarRuangan" style="max-height:30vh;overflow-y:auto"></div>
            <div class="card-body p-2"><button type="button" class="btn btn-sm btn-outline-primary w-100" id="otomatis"><i class="bi bi-magic"></i> Buat denah dari daftar ruangan</button></div>
        </div>
        <div class="card">
            <div class="card-body p-2 small">
                <div class="d-flex flex-wrap gap-2 mb-2" id="legenda"></div>
                <button type="button" class="btn btn-sm btn-outline-danger w-100" id="kosongkan"><i class="bi bi-trash"></i> Kosongkan denah</button>
                <div class="text-muted mt-1">Denah kosong yang disimpan membuat gedung 3D kembali disusun otomatis dari bentuk peta.</div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .kanvas-denah { position: relative; height: calc(100vh - 230px); min-height: 420px; border-radius: 12px; overflow: hidden; background: #fff; border: 1px solid #dee2e6; touch-action: none; }
    @media (max-width: 991.98px) { .kanvas-denah { height: 62vh; min-height: 320px; } }
    .kanvas-denah svg { display: block; width: 100%; height: 100%; user-select: none; }
    .kanvas-denah svg text { pointer-events: none; font-family: inherit; }
    .kanvas-denah .petunjuk { position: absolute; left: 10px; bottom: 8px; background: #ffffffd9; border-radius: 6px; padding: 2px 8px; pointer-events: none; }
    .kanvas-denah[data-alat=ruang] svg, .kanvas-denah[data-alat=tembok] svg { cursor: crosshair; }
    .kanvas-denah[data-alat=jendela] svg, .kanvas-denah[data-alat=pintu] svg { cursor: copy; }
    .kanvas-denah[data-alat=hapus] svg { cursor: not-allowed; }
    .warna-legenda { display: inline-block; width: 12px; height: 12px; border-radius: 3px; vertical-align: -1px; margin-right: 3px; border: 1px solid #0002; }
</style>
@endpush

@push('scripts')
<script type="module">
const ruangan = {{ Js::from($ruangan) }};
const URL_SIMPAN = {{ Js::from(route('gedung.denah.simpan', $gedung)) }};
let denah = {{ Js::from($gedung->tata_denah) }} ?? { lantai: [] };
if (!denah.lantai.length) denah.lantai.push({ ruang: [], dinding: [] });
denah.lantai.forEach(l => l.dinding.forEach(d => { d.o ??= []; }));

/* ---------- Jenis ruang & ukuran ---------- */

const JENIS = {
    ruang: { nama: 'Ruang', label: 'Ruangan (kelas, lab, kantor)', warna: '#dbeafe', garis: '#60a5fa', tembok: true },
    toilet: { nama: 'Toilet', label: 'Toilet', warna: '#cffafe', garis: '#22d3ee', tembok: true },
    gudang: { nama: 'Gudang', label: 'Gudang', warna: '#fde68a', garis: '#f59e0b', tembok: true },
    tangga: { nama: 'Tangga', label: 'Tangga', warna: '#e5e7eb', garis: '#9ca3af', tembok: false },
    lobi: { nama: 'Lobi', label: 'Lobi / aula terbuka', warna: '#fce7f3', garis: '#f472b6', tembok: false },
    selasar: { nama: 'Selasar', label: 'Selasar / koridor', warna: '#f1f5f9', garis: '#cbd5e1', tembok: false },
    taman: { nama: 'Taman', label: 'Taman (tanpa atap)', warna: '#bbf7d0', garis: '#4ade80', tembok: false },
};
const G = .5, LEBAR = { jendela: 1.5, pintu: 1 }, MENGHADAP_PINTU = ['selasar', 'lobi'];
const NAMA_ALAT = {
    pilih: 'Klik untuk memilih. Geser ruang untuk memindahkannya, geser jendela/pintu di sepanjang temboknya.',
    ruang: 'Tarik kotak untuk menggambar ruang. Ruangan, toilet, dan gudang otomatis diberi tembok, jendela, dan pintu.',
    tembok: 'Tarik garis lurus untuk menambah tembok.',
    jendela: 'Klik pada tembok untuk menambah jendela.',
    pintu: 'Klik pada tembok untuk menambah pintu.',
    hapus: 'Klik ruang, tembok, jendela, atau pintu untuk menghapusnya.',
};

const $ = id => document.getElementById(id);
const svg = $('denah');
const el = (tag, kelas = '', teks = '') => Object.assign(document.createElement(tag), { className: kelas, textContent: teks });
const esc = s => String(s).replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
const bulat = v => Math.round(v / G) * G;
const angka = v => +v.toFixed(2);
let aktif = 0, alat = 'pilih', pilihan = null, berubah = false, sementara = null, pandang = { x: -20, z: -12, s: 24 };
const L = () => denah.lantai[aktif];
const namaRuang = r => r.n || JENIS[r.j].nama;
const galat = (teks = '') => { $('galat').textContent = teks; return null; };

/* ---------- Geometri tembok (selalu sejajar sumbu) ---------- */

const sejajarX = d => Math.abs(d.a[1] - d.b[1]) < 1e-6;
const panjangD = d => Math.hypot(d.b[0] - d.a[0], d.b[1] - d.a[1]);
const rentang = d => sejajarX(d) ? [d.a[0], d.b[0]] : [d.a[1], d.b[1]];
const titikPada = (d, t) => { const n = panjangD(d) || 1; return [d.a[0] + (d.b[0] - d.a[0]) * t / n, d.a[1] + (d.b[1] - d.a[1]) * t / n]; };
function proyeksi(d, p) {
    const n = panjangD(d) || 1, ux = (d.b[0] - d.a[0]) / n, uz = (d.b[1] - d.a[1]) / n;
    const t = Math.max(0, Math.min(n, (p[0] - d.a[0]) * ux + (p[1] - d.a[1]) * uz)), q = titikPada(d, t);
    return { t, jarak: Math.hypot(p[0] - q[0], p[1] - q[1]) };
}
/** Garis: {x: sejajar sumbu x, tetap: koordinat yang tetap, s..e: rentangnya}. */
const segaris = (d, g) => sejajarX(d) === g.x && Math.abs((g.x ? d.a[1] : d.a[0]) - g.tetap) < 1e-6;
const dariGaris = (g, s, e) => ({ a: g.x ? [s, g.tetap] : [g.tetap, s], b: g.x ? [e, g.tetap] : [g.tetap, e], o: [] });
const kurangi = (potongan, tutup) => tutup.reduce((sisa, [p, q]) => sisa.flatMap(([s, e]) => q <= s + 1e-6 || p >= e - 1e-6 ? [[s, e]]
    : [[s, p], [q, e]].filter(([a, b]) => b - a > .01)), potongan);
const terbuka = g => kurangi([[g.s, g.e]], L().dinding.filter(d => segaris(d, g)).map(rentang));

/** Buang tembok pada rentang garis g. Jendela/pintu yang terpotong ikut hilang. */
function buangRentang(g) {
    L().dinding = L().dinding.flatMap(d => {
        if (!segaris(d, g)) return [d];
        const [s, e] = rentang(d);
        if (g.e <= s + 1e-6 || g.s >= e - 1e-6) return [d];
        return [[s, Math.min(g.s, e)], [Math.max(g.e, s), e]].filter(([a, b]) => b - a > .01).map(([a, b]) => ({
            ...dariGaris(g, a, b),
            o: d.o.filter(o => s + o.t - LEBAR[o.j] / 2 >= a - 1e-6 && s + o.t + LEBAR[o.j] / 2 <= b + 1e-6).map(o => ({ ...o, t: angka(s + o.t - a) })),
        }));
    });
}

const keliling = r => [
    { x: true, tetap: r.z, s: r.x, e: r.x + r.p, luar: [0, -1] },
    { x: true, tetap: r.z + r.l, s: r.x, e: r.x + r.p, luar: [0, 1] },
    { x: false, tetap: r.x, s: r.z, e: r.z + r.l, luar: [-1, 0] },
    { x: false, tetap: r.x + r.p, s: r.z, e: r.z + r.l, luar: [1, 0] },
];
const ruangDi = (p, kecuali) => L().ruang.find(r => r !== kecuali && p[0] > r.x + 1e-6 && p[0] < r.x + r.p - 1e-6 && p[1] > r.z + 1e-6 && p[1] < r.z + r.l - 1e-6);
const tumpang = a => L().ruang.find(b => b !== a && a.x < b.x + b.p - 1e-6 && b.x < a.x + a.p - 1e-6 && a.z < b.z + b.l - 1e-6 && b.z < a.z + a.l - 1e-6);

/** Jendela berjarak rata di sela pintu sepanjang tembok n. */
function jendelaOtomatis(n, pintu = []) {
    const hasil = [];
    let a = .4;
    [...pintu, n + .35].sort((p, q) => p - q).forEach(x => {
        const g = x - .75 - a, k = Math.max(0, Math.floor(g / 2));
        for (let i = 0; i < k; i++) hasil.push({ t: angka(a + g * (i + .5) / k), j: 'jendela' });
        a = x + .75;
    });
    return hasil;
}

/** Pasang tembok di keliling ruang yang belum bertembok: jendela ke luar/taman, pintu ke selasar/lobi, polos ke ruang lain. */
function temboki(r) {
    if (!JENIS[r.j].tembok) return;
    // Tembok yang sudah ada di keliling ruang ini kini menjadi tembok dalam: jendelanya dibuang, pintunya tetap
    keliling(r).forEach(g => L().dinding.filter(d => segaris(d, g)).forEach(d => {
        const [s] = rentang(d);
        d.o = d.o.filter(o => o.j !== 'jendela' || s + o.t <= g.s + 1e-6 || s + o.t >= g.e - 1e-6);
    }));
    keliling(r).forEach(g => terbuka(g).forEach(([s, e]) => {
        const d = dariGaris(g, s, e), n = e - s, m = (s + e) / 2;
        const tetangga = ruangDi(g.x ? [m, g.tetap + g.luar[1] * .25] : [g.tetap + g.luar[0] * .25, m], r);
        if (!tetangga || !JENIS[tetangga.j].tembok) {
            const pintu = tetangga && MENGHADAP_PINTU.includes(tetangga.j) && n >= 2.2 ? [1.1] : [];
            d.o = [...pintu.map(t => ({ t, j: 'pintu' })), ...(r.j === 'gudang' && pintu.length ? [] : jendelaOtomatis(n, pintu))];
        }
        L().dinding.push(d);
    }));
}

/** Bongkar tembok keliling ruang, kecuali yang juga menjadi batas ruang bertembok lain. */
function bongkar(r) {
    if (!JENIS[r.j].tembok) return;
    const lain = L().ruang.filter(o => o !== r && JENIS[o.j].tembok).flatMap(keliling);
    keliling(r).forEach(g => {
        const tutup = lain.filter(h => h.x === g.x && Math.abs(h.tetap - g.tetap) < 1e-6).map(h => [h.s, h.e]);
        kurangi([[g.s, g.e]], tutup).forEach(([s, e]) => buangRentang({ ...g, s, e }));
    });
}

const muat = (d, t, j, kecuali) => t - LEBAR[j] / 2 >= .05 && t + LEBAR[j] / 2 <= panjangD(d) - .05
    && d.o.every(o => o === kecuali || Math.abs(o.t - t) >= (LEBAR[j] + LEBAR[o.j]) / 2 + .1);

function tambahBukaan(d, t, j) {
    if (panjangD(d) < LEBAR[j] + .1) return galat(`Tembok ini terlalu pendek untuk ${j}.`);
    t = angka(Math.max(LEBAR[j] / 2 + .05, Math.min(panjangD(d) - LEBAR[j] / 2 - .05, t)));
    // Cari tempat kosong terdekat bila bertumpuk
    for (let k = 0; k < 400; k++) {
        const c = angka(t + (k % 2 ? -1 : 1) * Math.ceil(k / 2) * .1);
        if (muat(d, c, j)) {
            const o = { t: c, j };
            d.o.push(o);
            return o;
        }
    }
    return galat(`Tidak ada tempat untuk ${j} di tembok ini.`);
}

/* ---------- Ubah denah ---------- */

function tandai() {
    berubah = true;
    $('simpan').disabled = false;
    $('simpan').querySelector('span').textContent = 'Simpan';
}

function tambahRuang(r) {
    const tabrak = tumpang(r);
    if (tabrak) return galat(`Bertumpuk dengan ${namaRuang(tabrak)}.`);
    r.n ??= `${JENIS[r.j].nama} ${L().ruang.filter(x => x.j === r.j).length + 1}`;
    L().ruang.push(r);
    temboki(r);
    tandai();
    pilih({ jenis: 'ruang', r });
    return r;
}

/** Ubah letak/ukuran ruang: tembok lama dibongkar lalu dipasang lagi di tempat baru. */
function ubahRuang(r, baru) {
    const lama = { x: r.x, z: r.z, p: r.p, l: r.l };
    bongkar(r);
    Object.assign(r, baru);
    if (tumpang(r)) {
        galat(`Bertumpuk dengan ${namaRuang(tumpang(r))}.`);
        Object.assign(r, lama);
    }
    temboki(r);
    tandai();
}

function hapus(k) {
    if (!k) return;
    if (k.jenis === 'bukaan') k.d.o = k.d.o.filter(o => o !== k.o);
    if (k.jenis === 'dinding') L().dinding = L().dinding.filter(d => d !== k.d);
    if (k.jenis === 'ruang') { bongkar(k.r); L().ruang = L().ruang.filter(r => r !== k.r); }
    tandai();
    pilih(null);
    daftarRuangan();
}

/** Benda di titik p: jendela/pintu, lalu tembok, lalu ruang. */
function cari(p) {
    const tol = 12 / pandang.s;
    for (const d of L().dinding) {
        const { t, jarak } = proyeksi(d, p);
        const o = jarak <= tol && d.o.find(o => Math.abs(o.t - t) <= LEBAR[o.j] / 2);
        if (o) return { jenis: 'bukaan', o, d };
    }
    let dekat = null;
    L().dinding.forEach(d => { const { jarak } = proyeksi(d, p); if (jarak <= tol && (!dekat || jarak < dekat.jarak)) dekat = { jenis: 'dinding', d, jarak }; });
    if (dekat) return dekat;
    const r = ruangDi(p);
    return r ? { jenis: 'ruang', r } : null;
}

function pilih(k) {
    pilihan = k;
    gambar();
    panel();
}

/* ---------- Gambar ---------- */

function ukurPandang() {
    svg.setAttribute('viewBox', `${pandang.x} ${pandang.z} ${svg.clientWidth / pandang.s} ${svg.clientHeight / pandang.s}`);
}

function pas() {
    const semua = denah.lantai.flatMap(l => l.ruang), w = svg.clientWidth || 800, h = svg.clientHeight || 500;
    if (!semua.length) return void (pandang = { x: -w / 48, z: -h / 48, s: 24 });
    const x0 = Math.min(...semua.map(r => r.x)) - 3, x1 = Math.max(...semua.map(r => r.x + r.p)) + 3;
    const z0 = Math.min(...semua.map(r => r.z)) - 3, z1 = Math.max(...semua.map(r => r.z + r.l)) + 3;
    const s = Math.max(3, Math.min(120, w / (x1 - x0), h / (z1 - z0)));
    pandang = { s, x: (x0 + x1) / 2 - w / s / 2, z: (z0 + z1) / 2 - h / s / 2 };
}

function gambar() {
    ukurPandang();
    const s = pandang.s, f = Math.min(.9, 12 / s), tebal = Math.max(.2, 3.5 / s), l = L();
    let h = `<defs>
        <pattern id="kisi" width="${G}" height="${G}" patternUnits="userSpaceOnUse"><path d="M ${G} 0 L 0 0 0 ${G}" fill="none" stroke="#eef2f6" stroke-width="1" vector-effect="non-scaling-stroke"/></pattern>
        <pattern id="kisi5" width="5" height="5" patternUnits="userSpaceOnUse"><rect width="5" height="5" fill="url(#kisi)"/><path d="M 5 0 L 0 0 0 5" fill="none" stroke="#d5dde6" stroke-width="1" vector-effect="non-scaling-stroke"/></pattern>
    </defs><rect x="-1000" y="-1000" width="2000" height="2000" fill="url(#kisi5)"/>`;
    // Lantai di bawahnya sebagai acuan
    if (aktif) h += denah.lantai[aktif - 1].ruang.map(r => `<rect x="${r.x}" y="${r.z}" width="${r.p}" height="${r.l}" fill="none" stroke="#94a3b8" stroke-dasharray="4 4" stroke-width="1" vector-effect="non-scaling-stroke"/>`).join('');
    h += l.ruang.map(r => {
        const k = JENIS[r.j], dipilih = pilihan?.r === r, cx = r.x + r.p / 2, cz = r.z + r.l / 2;
        const tautan = r.r != null && ruangan.some(x => x.id === r.r) ? ' 🔗' : '';
        return `<rect x="${r.x}" y="${r.z}" width="${r.p}" height="${r.l}" fill="${k.warna}" stroke="${dipilih ? '#2563eb' : k.garis}" stroke-width="${dipilih ? 3 : 1}" vector-effect="non-scaling-stroke"/>`
            + (r.p * s > 30 ? `<text x="${cx}" y="${cz - f * .3}" font-size="${f}" text-anchor="middle" fill="#1e293b" font-weight="600">${esc(namaRuang(r))}${tautan}</text>
               <text x="${cx}" y="${cz + f * .9}" font-size="${f * .8}" text-anchor="middle" fill="#64748b">${r.p} × ${r.l} m</text>` : '');
    }).join('');
    l.dinding.forEach(d => {
        const dipilih = pilihan?.d === d && pilihan.jenis === 'dinding';
        h += `<line x1="${d.a[0]}" y1="${d.a[1]}" x2="${d.b[0]}" y2="${d.b[1]}" stroke="${dipilih ? '#2563eb' : '#334155'}" stroke-width="${tebal}" stroke-linecap="square"/>`;
        const n = panjangD(d), ux = (d.b[0] - d.a[0]) / n, uz = (d.b[1] - d.a[1]) / n;
        d.o.forEach(o => {
            const w = LEBAR[o.j], [p1, p2] = [titikPada(d, o.t - w / 2), titikPada(d, o.t + w / 2)], tanda = pilihan?.o === o ? '#2563eb' : null;
            h += `<line x1="${p1[0]}" y1="${p1[1]}" x2="${p2[0]}" y2="${p2[1]}" stroke="#fff" stroke-width="${tebal * 1.15}"/>`;
            if (o.j === 'jendela') {
                h += `<line x1="${p1[0]}" y1="${p1[1]}" x2="${p2[0]}" y2="${p2[1]}" stroke="${tanda ?? '#0ea5e9'}" stroke-width="${tebal * .5}"/>`;
            } else {
                // Daun pintu & busur bukaannya
                const daun = [p1[0] - uz * w, p1[1] + ux * w];
                h += `<line x1="${p1[0]}" y1="${p1[1]}" x2="${daun[0]}" y2="${daun[1]}" stroke="${tanda ?? '#b45309'}" stroke-width="2" vector-effect="non-scaling-stroke"/>
                      <path d="M ${daun[0]} ${daun[1]} A ${w} ${w} 0 0 0 ${p2[0]} ${p2[1]}" fill="none" stroke="${tanda ?? '#b45309'}" stroke-dasharray="3 3" stroke-width="1" vector-effect="non-scaling-stroke"/>`;
            }
        });
    });
    if (sementara?.kotak) {
        const [x, z, p, l2] = sementara.kotak;
        h += `<rect x="${x}" y="${z}" width="${p}" height="${l2}" fill="${JENIS[$('jenisBaru').value].warna}" fill-opacity=".7" stroke="#2563eb" stroke-dasharray="6 4" stroke-width="1.5" vector-effect="non-scaling-stroke"/>
              <text x="${x + p / 2}" y="${z + l2 / 2}" font-size="${f}" text-anchor="middle" fill="#1d4ed8" font-weight="600">${p} × ${l2} m</text>`;
    }
    if (sementara?.garis) {
        const [a, b] = sementara.garis;
        h += `<line x1="${a[0]}" y1="${a[1]}" x2="${b[0]}" y2="${b[1]}" stroke="#2563eb" stroke-width="${tebal}" stroke-opacity=".6"/>
              <text x="${(a[0] + b[0]) / 2}" y="${(a[1] + b[1]) / 2 - f}" font-size="${f}" text-anchor="middle" fill="#1d4ed8">${Math.hypot(b[0] - a[0], b[1] - a[1])} m</text>`;
    }
    svg.innerHTML = h;
}

/* ---------- Panel samping ---------- */

function tombol(teks, kelas, klik, ikon = '') {
    const t = Object.assign(el('button', `btn btn-sm ${kelas}`), { type: 'button', onclick: klik });
    t.innerHTML = (ikon ? `<i class="bi bi-${ikon}"></i> ` : '') + esc(teks);
    return t;
}
function isian(label, masukan) {
    const w = el('div', 'mb-2'), id = `i${Math.random().toString(36).slice(2)}`;
    masukan.id = id;
    w.append(Object.assign(el('label', 'form-label small mb-1', label), { htmlFor: id }), masukan);
    return w;
}
const pilihanSelect = (daftar, nilai) => {
    const s = el('select', 'form-select form-select-sm');
    s.append(...daftar.map(([v, t]) => Object.assign(el('option', '', t), { value: v, selected: String(v) === String(nilai) })));
    return s;
};

function panel() {
    const p = $('properti');
    p.replaceChildren();
    const k = pilihan;
    if (!k) {
        $('judulProperti').textContent = 'Petunjuk';
        p.append(el('div', 'text-muted', NAMA_ALAT[alat]));
        return;
    }
    if (k.jenis === 'ruang') {
        const r = k.r;
        $('judulProperti').textContent = namaRuang(r);
        const nama = Object.assign(el('input', 'form-control form-control-sm'), { value: r.n ?? '', maxLength: 100, oninput: () => { r.n = nama.value; tandai(); gambar(); } });
        const jenis = pilihanSelect(Object.entries(JENIS).map(([j, v]) => [j, v.label]), r.j);
        jenis.onchange = () => {
            bongkar(r);
            r.j = jenis.value;
            if (r.j !== 'ruang') delete r.r;
            temboki(r);
            tandai();
            pilih(k);
            daftarRuangan();
        };
        p.append(isian('Nama', nama), isian('Jenis', jenis));
        if (r.j === 'ruang') {
            const tautan = pilihanSelect([['', '— tidak terhubung —'], ...ruangan.map(x => [x.id, x.nama + (letakRuangan(x.id, r) ? ` (sudah di ${letakRuangan(x.id, r)})` : '')])], r.r ?? '');
            tautan.onchange = () => {
                if (tautan.value) { r.r = +tautan.value; r.n = ruangan.find(x => x.id === r.r).nama; } else delete r.r;
                tandai();
                pilih(k);
                daftarRuangan();
            };
            p.append(isian('Data ruangan (isi & barangnya)', tautan));
        }
        const ukuran = el('div', 'row g-1 mb-2');
        [['x', 'X'], ['z', 'Y'], ['p', 'Panjang'], ['l', 'Lebar']].forEach(([kunci, label]) => {
            const m = Object.assign(el('input', 'form-control form-control-sm'), { type: 'number', step: G, min: kunci === 'p' || kunci === 'l' ? 1 : -300, max: 300, value: r[kunci] });
            m.onchange = () => {
                const v = bulat(+m.value);
                if (!Number.isFinite(v) || ((kunci === 'p' || kunci === 'l') && v < 1)) return void (m.value = r[kunci]);
                ubahRuang(r, { [kunci]: v });
                pilih(k);
            };
            const c = el('div', 'col-6');
            c.append(isian(`${label} (m)`, m));
            ukuran.append(c);
        });
        p.append(ukuran);
        const aksi = el('div', 'd-flex flex-wrap gap-1');
        if (JENIS[r.j].tembok) aksi.append(tombol('Pasang ulang tembok', 'btn-outline-secondary', () => { bongkar(r); temboki(r); tandai(); gambar(); }, 'arrow-repeat'));
        aksi.append(tombol('Hapus ruang', 'btn-outline-danger', () => hapus(k), 'trash'));
        p.append(aksi);
        return;
    }
    if (k.jenis === 'dinding') {
        const d = k.d, n = panjangD(d);
        $('judulProperti').textContent = `Tembok ${angka(n)} m`;
        p.append(el('div', 'text-muted mb-2', `${d.o.filter(o => o.j === 'jendela').length} jendela, ${d.o.filter(o => o.j === 'pintu').length} pintu`));
        const aksi = el('div', 'd-flex flex-wrap gap-1');
        const sisip = j => () => { const o = tambahBukaan(d, n / 2, j); if (o) { tandai(); pilih({ jenis: 'bukaan', o, d }); } };
        aksi.append(
            tombol('Jendela', 'btn-outline-primary', sisip('jendela'), 'plus'),
            tombol('Pintu', 'btn-outline-primary', sisip('pintu'), 'plus'),
            tombol('Jendela otomatis', 'btn-outline-secondary', () => {
                const pintu = d.o.filter(o => o.j === 'pintu');
                d.o = [...pintu, ...jendelaOtomatis(n, pintu.map(o => o.t))];
                tandai();
                pilih(k);
            }, 'magic'),
            tombol('Hapus semua jendela', 'btn-outline-secondary', () => { d.o = d.o.filter(o => o.j !== 'jendela'); tandai(); pilih(k); }),
            tombol('Hapus tembok', 'btn-outline-danger', () => hapus(k), 'trash'),
        );
        p.append(aksi);
        return;
    }
    const { o, d } = k, n = panjangD(d);
    $('judulProperti').textContent = o.j === 'pintu' ? 'Pintu' : 'Jendela';
    const jenis = pilihanSelect([['jendela', 'Jendela (1,5 m)'], ['pintu', 'Pintu (1 m)']], o.j);
    jenis.onchange = () => {
        if (!muat(d, o.t, jenis.value, o)) { galat('Tidak muat di posisi ini.'); jenis.value = o.j; return; }
        o.j = jenis.value;
        tandai();
        pilih(k);
    };
    const posisi = Object.assign(el('input', 'form-range'), { type: 'range', min: LEBAR[o.j] / 2, max: n - LEBAR[o.j] / 2, step: .1, value: o.t });
    posisi.oninput = () => {
        if (!muat(d, +posisi.value, o.j, o)) return void (posisi.value = o.t);
        o.t = angka(+posisi.value);
        tandai();
        gambar();
    };
    p.append(isian('Jenis', jenis), isian('Posisi di tembok', posisi), tombol('Hapus', 'btn-outline-danger', () => hapus(k), 'trash'));
}

/** Lantai tempat ruangan data ini sudah digambar (selain ruang r). */
function letakRuangan(id, kecuali) {
    const i = denah.lantai.findIndex(l => l.ruang.some(r => r.r === id && r !== kecuali));
    return i < 0 ? null : `Lantai ${i + 1}`;
}

function daftarRuangan() {
    const daftar = $('daftarRuangan');
    daftar.replaceChildren(...ruangan.map(x => {
        const baris = el('div', 'list-group-item d-flex align-items-center gap-2 py-2 small'), letak = letakRuangan(x.id);
        const teks = el('div', 'flex-grow-1');
        teks.append(el('div', 'fw-semibold', x.nama), el('div', 'text-muted', letak ? `Di denah ${letak}` : `Belum di denah · data lantai ${x.lantai}`));
        baris.append(teks, letak ? tombol('Lihat', 'btn-outline-secondary', () => {
            const i = denah.lantai.findIndex(l => l.ruang.some(r => r.r === x.id));
            gantiLantai(i);
            pilih({ jenis: 'ruang', r: L().ruang.find(r => r.r === x.id) });
        }) : tombol('Taruh', 'btn-outline-primary', () => taruh(x)));
        return baris;
    }));
    if (!ruangan.length) daftar.append(el('div', 'list-group-item text-muted small', 'Belum ada ruangan dengan gedung ini di Data Ruangan.'));
}

/** Taruh ruangan data di sebelah kanan denah lantai ini, lalu pengguna bisa menggesernya. */
function taruh(x) {
    const ada = L().ruang, p = bulat(x.panjang ?? 8), l = bulat(x.lebar ?? 7);
    const r = { x: ada.length ? Math.max(...ada.map(r => r.x + r.p)) + 1 : 0, z: ada.length ? Math.min(...ada.map(r => r.z)) : 0, p, l, j: 'ruang', n: x.nama, r: x.id };
    if (tambahRuang(r)) daftarRuangan();
}

/* ---------- Lantai ---------- */

function gantiLantai(i) {
    aktif = i;
    pilihan = null;
    tabLantai();
    gambar();
    panel();
}

function tabLantai() {
    const t = $('tabLantai');
    t.replaceChildren(...denah.lantai.map((_, i) => tombol(`Lantai ${i + 1}`, i === aktif ? 'btn-primary' : 'btn-outline-secondary', () => gantiLantai(i))));
    if (denah.lantai.length < 10) t.append(tombol('Lantai', 'btn-outline-primary', () => {
        // Lantai baru menyalin lantai teratas tanpa tautan ruangan, supaya tinggal diubah
        const atas = denah.lantai.at(-1);
        denah.lantai.push({ ruang: atas.ruang.map(({ r, ...x }) => ({ ...x, n: r != null ? JENIS[x.j].nama : x.n })), dinding: structuredClone(atas.dinding) });
        tandai();
        gantiLantai(denah.lantai.length - 1);
    }, 'plus'));
    if (denah.lantai.length > 1 && aktif === denah.lantai.length - 1) t.append(tombol('', 'btn-outline-danger', () => {
        if (!confirm(`Hapus Lantai ${aktif + 1} beserta isinya?`)) return;
        denah.lantai.pop();
        tandai();
        gantiLantai(denah.lantai.length - 1);
        daftarRuangan();
    }, 'trash'));
}

/* ---------- Penunjuk ---------- */

const keDunia = e => { const k = svg.getBoundingClientRect(); return [pandang.x + (e.clientX - k.left) / pandang.s, pandang.z + (e.clientY - k.top) / pandang.s]; };
let tekan = null;

svg.addEventListener('contextmenu', e => e.preventDefault());
svg.addEventListener('pointerdown', e => {
    galat();
    svg.setPointerCapture(e.pointerId);
    const p = keDunia(e);
    tekan = { layar: [e.clientX, e.clientY], p, mode: 'geser-pandang', asal: { ...pandang }, jalan: false };
    if (e.button !== 0) return;
    if (alat === 'pilih') {
        const k = cari(p);
        pilih(k);
        if (k?.jenis === 'ruang') Object.assign(tekan, { mode: 'pindah-ruang', r: k.r, semula: { x: k.r.x, z: k.r.z } });
        if (k?.jenis === 'bukaan') Object.assign(tekan, { mode: 'geser-bukaan', k });
    } else if (alat === 'ruang' || alat === 'tembok') {
        Object.assign(tekan, { mode: alat, a: [bulat(p[0]), bulat(p[1])] });
    } else if (alat === 'jendela' || alat === 'pintu') {
        const k = cari(p), d = k?.d;
        tekan = null;
        if (!d) return void galat('Klik tepat pada tembok.');
        const o = tambahBukaan(d, proyeksi(d, p).t, alat);
        if (o) { tandai(); pilih({ jenis: 'bukaan', o, d }); }
    } else if (alat === 'hapus') {
        tekan = null;
        hapus(cari(p));
    }
});
svg.addEventListener('pointermove', e => {
    const p = keDunia(e);
    $('petunjuk').textContent = `${angka(bulat(p[0]))}, ${angka(bulat(p[1]))} m`;
    if (!tekan) return;
    if (!tekan.jalan && Math.hypot(e.clientX - tekan.layar[0], e.clientY - tekan.layar[1]) < 4) return;
    const mulai = !tekan.jalan;
    tekan.jalan = true;
    if (tekan.mode === 'geser-pandang') {
        pandang.x = tekan.asal.x - (e.clientX - tekan.layar[0]) / pandang.s;
        pandang.z = tekan.asal.z - (e.clientY - tekan.layar[1]) / pandang.s;
    } else if (tekan.mode === 'pindah-ruang') {
        if (mulai) bongkar(tekan.r);
        tekan.r.x = bulat(tekan.semula.x + p[0] - tekan.p[0]);
        tekan.r.z = bulat(tekan.semula.z + p[1] - tekan.p[1]);
    } else if (tekan.mode === 'geser-bukaan') {
        const { o, d } = tekan.k, t = angka(Math.round(proyeksi(d, p).t * 10) / 10);
        if (muat(d, t, o.j, o)) { o.t = t; tandai(); }
    } else if (tekan.mode === 'ruang') {
        const b = [bulat(p[0]), bulat(p[1])], [a0, a1] = tekan.a;
        sementara = { kotak: [Math.min(a0, b[0]), Math.min(a1, b[1]), Math.abs(b[0] - a0), Math.abs(b[1] - a1)] };
    } else if (tekan.mode === 'tembok') {
        const b = [bulat(p[0]), bulat(p[1])], [a0, a1] = tekan.a;
        sementara = { garis: [tekan.a, Math.abs(b[0] - a0) >= Math.abs(b[1] - a1) ? [b[0], a1] : [a0, b[1]]] };
    }
    gambar();
});
const lepas = () => {
    if (!tekan) return;
    const { mode, jalan } = tekan;
    if (mode === 'pindah-ruang' && jalan) {
        const r = tekan.r, tabrak = tumpang(r);
        if (tabrak) { galat(`Bertumpuk dengan ${namaRuang(tabrak)}, ruang dikembalikan.`); Object.assign(r, tekan.semula); }
        temboki(r);
        tandai();
        panel();
    }
    if (mode === 'ruang' && sementara?.kotak) {
        const [x, z, p, l] = sementara.kotak;
        if (p >= 1 && l >= 1) tambahRuang({ x, z, p, l, j: $('jenisBaru').value });
        else galat('Ruang paling kecil 1 × 1 m.');
    }
    if (mode === 'tembok' && sementara?.garis) {
        const [a, b] = sementara.garis, x = a[1] === b[1], g = { x, tetap: x ? a[1] : a[0], s: Math.min(x ? a[0] : a[1], x ? b[0] : b[1]), e: Math.max(x ? a[0] : a[1], x ? b[0] : b[1]) };
        const bagian = g.e - g.s >= G ? terbuka(g) : [];
        bagian.forEach(([s, e]) => L().dinding.push(dariGaris(g, s, e)));
        if (bagian.length) { tandai(); pilih({ jenis: 'dinding', d: L().dinding.at(-1) }); } else galat(g.e - g.s < G ? 'Tembok paling pendek 0,5 m.' : 'Sudah ada tembok di situ.');
    }
    if (mode === 'geser-bukaan' && jalan) panel();
    tekan = sementara = null;
    gambar();
};
svg.addEventListener('pointerup', lepas);
svg.addEventListener('pointercancel', lepas);
svg.addEventListener('wheel', e => {
    e.preventDefault();
    const p = keDunia(e), k = svg.getBoundingClientRect(), s = Math.max(3, Math.min(200, pandang.s * (e.deltaY < 0 ? 1.15 : 1 / 1.15)));
    pandang = { s, x: p[0] - (e.clientX - k.left) / s, z: p[1] - (e.clientY - k.top) / s };
    gambar();
}, { passive: false });
new ResizeObserver(() => gambar()).observe(svg);

function pakaiAlat(a) {
    alat = a;
    $('wadah').dataset.alat = a;
    document.querySelectorAll('#alat [data-alat]').forEach(t => {
        t.className = `btn ${t.dataset.alat === a ? 'btn-primary' : 'btn-outline-secondary'}`;
        t.setAttribute('aria-pressed', t.dataset.alat === a);
    });
    $('jenisBaru').disabled = a !== 'ruang';
    if (!pilihan) panel();
}
document.querySelectorAll('#alat [data-alat]').forEach(t => { t.onclick = () => pakaiAlat(t.dataset.alat); });
addEventListener('keydown', e => {
    if (e.target.matches('input, textarea, select') || e.ctrlKey || e.metaKey || e.altKey) return;
    if (e.key === 'Delete') hapus(pilihan);
    if (e.key === 'Escape') { tekan = sementara = null; pilih(null); }
    const pintas = { v: 'pilih', r: 'ruang', t: 'tembok', j: 'jendela', p: 'pintu', h: 'hapus' }[e.key.toLowerCase()];
    if (pintas) pakaiAlat(pintas);
});

/* ---------- Tombol lain ---------- */

$('jenisBaru').append(...Object.entries(JENIS).map(([j, v]) => Object.assign(el('option', '', v.label), { value: j })));
$('legenda').append(...Object.values(JENIS).map(v => {
    const s = el('span', 'text-nowrap', v.nama);
    s.prepend(Object.assign(el('span', 'warna-legenda'), { style: `background:${v.warna}` }));
    return s;
}));

$('otomatis').onclick = () => {
    if (!ruangan.length) return void galat('Belum ada ruangan dengan gedung ini di Data Ruangan.');
    if (denah.lantai.some(l => l.ruang.length) && !confirm('Denah sekarang akan diganti. Lanjutkan?')) return;
    // Tiap lantai: deretan ruangan menghadap selasar 2,5 m di depannya
    const jumlah = Math.min(10, Math.max(...ruangan.map(x => x.lantai), 1));
    denah.lantai = Array.from({ length: jumlah }, () => ({ ruang: [], dinding: [] }));
    denah.lantai.forEach((lt, i) => {
        aktif = i;
        const isi = ruangan.filter(x => Math.min(10, Math.max(1, x.lantai)) === i + 1).map(x => ({ x, p: bulat(x.panjang ?? 8), l: bulat(x.lebar ?? 7) }));
        if (!isi.length) isi.push({ p: 8, l: 7 });
        const dalam = Math.max(...isi.map(u => u.l)), total = isi.reduce((n, u) => n + u.p, 0);
        lt.ruang.push({ x: 0, z: dalam, p: total, l: 2.5, j: 'selasar', n: 'Selasar' });
        let x = 0;
        isi.forEach(u => {
            const r = { x, z: dalam - u.l, p: u.p, l: u.l, j: 'ruang', ...(u.x ? { n: u.x.nama, r: u.x.id } : {}) };
            r.n ??= 'Ruang 1';
            lt.ruang.push(r);
            temboki(r);
            x += u.p;
        });
    });
    tandai();
    pas();
    gantiLantai(0);
    daftarRuangan();
};

$('kosongkan').onclick = () => {
    if (!confirm('Kosongkan seluruh denah semua lantai?')) return;
    denah.lantai = [{ ruang: [], dinding: [] }];
    tandai();
    gantiLantai(0);
    daftarRuangan();
};

$('simpan').onclick = async () => {
    const teks = $('simpan').querySelector('span');
    $('simpan').disabled = true;
    galat();
    berubah = false;
    const kosong = denah.lantai.every(l => !l.ruang.length && !l.dinding.length);
    try {
        const r = await fetch(URL_SIMPAN, {
            method: 'PUT', body: JSON.stringify({ lantai: kosong ? [] : denah.lantai }),
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
        });
        if (!r.ok) throw new Error((await r.json().catch(() => ({}))).message ?? '');
        if (!berubah) teks.textContent = 'Tersimpan';
    } catch (err) {
        tandai();
        galat(`Gagal menyimpan. ${err.message || 'Periksa koneksi lalu coba lagi.'}`);
    }
};
addEventListener('beforeunload', e => { if (berubah) e.preventDefault(); });

pas();
pakaiAlat('pilih');
tabLantai();
gambar();
panel();
daftarRuangan();
</script>
@endpush
