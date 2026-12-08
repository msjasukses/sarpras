@extends('layouts.app')
@section('title', $nama)
@section('actions')
    <a href="{{ route('gedung.index') }}" class="btn btn-outline-secondary"><i class="bi bi-map"></i> Peta</a>
    @if ($urlDenah)
        <a href="{{ $urlDenah }}" class="btn btn-primary"><i class="bi bi-bounding-box"></i> Atur denah</a>
    @endif
@endsection

@section('content')
@include('ruang3d._pustaka')
<div class="row g-3">
    <div class="col-lg-9">
        <div class="panggung" id="panggung">
            <div class="melayang btn-group" id="pilihLantai" style="left:12px;top:12px" role="group" aria-label="Bagian gedung"></div>
        </div>
        @empty($gedung['denah'])
            <div class="alert alert-info mt-2 mb-0 py-2">Bentuk gedung ini masih perkiraan karena belum diambil dari peta. <a href="{{ $urlLokasi }}" class="alert-link">Tentukan bentuknya di peta</a></div>
        @endempty
        @unless (empty($gedung['denah']))<div class="small text-muted mt-1 float-end">Citra © Esri, Maxar, Earthstar Geographics</div>@endunless
        <div class="small text-muted mt-2">Geser untuk memutar gedung, klik kanan lalu geser untuk berpindah, gulir untuk memperbesar. Klik gedung untuk membuka lantainya, lalu klik ruangan untuk melihat isinya.</div>
    </div>
    <div class="col-lg-3">
        @if (!empty($gedung['id']))
            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-palette me-1"></i>Warna gedung</div>
                <div class="card-body pb-2" id="pilihWarna">
                    <div class="small fw-semibold mb-1">Dinding</div><div class="d-flex flex-wrap gap-1 mb-2" data-warna="warna_dinding"></div>
                    <div class="small fw-semibold mb-1">Atap</div><div class="d-flex flex-wrap gap-1 mb-2" data-warna="warna_atap"></div>
                    <div class="small fw-semibold mb-1">Lis &amp; tiang</div><div class="d-flex flex-wrap gap-1 mb-2" data-warna="warna"></div>
                    <button type="button" class="btn btn-primary btn-sm w-100" id="simpanWarna" disabled>Simpan warna</button>
                    <div class="small text-muted mt-1" id="statusWarna" role="status"></div>
                </div>
            </div>
        @endif
        @if (!empty($gedung['id']))
            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-bricks me-1"></i>Tembok &amp; jendela</div>
                <div class="card-body">
                    <button type="button" class="btn btn-outline-primary btn-sm w-100" id="modeTembok" aria-pressed="false"><i class="bi bi-pencil-square"></i> Edit tembok &amp; jendela</button>
                    <div class="d-none mt-2" id="alatTembok">
                        <div class="small text-muted mb-2" id="infoTembok" aria-live="polite"></div>
                        <div class="d-grid gap-1">
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="tbJendela"><i class="bi bi-window"></i> Tambah jendela di titik klik</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="tbPintu"><i class="bi bi-door-closed"></i> Tambah pintu di titik klik</button>
                            <button type="button" class="btn btn-sm btn-outline-danger" id="tbHapusBukaan"><i class="bi bi-x-square"></i> Hapus jendela/pintu terpilih</button>
                            <button type="button" class="btn btn-sm btn-outline-danger" id="tbKosongkan"><i class="bi bi-eraser"></i> Hapus semua jendela &amp; pintu tembok ini</button>
                            <button type="button" class="btn btn-sm btn-outline-danger" id="tbHapus"></button>
                            <button type="button" class="btn btn-sm btn-outline-secondary {{ empty($gedung['tata_denah']['lantai']) ? '' : 'd-none' }}" id="tbAsli"><i class="bi bi-arrow-counterclockwise"></i> Kembalikan tembok ini seperti semula</button>
                        </div>
                        <div class="d-flex gap-1 mt-2">
                            <button type="button" class="btn btn-sm btn-light border flex-fill" id="tbBatal"><i class="bi bi-arrow-90deg-left"></i> Batalkan</button>
                            <button type="button" class="btn btn-sm btn-primary flex-fill" id="tbSimpan"><i class="bi bi-save"></i> Simpan</button>
                        </div>
                        <div class="small text-muted mt-1" id="statusTembok" role="status"></div>
                    </div>
                </div>
            </div>
        @endif
        <div class="card mb-3 d-none" id="panel">
            <div class="card-header bg-white fw-semibold" id="panelNama"></div>
            <div class="list-group list-group-flush" id="panelIsi" style="max-height:40vh;overflow-y:auto"></div>
            <div class="card-body"><a class="btn btn-primary w-100" id="panelAtur">Atur isi ruangan</a></div>
        </div>
        <div class="card">
            <div class="card-header bg-white fw-semibold">Ruangan</div>
            <div class="list-group list-group-flush" id="daftar"></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script type="module">
import { THREE, BAHAN, KATALOG, Perabot, TINGGI, bahanFoto, buatPanggung, rapikan, tataLetak, tinggiDasar } from 'sarpras3d';
import { TL, WARNA_DINDING, bahanGedung, buatGedung, buatGedungDenah, keMeter } from 'gedung3d';

const gedung = {{ Js::from($gedung) }}, sekitar = {{ Js::from($sekitar) }};
let lantai = {{ Js::from($lantai) }}, belumDitaruh = [];
// Denah gambar sendiri: lantai & letak ruangan mengikuti denah. Ruangan yang belum digambar hanya tampil di daftar.
const rencana = gedung?.tata_denah?.lantai?.length ? gedung.tata_denah : null;
if (rencana) {
    const semuaRuangan = lantai.flatMap(l => l.ruangan), per = new Map(semuaRuangan.map(r => [r.id, r])), dipakai = new Set();
    lantai = rencana.lantai.map((l, i) => ({ nama: `Lantai ${i + 1}`, ruangan: l.ruang.filter(a => a.r != null && per.has(a.r) && !dipakai.has(a.r) && dipakai.add(a.r)).map(a => per.get(a.r)) }));
    belumDitaruh = semuaRuangan.filter(r => !dipakai.has(r.id));
}
const $ = id => document.getElementById(id);
const el = (tag, kelas, teks = '') => Object.assign(document.createElement(tag), { className: kelas, textContent: teks });
const pg = buatPanggung($('panggung'));
const semua = lantai.flatMap((l, i) => l.ruangan.map(r => Object.assign(r, { lantai: i, tata: tataLetak(r) })));

/** Denah dalam meter dengan titik tengah di 0,0. Gedung yang belum ada di peta: persegi seukuran ruangannya. */
function siapkanDenah() {
    if (gedung?.denah) {
        const asal = [0, 1].map(i => { const n = gedung.denah.map(t => t[i]); return (Math.min(...n) + Math.max(...n)) / 2; });
        return { asal, denah: keMeter(gedung.denah, asal) };
    }
    const p = Math.max(12, ...lantai.map(l => l.ruangan.reduce((n, r) => n + r.tata.panjang, 0))) / 2 + (lantai.length > 1 ? 1.5 : 0);
    const l = Math.max(7, ...semua.map(r => r.tata.lebar)) / 2 + 1;
    return { denah: [[-p, -l], [p, -l], [p, l], [-p, l]] };
}

/** Foto satelit di sekitar gedung sebagai tanah, pada posisi dan skala sebenarnya. */
function tanahSatelit([lng, lat]) {
    const Z = 19, n = 2 ** Z, r = 4, grup = new THREE.Group(), pemuat = new THREE.TextureLoader().setCrossOrigin('anonymous');
    const x0 = Math.floor((lng + 180) / 360 * n), y0 = Math.floor((1 - Math.asinh(Math.tan(lat * Math.PI / 180)) / Math.PI) / 2 * n);
    const sudut = (x, y) => [x / n * 360 - 180, Math.atan(Math.sinh(Math.PI * (1 - 2 * y / n))) * 180 / Math.PI];
    for (let x = x0 - r; x <= x0 + r; x++) for (let y = y0 - r; y <= y0 + r; y++) {
        const [[a, b], [c, d]] = keMeter([sudut(x, y), sudut(x + 1, y + 1)], [lng, lat]);
        const t = pemuat.load(`https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/${Z}/${y}/${x}?blankTile=false`, () => { m.visible = true; pg.gambar(); });
        t.colorSpace = THREE.SRGBColorSpace;
        t.anisotropy = 8;
        const m = new THREE.Mesh(new THREE.PlaneGeometry(c - a, d - b).rotateX(-Math.PI / 2), new THREE.MeshStandardMaterial({ map: t, roughness: 1 }));
        m.position.set((a + c) / 2, -.43, (b + d) / 2);
        m.receiveShadow = true;
        m.visible = false; // rumput tetap terlihat bila fotonya tidak ada
        grup.add(m);
    }
    return grup;
}

/** Jalur paving di sekeliling gedung. */
function rabat(b, bahan) {
    const m = new THREE.Mesh(b.rabat, bahan);
    m.position.y = -.44;
    m.receiveShadow = true;
    return m;
}

if (pg) {
    const { scene } = pg, perabot = new Perabot(pg), { denah, asal } = siapkanDenah();
    const warna = { warna: gedung?.warna ?? '#2563eb', warna_dinding: gedung?.warna_dinding ?? null, warna_atap: gedung?.warna_atap ?? null };
    const bahan = bahanGedung(warna), petaRuangan = new Map(semua.map(r => [r.id, r]));
    // Ubahan tembok gedung otomatis (kunci "lantai|x,z"). Gedung dengan denah sendiri mengubah denahnya langsung.
    const ubahan = { ...(gedung?.ubah_dinding ?? {}) };
    let bangunan = null, bagian = [], atap = null, kamar = [];
    /** Bangun (ulang) gedung, mis. setelah tembok atau jendela diubah. */
    function bangun() {
        if (bangunan) {
            scene.remove(...bagian, atap);
            [...bagian, atap].forEach(o => o.traverse(m => m.geometry?.dispose()));
        }
        bangunan = rencana ? buatGedungDenah(rencana, petaRuangan, bahan) : buatGedung(denah, lantai.map(l => l.ruangan), bahan, false, ubahan);
        ({ lantai: bagian, atap, kamar } = bangunan);
        kamar.forEach(k => Object.assign(k.ruangan, { kamar: k, pusat: k.pusat }));
        scene.add(...bagian, atap);
    }
    bangun();
    pg.langit();

    const kotakGedung = new THREE.Box3().setFromPoints(bangunan.luar.map(([x, z]) => new THREE.Vector3(x, 0, z)));
    const ukuran = kotakGedung.getSize(new THREE.Vector3()), jari = Math.hypot(ukuran.x, ukuran.z) / 2;
    const depan = new THREE.Vector3(bangunan.depan[0], 0, bangunan.depan[1]), samping = new THREE.Vector3(depan.z, 0, -depan.x);

    // Halaman
    const rumput = new THREE.Mesh(new THREE.CircleGeometry(450, 64).rotateX(-Math.PI / 2), bahanFoto('leafy_grass', 3, { color: '#b5d48c' }));
    const { position, uv } = rumput.geometry.attributes;
    for (let i = 0; i < uv.count; i++) uv.setXY(i, position.getX(i), position.getZ(i));
    rumput.position.y = -.46;
    rumput.receiveShadow = true;
    // Denah gambar sendiri belum tentu searah dengan foto satelit, jadi fotonya tidak dipakai
    const foto = asal && !rencana && tanahSatelit(asal);
    if (foto) scene.add(foto);
    const paving = bahanFoto('rectangular_paving', 2.5), lingkungan = new THREE.Group();
    if (!foto) lingkungan.add(rabat(bangunan, paving));
    scene.add(rumput, lingkungan);

    // Gedung lain yang terdaftar, di posisi sebenarnya. Dibangun bertahap agar halaman tidak macet.
    const tetangga = new THREE.Group();
    lingkungan.add(tetangga);
    (async () => {
        for (const g of sekitar) {
            await new Promise(r => setTimeout(r));
            const b = buatGedung(keMeter(g.denah, asal), Array.from({ length: g.jumlah_lantai }, () => []), bahanGedung(g), true);
            const satu = new THREE.Group();
            satu.add(...b.lantai, b.atap);
            satu.userData = g;
            tetangga.add(satu);
            pg.gambar();
        }
    })();

    // Nama ruangan
    const label = r => {
        const c = document.createElement('canvas'), g = c.getContext('2d'), huruf = '600 44px Inter, sans-serif';
        g.font = huruf;
        c.width = g.measureText(r.nama).width + 48;
        c.height = 76;
        g.font = huruf;
        g.fillStyle = 'rgba(15,23,42,.82)';
        g.beginPath();
        g.roundRect(0, 0, c.width, c.height, 18);
        g.fill();
        g.fillStyle = '#fff';
        g.textBaseline = 'middle';
        g.fillText(r.nama, 24, 40);
        const t = new THREE.CanvasTexture(c);
        t.colorSpace = THREE.SRGBColorSpace;
        const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: t, depthTest: false, sizeAttenuation: false, toneMapped: false }));
        s.scale.set(c.width / c.height * .034, .034, 1);
        s.position.copy(r.pusat).setY(r.pusat.y + 1.9);
        scene.add(s);
        return s;
    };
    semua.forEach(r => { r.label = label(r); });
    const tanda = (bangunan.nama ?? []).map(t => Object.assign(t, { label: label(t) }));

    const potong = new THREE.Plane(new THREE.Vector3(0, -1, 0), 0);
    const bahanPotong = [BAHAN.dinding, BAHAN.dindingBawah, BAHAN.kusen, BAHAN.kaca, BAHAN.pintu, BAHAN.logam, bahan.dinding, bahan.dindingBawah, bahan.aksen, bahan.kaca];
    let aktif = null;

    /** Tampilkan seluruh gedung (null) atau isi satu lantai dengan dinding terpotong. */
    function tampilkan(i, pandang = true) {
        aktif = i;
        const luar = i === null;
        atap.visible = tetangga.visible = luar;
        bagian.forEach((g, n) => { g.visible = luar || n <= i; });
        // Saat mengedit tembok, tembok tampil utuh supaya jendelanya terlihat
        potong.constant = luar ? 1e4 : i * TL + (mengedit ? TINGGI - .06 : 1.5);
        aturProksi();
        bahanPotong.forEach(b => { b.clippingPlanes = luar ? null : [potong]; b.clipShadows = true; b.needsUpdate = true; });
        pg.ao = luar; // bayangan kontak tidak mengenal dinding terpotong
        // Dari luar kaca tampak gelap seperti aslinya; saat melihat isi lantai kaca dibuat bening
        bahan.kaca.color.set(luar ? '#2d4552' : '#b9dcea');
        Object.assign(bahan.kaca, luar ? { opacity: .88, metalness: .5 } : { opacity: .38, metalness: .1 });
        [...semua, ...tanda].forEach(r => { r.label.visible = r.lantai === i; });
        perabot.atur(luar ? [] : semua.filter(r => r.lantai === i).flatMap(r => {
            const isi = r.tata.benda.filter(b => KATALOG[b.j]), { p, l, putar, pusat } = r.kamar, c = Math.cos(putar), s = Math.sin(putar);
            return isi.filter(b => !KATALOG[b.j].plafon && !(KATALOG[b.j].dinding > 1.3)).map(b => {
                // Sesuaikan susunan dengan ukuran ruangan di denah, lalu putar mengikuti sayap gedung
                const k = KATALOG[b.j].dinding ? Infinity : 1, t = rapikan({ ...b, x: b.x * Math.min(k, p / r.tata.panjang), z: b.z * Math.min(k, l / r.tata.lebar) }, p, l);
                return { ...t, x: pusat.x + t.x * c + t.z * s, z: pusat.z - t.x * s + t.z * c, r: t.r + putar, y: pusat.y + tinggiDasar(b, isi), ruangan: r };
            });
        }));
        document.querySelectorAll('#pilihLantai button').forEach((t, n) => {
            const ya = n === (luar ? 0 : i + 1);
            t.className = `btn btn-sm ${ya ? 'btn-primary' : 'btn-light border'}`;
            t.setAttribute('aria-pressed', ya);
        });
        if (pandang) {
            const y = luar ? lantai.length * TL / 2 : i * TL, jauh = Math.max(luar ? lantai.length * TL * 1.3 : 0, jari * 2) * Math.max(1, 1.25 / Math.max(pg.camera.aspect, .4));
            const arah = luar ? [.5, sekitar.length ? .8 : .42, 1.05] : [.12, .95, .85], sasaran = new THREE.Vector3(0, y, 0);
            pg.pandang(sasaran.clone().addScaledVector(samping, jauh * arah[0]).addScaledVector(depan, jauh * arah[2]).setY(y + jauh * arah[1]), sasaran);
        }
        pg.gambar();
    }

    function bukaRuangan(r, dekati = false) {
        if (aktif !== r.lantai) tampilkan(r.lantai, false);
        $('panel').classList.remove('d-none');
        $('panelNama').textContent = r.nama;
        $('panelAtur').href = r.url;
        $('panelIsi').replaceChildren(...(r.inventaris.length ? r.inventaris.map(i => {
            const a = Object.assign(el('a', 'list-group-item list-group-item-action d-flex justify-content-between small', i.nama), { href: i.url });
            a.append(el('span', 'text-muted text-nowrap ms-2', `${i.jumlah} · ${i.kondisi}`));
            return a;
        }) : [el('div', 'list-group-item text-muted small', 'Belum ada inventaris di ruangan ini.')]));
        if (dekati) {
            const { p, l, putar } = r.kamar, n = Math.max(p, l);
            pg.pandang(r.pusat.clone().add(new THREE.Vector3(Math.sin(putar) * n * .85, n * .9, Math.cos(putar) * n * .85)), r.pusat);
        }
    }

    ['Seluruh gedung', ...lantai.map(l => l.nama)].forEach((nama, n) => $('pilihLantai').append(Object.assign(el('button', '', nama), { type: 'button', onclick: () => tampilkan(n ? n - 1 : null) })));
    lantai.forEach(l => l.ruangan.forEach(r => {
        const t = Object.assign(el('button', 'list-group-item list-group-item-action d-flex justify-content-between', r.nama), { type: 'button', onclick: () => bukaRuangan(r, true) });
        t.append(el('span', 'text-muted small', l.nama));
        $('daftar').append(t);
    }));
    belumDitaruh.forEach(r => {
        const t = Object.assign(el('a', 'list-group-item list-group-item-action d-flex justify-content-between', r.nama), { href: r.url });
        t.append(el('span', 'text-muted small', 'belum di denah'));
        $('daftar').append(t);
    });
    if (!semua.length && !belumDitaruh.length) $('daftar').append(el('div', 'list-group-item text-muted small', 'Belum ada ruangan di gedung ini.'));

    let awal = null;
    const kanvas = pg.renderer.domElement;
    kanvas.addEventListener('pointerdown', e => { awal = e.button === 0 ? [e.clientX, e.clientY] : null; });
    kanvas.addEventListener('pointerup', e => {
        if (!awal || Math.hypot(e.clientX - awal[0], e.clientY - awal[1]) > 5) return;
        const sinar = pg.sinar(e);
        if (mengedit) return klikTembok(sinar);
        if (aktif === null) { // dari luar: buka lantai yang diklik
            const kena = sinar.intersectObjects([...bagian, atap, ...tetangga.children], true)[0];
            let induk = kena?.object;
            while (induk && !induk.userData.url) induk = induk.parent;
            if (induk) location.href = induk.userData.url;
            else if (kena) tampilkan(Math.max(0, Math.min(lantai.length - 1, Math.floor((kena.point.y + .2) / TL))));
            return;
        }
        const kena = sinar.intersectObjects(kamar.filter(k => k.lantai === aktif).map(k => k.ubin), false)[0], benda = perabot.ambil(sinar)?.benda;
        const r = benda?.ruangan ?? kena?.object.userData.ruangan;
        if (r) bukaRuangan(r);
    });

    // Pilihan warna: langsung terlihat pada gedung, lalu disimpan
    const PALET = {
        warna_dinding: [[null, 'Krem (bawaan)', WARNA_DINDING], ['#f8f6f0', 'Putih'], ['#f3dc8f', 'Kuning'], ['#f2bf8c', 'Oranye muda'], ['#cfe4c0', 'Hijau muda'], ['#c6dcf0', 'Biru muda'], ['#efc9c3', 'Merah muda'], ['#c9c5bd', 'Abu-abu']],
        warna_atap: [[null, 'Genteng asli', '#a8553a'], ['#9c3b2a', 'Merah bata'], ['#6b4630', 'Cokelat'], ['#3f6b4a', 'Hijau'], ['#2f5d8a', 'Biru'], ['#55595f', 'Abu-abu'], ['#2b2b2d', 'Hitam']],
        warna: [['#2563eb', 'Biru'], ['#16a34a', 'Hijau'], ['#dc2626', 'Merah'], ['#ea580c', 'Oranye'], ['#eab308', 'Kuning'], ['#7c3aed', 'Ungu'], ['#64748b', 'Abu-abu'], ['#f8fafc', 'Putih']],
    };
    const tersimpan = { ...warna };
    function gambarPilihan() {
        document.querySelectorAll('[data-warna]').forEach(wadah => {
            const k = wadah.dataset.warna, kotakWarna = (nilai, judul, tampil = nilai) => {
                const t = Object.assign(el('button', 'btn p-0 rounded-circle border'), { type: 'button', title: judul, onclick: () => ubah(k, nilai) });
                t.setAttribute('aria-label', judul);
                t.setAttribute('aria-pressed', warna[k] === nilai);
                Object.assign(t.style, { width: '28px', height: '28px', background: tampil, outline: warna[k] === nilai ? '3px solid #0d6efd' : '', outlineOffset: '1px' });
                if (!nilai) t.innerHTML = '<i class="bi bi-arrow-counterclockwise small" style="color:#0006"></i>';
                return t;
            };
            const lain = Object.assign(el('input', 'form-control form-control-color p-0 border rounded-circle'), { type: 'color', title: 'Warna lain', value: warna[k] ?? PALET[k][0][2] });
            Object.assign(lain.style, { width: '28px', height: '28px' });
            lain.setAttribute('aria-label', 'Warna lain');
            lain.oninput = () => ubah(k, lain.value, false);
            wadah.replaceChildren(...PALET[k].map(([n, j, t]) => kotakWarna(n, j, t ?? n)), lain);
        });
        const beda = Object.keys(warna).some(k => warna[k] !== tersimpan[k]);
        if ($('simpanWarna')) $('simpanWarna').disabled = !beda;
    }
    function ubah(k, nilai, gambarUlang = true) {
        warna[k] = nilai;
        bahan.atur(warna);
        pg.gambar();
        if (gambarUlang) gambarPilihan();
        else $('simpanWarna').disabled = false;
        $('statusWarna').textContent = '';
    }
    if ($('pilihWarna')) {
        gambarPilihan();
        $('simpanWarna').onclick = async () => {
            $('simpanWarna').disabled = true;
            $('statusWarna').textContent = 'Menyimpan...';
            const r = await fetch({{ Js::from(!empty($gedung['id']) ? route('gedung.warna', $gedung['id']) : '') }}, {
                method: 'PUT', body: JSON.stringify(warna),
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            }).catch(() => null);
            if (r?.ok) Object.assign(tersimpan, warna);
            gambarPilihan();
            $('statusWarna').textContent = r?.ok ? 'Warna tersimpan.' : 'Gagal menyimpan, coba lagi.';
        };
    }

    /* ---------- Edit tembok & jendela langsung di gambar 3D ---------- */
    let mengedit = false, terpilih = null;
    const riwayat = [], keadaan = () => JSON.stringify(rencana ? rencana.lantai : ubahan);
    let tersimpanTembok = keadaan();
    const proksi = new THREE.Group(), sorot = new THREE.Group();
    scene.add(proksi, sorot);
    const bahanProksi = new THREE.MeshBasicMaterial({ transparent: true, opacity: 0, depthWrite: false });
    const bahanHantu = new THREE.MeshBasicMaterial({ color: '#ef4444', transparent: true, opacity: .25, depthWrite: false });
    const bahanPilih = new THREE.MeshBasicMaterial({ color: '#2563eb', transparent: true, opacity: .16, depthWrite: false });
    const LEBAR = { jendela: 1.5, pintu: 1 }, TINGGI_BUKAAN = { jendela: [1.1, 2.5], pintu: [0, 2.15] };
    const garis = (w, h, d, warnaGaris) => new THREE.LineSegments(new THREE.EdgesGeometry(new THREE.BoxGeometry(w, h, d)), new THREE.LineBasicMaterial({ color: warnaGaris, depthTest: false, transparent: true }));
    const samaTembok = (x, y) => !!x && !!y && (x.kunci ? x.kunci === y.kunci : x.sumber === y.sumber);
    const proksiDari = t => proksi.children.find(m => samaTembok(m.userData.tembok, t));
    const kabar = teks => { if ($('statusTembok')) $('statusTembok').textContent = teks; };

    /** Kotak tak terlihat di setiap tembok untuk dipilih dengan klik; tembok yang dihapus tampil merah transparan. */
    function pasangProksi() {
        proksi.children.forEach(m => m.geometry.dispose());
        proksi.clear();
        (bangunan.tembok ?? []).forEach(t => {
            const m = new THREE.Mesh(new THREE.BoxGeometry(Math.max(t.panjang, .2), TINGGI, .34), t.hapus ? bahanHantu : bahanProksi);
            m.position.set((t.a[0] + t.b[0]) / 2, t.lantai * TL + TINGGI / 2, (t.a[1] + t.b[1]) / 2);
            m.rotation.y = Math.atan2(t.a[1] - t.b[1], t.b[0] - t.a[0]);
            m.renderOrder = 2;
            m.userData.tembok = t;
            proksi.add(m);
        });
        aturProksi();
    }
    function aturProksi() {
        proksi.visible = sorot.visible = mengedit;
        proksi.children.forEach(m => { m.visible = mengedit && (aktif === null || m.userData.tembok.lantai === aktif); });
    }

    function tandaiPilihan() {
        sorot.traverse(o => o.geometry?.dispose());
        sorot.clear();
        proksi.children.forEach(m => { m.material = m.userData.tembok.hapus ? bahanHantu : bahanProksi; });
        const m = terpilih && proksiDari(terpilih.tembok);
        if (m) {
            const t = m.userData.tembok, g = new THREE.Group(), o = t.bukaan[terpilih.bukaan];
            if (!t.hapus) m.material = bahanPilih;
            g.position.copy(m.position);
            g.rotation.copy(m.rotation);
            g.add(garis(Math.max(t.panjang, .2), TINGGI, .36, '#2563eb'));
            if (o) {
                const [y1, y2] = TINGGI_BUKAAN[o.j], s = garis(LEBAR[o.j], y2 - y1, .5, '#f59e0b');
                s.position.set(o.t - t.panjang / 2, (y1 + y2) / 2 - TINGGI / 2, 0);
                g.add(s);
            } else if (!t.hapus) {
                const s = garis(.05, TINGGI, .5, '#f59e0b');
                s.position.x = terpilih.t - t.panjang / 2;
                g.add(s);
            }
            sorot.add(g);
        }
        perbaruiPanel();
        pg.gambar();
    }

    function perbaruiPanel() {
        if (!$('alatTembok')) return;
        const t = terpilih?.tembok, o = t?.bukaan[terpilih.bukaan], ada = !!t && !t.hapus, jumlah = j => t.bukaan.filter(b => b.j === j).length;
        $('infoTembok').textContent = !t ? 'Klik tembok di gambar 3D untuk memilihnya. Klik tepat di jendela atau pintu untuk memilih bukaan itu. Garis oranye menandai titik klik.'
            : `Tembok lantai ${t.lantai + 1} · ${t.panjang.toFixed(1).replace('.', ',')} m` + (t.hapus ? ' · sudah dihapus' : ` · ${jumlah('jendela')} jendela, ${jumlah('pintu')} pintu`) + (o ? ` · ${o.j} terpilih` : '');
        $('tbJendela').disabled = $('tbPintu').disabled = !ada || !!o;
        $('tbHapusBukaan').disabled = !o;
        $('tbKosongkan').disabled = !ada || !t.bukaan.length;
        $('tbHapus').disabled = !t;
        $('tbHapus').className = `btn btn-sm ${t?.hapus ? 'btn-outline-success' : 'btn-outline-danger'}`;
        $('tbHapus').innerHTML = t?.hapus ? '<i class="bi bi-arrow-counterclockwise"></i> Pasang kembali tembok' : '<i class="bi bi-trash"></i> Hapus tembok';
        $('tbAsli').disabled = !t || !ubahan[t.kunci];
        $('tbBatal').disabled = !riwayat.length;
        $('tbSimpan').disabled = keadaan() === tersimpanTembok;
    }

    /** Bangun ulang lalu pilih kembali tembok yang sama (bila masih ada). */
    function segarkan(pilih, bukaan = -1) {
        bangun();
        pasangProksi();
        tampilkan(aktif, false);
        const baru = pilih && proksiDari(pilih)?.userData.tembok;
        terpilih = baru ? { tembok: baru, t: Math.min(terpilih?.t ?? 0, baru.panjang), bukaan: typeof bukaan === 'function' ? baru.bukaan.findIndex(bukaan) : bukaan } : null;
        tandaiPilihan();
    }

    /** isi: daftar jendela/pintu baru, 'hapus' (tembok), atau 'asli' (kembali seperti buatan otomatis). */
    function ubahTembok(t, isi, bukaan = -1) {
        riwayat.push(keadaan());
        if (rencana) {
            const daftar = rencana.lantai[t.lantai].dinding;
            if (isi === 'hapus') daftar.splice(daftar.indexOf(t.sumber), 1);
            else if (isi.length) t.sumber.o = isi;
            else delete t.sumber.o;
        } else if (isi === 'hapus') ubahan[t.kunci] = { h: true };
        else if (isi === 'asli' || JSON.stringify(isi) === JSON.stringify(t.asli)) delete ubahan[t.kunci];
        else ubahan[t.kunci] = { o: isi };
        kabar('');
        segarkan(isi === 'hapus' && rencana ? null : t, bukaan);
    }

    function tambahBukaan(j) {
        const t = terpilih.tembok, w = LEBAR[j];
        if (t.panjang < w + .3) return kabar(`Tembok ini terlalu pendek untuk ${j}.`);
        const x = +Math.max(w / 2 + .15, Math.min(t.panjang - w / 2 - .15, terpilih.t)).toFixed(3);
        if (t.bukaan.some(o => Math.abs(o.t - x) < (w + LEBAR[o.j]) / 2 + .15)) return kabar('Terlalu dekat dengan jendela atau pintu lain. Klik bagian tembok yang masih kosong.');
        ubahTembok(t, [...t.bukaan, { t: x, j }].sort((a, b) => a.t - b.t), o => o.t === x);
    }
    function hapusTerpilih() {
        const t = terpilih?.tembok;
        if (!t) return;
        if (t.bukaan[terpilih.bukaan]) ubahTembok(t, t.bukaan.filter((_, k) => k !== terpilih.bukaan));
        else if (t.hapus) ubahTembok(t, 'asli');
        else ubahTembok(t, 'hapus');
    }

    function klikTembok(sinar) {
        proksi.updateMatrixWorld(true);
        const sasaran = proksi.children.filter(m => m.visible);
        // Dari luar, atap dan bagian gedung yang lebih dekat menghalangi tembok di belakangnya
        const kena = sinar.intersectObjects(aktif === null ? [...sasaran, ...bagian, atap] : sasaran, true)[0];
        const t = kena?.object.userData.tembok;
        if (!t) terpilih = null;
        else {
            const x = kena.object.worldToLocal(kena.point.clone()).x + t.panjang / 2;
            terpilih = { tembok: t, t: x, bukaan: t.hapus ? -1 : t.bukaan.findIndex(o => Math.abs(o.t - x) <= LEBAR[o.j] / 2) };
        }
        tandaiPilihan();
    }

    if ($('modeTembok')) {
        pasangProksi();
        $('modeTembok').onclick = () => {
            mengedit = !mengedit;
            $('modeTembok').setAttribute('aria-pressed', mengedit);
            $('modeTembok').className = `btn btn-sm w-100 ${mengedit ? 'btn-primary' : 'btn-outline-primary'}`;
            $('modeTembok').innerHTML = mengedit ? '<i class="bi bi-check2"></i> Selesai mengedit' : '<i class="bi bi-pencil-square"></i> Edit tembok &amp; jendela';
            $('alatTembok').classList.toggle('d-none', !mengedit);
            terpilih = null;
            tampilkan(aktif, false);
            tandaiPilihan();
        };
        $('tbJendela').onclick = () => tambahBukaan('jendela');
        $('tbPintu').onclick = () => tambahBukaan('pintu');
        $('tbHapusBukaan').onclick = hapusTerpilih;
        $('tbKosongkan').onclick = () => ubahTembok(terpilih.tembok, []);
        $('tbHapus').onclick = () => { terpilih.bukaan = -1; hapusTerpilih(); };
        $('tbAsli').onclick = () => ubahTembok(terpilih.tembok, 'asli');
        $('tbBatal').onclick = () => {
            const s = JSON.parse(riwayat.pop());
            if (rencana) rencana.lantai = s;
            else { Object.keys(ubahan).forEach(k => delete ubahan[k]); Object.assign(ubahan, s); }
            kabar('');
            segarkan(terpilih?.tembok?.kunci ? terpilih.tembok : null);
        };
        $('tbSimpan').onclick = async () => {
            $('tbSimpan').disabled = true;
            kabar('Menyimpan...');
            const isi = keadaan();
            const r = await fetch({{ Js::from(!empty($gedung['id']) ? route('gedung.dinding', $gedung['id']) : '') }}.replace(/dinding$/, rencana ? 'denah' : 'dinding'), {
                method: 'PUT', body: JSON.stringify(rencana ? { lantai: rencana.lantai } : { ubah: ubahan }),
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            }).catch(() => null);
            if (r?.ok) tersimpanTembok = isi;
            perbaruiPanel();
            kabar(r?.ok ? 'Tembok & jendela tersimpan.' : 'Gagal menyimpan, coba lagi.');
        };
        addEventListener('keydown', e => {
            if (!mengedit || /INPUT|SELECT|TEXTAREA/.test(document.activeElement?.tagName)) return;
            if (e.key === 'Escape') { terpilih = null; tandaiPilihan(); }
            if ((e.key === 'Delete' || e.key === 'Backspace') && terpilih && !(terpilih.tembok.hapus && rencana)) { e.preventDefault(); hapusTerpilih(); }
        });
        addEventListener('beforeunload', e => { if (keadaan() !== tersimpanTembok) e.preventDefault(); });
    }

    pg.sinari(new THREE.Vector3(0, lantai.length * TL / 2, 0), Math.max(jari, lantai.length * TL / 2) + 4, samping.clone().multiplyScalar(.6).addScaledVector(depan, .8).setY(1.1));
    tampilkan(null);
}
</script>
@endpush
