@extends('layouts.app')
@section('title', $nama)
@section('actions')
    <a href="{{ route('gedung.index') }}" class="btn btn-outline-secondary"><i class="bi bi-map"></i> Peta</a>
    @if ($urlDenah)
        <a href="{{ $urlDenah }}" class="btn btn-outline-primary"><i class="bi bi-bounding-box"></i> Denah 2D</a>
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
        <div class="small text-muted mt-2" id="petunjuk">Geser untuk memutar gedung, klik kanan lalu geser untuk berpindah, gulir untuk memperbesar. Klik gedung untuk membuka lantainya, lalu klik ruangan untuk melihat isinya.</div>
    </div>
    <div class="col-lg-3">
        @if (!empty($gedung['id']))
            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold"><i class="bi bi-bricks me-1"></i>Edit struktur</div>
                <div class="card-body">
                    <button type="button" class="btn btn-outline-primary btn-sm w-100" id="modeEdit" aria-pressed="false"><i class="bi bi-pencil-square"></i> Edit struktur 3D</button>
                    <div class="d-none mt-2" id="alatEdit">
                        <div class="small fw-semibold mb-1">Seret ke gambar 3D, atau klik lalu klik tempatnya</div>
                        <div class="d-grid gap-1 mb-1" style="grid-template-columns:1fr 1fr" id="palet">
                            <button type="button" draggable="true" data-taruh="jendela" class="btn btn-sm btn-outline-secondary"><i class="bi bi-window"></i> Jendela</button>
                            <button type="button" draggable="true" data-taruh="pintu" class="btn btn-sm btn-outline-secondary"><i class="bi bi-door-closed"></i> Pintu</button>
                            <button type="button" draggable="true" data-taruh="tangga" class="btn btn-sm btn-outline-secondary"><i class="bi bi-ladder"></i> Tangga</button>
                            <button type="button" draggable="true" data-taruh="ruang" class="btn btn-sm btn-outline-secondary"><i class="bi bi-bounding-box-circles"></i> Ruang</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="gambarTembok" style="grid-column:span 2"><i class="bi bi-pencil"></i> Gambar tembok (tarik di lantai)</button>
                        </div>
                        <label class="small text-muted d-flex align-items-center gap-1 mb-2">Jenis ruang baru
                            <select class="form-select form-select-sm w-auto flex-fill" id="jenisBaru"></select>
                        </label>
                        <div class="border rounded p-2 small mb-2 bg-light" id="sifat" aria-live="polite"></div>
                        <div class="d-flex gap-1 mb-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary flex-fill" id="tambahLantai"><i class="bi bi-plus-lg"></i> Lantai</button>
                            <button type="button" class="btn btn-sm btn-outline-danger flex-fill" id="hapusLantai"><i class="bi bi-dash-lg"></i> Lantai teratas</button>
                        </div>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-sm btn-light border flex-fill" id="batal"><i class="bi bi-arrow-90deg-left"></i> Batalkan</button>
                            <button type="button" class="btn btn-sm btn-primary flex-fill" id="simpan"><i class="bi bi-save"></i> Simpan</button>
                        </div>
                        <div class="small text-muted mt-1" id="statusEdit" role="status"></div>
                    </div>
                </div>
            </div>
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
import { THREE, BAHAN, KATALOG, Perabot, TINGGI, bahanFoto, bukaanDinding, buatPanggung, rapikan, tataLetak, tinggiDasar } from 'sarpras3d';
import { TL, WARNA_DINDING, bahanGedung, buatGedung, buatGedungDenah, jadikanDenah, keMeter } from 'gedung3d';

const gedung = {{ Js::from($gedung) }}, sekitar = {{ Js::from($sekitar) }};
const lantaiAwal = {{ Js::from($lantai) }};
const URL_SIMPAN = {{ Js::from(!empty($gedung['id']) ? route('gedung.denah.simpan', $gedung['id']) : '') }};
// Denah: {lantai: [{ruang, dinding}], sudut?}. Kosong: gedung dibentuk otomatis dari peta sampai mulai diedit.
let rencana = gedung?.tata_denah?.lantai?.length ? structuredClone(gedung.tata_denah) : null;
const $ = id => document.getElementById(id);
const el = (tag, kelas, teks = '') => Object.assign(document.createElement(tag), { className: kelas, textContent: teks });
const pg = buatPanggung($('panggung'));
// Semua ruangan gedung; letaknya (lantai, kamar) diisi setiap kali gedung dibangun
const semua = lantaiAwal.flatMap((l, i) => l.ruangan.map(r => Object.assign(r, { lantaiAwal: i, lantai: null, tata: tataLetak(r) })));

/** Denah dalam meter dengan titik tengah di 0,0. Gedung yang belum ada di peta: persegi seukuran ruangannya. */
function siapkanDenah() {
    if (gedung?.denah) {
        const asal = [0, 1].map(i => { const n = gedung.denah.map(t => t[i]); return (Math.min(...n) + Math.max(...n)) / 2; });
        return { asal, denah: keMeter(gedung.denah, asal) };
    }
    const p = Math.max(12, ...lantaiAwal.map(l => l.ruangan.reduce((n, r) => n + r.tata.panjang, 0))) / 2 + (lantaiAwal.length > 1 ? 1.5 : 0);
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

if (pg) {
    const { scene } = pg, perabot = new Perabot(pg), { denah, asal } = siapkanDenah();
    const warna = { warna: gedung?.warna ?? '#2563eb', warna_dinding: gedung?.warna_dinding ?? null, warna_atap: gedung?.warna_atap ?? null };
    const bahan = bahanGedung(warna), petaRuangan = new Map(semua.map(r => [r.id, r])), paving = bahanFoto('rectangular_paving', 2.5);
    const ubahan = gedung?.ubah_dinding ?? {}; // ubahan tembok lama pada gedung otomatis

    // Tanah: foto satelit & gedung tetangga dalam koordinat peta. Denah yang diputar dari peta memutar tanahnya, bukan gedungnya.
    const tanah = new THREE.Group(), tetangga = new THREE.Group(), foto = asal && tanahSatelit(asal);
    if (foto) tanah.add(foto);
    tanah.add(tetangga);
    scene.add(tanah);

    let bangunan = null, bagian = [], atap = null, kamar = [], geser = null, jalan = null;
    /** Bangun (ulang) gedung dari denah atau bentuk peta. */
    function bangun() {
        if (bangunan) {
            scene.remove(...bagian, atap, jalan);
            [...bagian, atap, jalan].forEach(o => o?.traverse(m => m.geometry?.dispose()));
        }
        bangunan = rencana ? buatGedungDenah(rencana, petaRuangan, bahan, geser) : buatGedung(denah, lantaiAwal.map(l => l.ruangan), bahan, false, ubahan);
        ({ lantai: bagian, atap, kamar } = bangunan);
        if (rencana) geser = bangunan.geser;
        scene.add(...bagian, atap);
        const selaras = !rencana || rencana.sudut != null;
        if (foto) foto.visible = selaras; // denah gambar sendiri belum tentu searah dengan foto satelit
        tanah.rotation.y = rencana?.sudut ?? 0;
        tanah.position.set(rencana ? -geser[0] : 0, 0, rencana ? -geser[1] : 0);
        jalan = null;
        if (!foto || !selaras) {
            jalan = new THREE.Mesh(bangunan.rabat, paving);
            jalan.position.y = -.44;
            jalan.receiveShadow = true;
            scene.add(jalan);
        }
        semua.forEach(r => { r.kamar = null; r.lantai = null; });
        kamar.forEach(k => Object.assign(k.ruangan, { kamar: k, pusat: k.pusat, lantai: k.lantai }));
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
    scene.add(rumput);

    // Gedung lain yang terdaftar, di posisi sebenarnya. Dibangun bertahap agar halaman tidak macet.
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

    // Nama ruangan & bagian lain (toilet, gudang, ...)
    const label = (teks, pusat) => {
        const c = document.createElement('canvas'), g = c.getContext('2d'), huruf = '600 44px Inter, sans-serif';
        g.font = huruf;
        c.width = g.measureText(teks).width + 48;
        c.height = 76;
        g.font = huruf;
        g.fillStyle = 'rgba(15,23,42,.82)';
        g.beginPath();
        g.roundRect(0, 0, c.width, c.height, 18);
        g.fill();
        g.fillStyle = '#fff';
        g.textBaseline = 'middle';
        g.fillText(teks, 24, 40);
        const t = new THREE.CanvasTexture(c);
        t.colorSpace = THREE.SRGBColorSpace;
        const s = new THREE.Sprite(new THREE.SpriteMaterial({ map: t, depthTest: false, sizeAttenuation: false, toneMapped: false }));
        s.scale.set(c.width / c.height * .034, .034, 1);
        s.position.copy(pusat).setY(pusat.y + 1.9);
        scene.add(s);
        return s;
    };
    let tanda = [];
    function pasangLabel() {
        semua.forEach(r => {
            if (r.kamar) {
                r.label ??= label(r.nama, r.pusat);
                r.label.position.copy(r.pusat).setY(r.pusat.y + 1.9);
            }
        });
        tanda.forEach(t => { scene.remove(t.label); t.label.material.map.dispose(); t.label.material.dispose(); });
        tanda = (bangunan.nama ?? []).map(t => Object.assign(t, { label: label(t.nama, t.pusat) }));
    }
    pasangLabel();

    const potong = new THREE.Plane(new THREE.Vector3(0, -1, 0), 0);
    const bahanPotong = [BAHAN.dinding, BAHAN.dindingBawah, BAHAN.kusen, BAHAN.kaca, BAHAN.pintu, BAHAN.logam, bahan.dinding, bahan.dindingBawah, bahan.aksen, bahan.kaca];
    let aktif = null, mengedit = false;

    /** Tampilkan seluruh gedung (null) atau isi satu lantai dengan dinding terpotong. */
    function tampilkan(i, pandang = true) {
        aktif = i = i === null ? null : Math.min(i, bagian.length - 1);
        const luar = i === null;
        atap.visible = tetangga.visible = luar;
        bagian.forEach((g, n) => { g.visible = luar || n <= i; });
        // Saat mengedit, tembok tampil utuh supaya jendela dan pintunya terlihat
        potong.constant = luar ? 1e4 : i * TL + (mengedit ? TINGGI - .06 : 1.5);
        bahanPotong.forEach(b => { b.clippingPlanes = luar ? null : [potong]; b.clipShadows = true; b.needsUpdate = true; });
        pg.ao = luar; // bayangan kontak tidak mengenal dinding terpotong
        // Dari luar kaca tampak gelap seperti aslinya; saat melihat isi lantai kaca dibuat bening
        bahan.kaca.color.set(luar ? '#2d4552' : '#b9dcea');
        Object.assign(bahan.kaca, luar ? { opacity: .88, metalness: .5 } : { opacity: .38, metalness: .1 });
        semua.forEach(r => { if (r.label) r.label.visible = !!r.kamar && r.lantai === i; });
        tanda.forEach(t => { t.label.visible = t.lantai === i; });
        perabot.atur(luar ? [] : semua.filter(r => r.kamar && r.lantai === i).flatMap(r => {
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
        aturProksi();
        if (pandang) {
            const n = bagian.length, y = luar ? n * TL / 2 : i * TL, jauh = Math.max(luar ? n * TL * 1.3 : 0, jari * 2) * Math.max(1, 1.25 / Math.max(pg.camera.aspect, .4));
            const arah = luar ? [.5, sekitar.length ? .8 : .42, 1.05] : [.12, .95, .85], sasaran = new THREE.Vector3(0, y, 0);
            pg.pandang(sasaran.clone().addScaledVector(samping, jauh * arah[0]).addScaledVector(depan, jauh * arah[2]).setY(y + jauh * arah[1]), sasaran);
        }
        pg.gambar();
    }

    function bukaRuangan(r, dekati = false) {
        if (!r.kamar) return;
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

    function isiTombolLantai() {
        $('pilihLantai').replaceChildren(...['Seluruh gedung', ...bagian.map((_, i) => `Lantai ${i + 1}`)].map((nama, n) => Object.assign(el('button', '', nama), { type: 'button', onclick: () => tampilkan(n ? n - 1 : null) })));
    }
    function isiDaftar() {
        const isi = [...semua].sort((a, b) => (a.lantai ?? 99) - (b.lantai ?? 99)).map(r => {
            const t = r.kamar ? Object.assign(el('button', 'list-group-item list-group-item-action d-flex justify-content-between', r.nama), { type: 'button', onclick: () => bukaRuangan(r, true) })
                : Object.assign(el('a', 'list-group-item list-group-item-action d-flex justify-content-between', r.nama), { href: r.url });
            t.append(el('span', 'text-muted small text-nowrap ms-2', r.kamar ? `Lantai ${r.lantai + 1}` : 'belum di denah'));
            return t;
        });
        $('daftar').replaceChildren(...(isi.length ? isi : [el('div', 'list-group-item text-muted small', 'Belum ada ruangan di gedung ini.')]));
    }
    isiTombolLantai();
    isiDaftar();

    let awal = null;
    const kanvas = pg.renderer.domElement;
    kanvas.addEventListener('pointerdown', e => { awal = e.button === 0 ? [e.clientX, e.clientY] : null; });
    kanvas.addEventListener('pointerup', e => {
        if (mengedit || !awal || Math.hypot(e.clientX - awal[0], e.clientY - awal[1]) > 5) return;
        const sinar = pg.sinar(e);
        if (aktif === null) { // dari luar: buka lantai yang diklik
            const kena = sinar.intersectObjects([...bagian, atap, ...tetangga.children], true)[0];
            let induk = kena?.object;
            while (induk && !induk.userData.url) induk = induk.parent;
            if (induk) location.href = induk.userData.url;
            else if (kena) tampilkan(Math.max(0, Math.min(bagian.length - 1, Math.floor((kena.point.y + .2) / TL))));
            return;
        }
        const kena = sinar.intersectObjects(kamar.filter(k => k.lantai === aktif).map(k => k.ubin), true)[0], benda = perabot.ambil(sinar)?.benda;
        const r = benda?.ruangan ?? kena?.object.userData.ruangan;
        if (r) bukaRuangan(r);
    });

    /* ---------- Edit struktur langsung di gambar 3D (drag & drop) ----------
       Semua perubahan bekerja pada denah (rencana); gedung otomatis diubah dulu menjadi denah yang selaras dengan peta. */
    const LEBAR = { jendela: 1.5, pintu: 1 }, TINGGI_BUKAAN = { jendela: [1.1, 2.5], pintu: [0, 2.15] };
    const JENIS = { ruang: 'Ruang', toilet: 'Toilet', gudang: 'Gudang', tangga: 'Tangga', lobi: 'Lobi', selasar: 'Selasar / koridor', taman: 'Taman' };
    const BERTEMBOK = ['ruang', 'toilet', 'gudang'];
    const riwayat = [];
    let terpilih = null, alat = null, seret = null, tersimpan = rencana ? JSON.stringify(rencana) : null;
    const keadaan = () => rencana ? JSON.stringify(rencana) : null, berubah = () => keadaan() !== tersimpan;
    const kisi = n => Math.round(n * 2) / 2, angka = n => (+n.toFixed(2)).toString().replace('.', ',');
    const keDenah = v => [v.x + geser[0], v.z + geser[1]];
    const panjangTembok = d => Math.hypot(d.b[0] - d.a[0], d.b[1] - d.a[1]);
    const arahTembok = d => { const n = panjangTembok(d) || 1; return [(d.b[0] - d.a[0]) / n, (d.b[1] - d.a[1]) / n]; };
    const kabar = teks => { if ($('statusEdit')) $('statusEdit').textContent = teks; };

    const proksi = new THREE.Group(), sorot = new THREE.Group(), pratinjau = new THREE.Group();
    scene.add(proksi, sorot, pratinjau);
    const bahanProksi = new THREE.MeshBasicMaterial({ transparent: true, opacity: 0, depthWrite: false });
    const bahanPilih = new THREE.MeshBasicMaterial({ color: '#2563eb', transparent: true, opacity: .2, depthWrite: false });
    const bahanBaru = new THREE.MeshBasicMaterial({ color: '#f59e0b', transparent: true, opacity: .7, depthWrite: false });
    const garis = (w, h, d, warnaGaris) => new THREE.LineSegments(new THREE.EdgesGeometry(new THREE.BoxGeometry(w, h, d)), new THREE.LineBasicMaterial({ color: warnaGaris, depthTest: false, transparent: true }));
    const buang = g => { g.traverse(o => { o.geometry?.dispose(); if (o.isLineSegments) o.material.dispose(); }); g.clear(); };

    /** Kotak tak terlihat untuk dipilih dengan klik: setiap tembok dan setiap bagian denah (ruang, tangga, ...). */
    function pasangProksi() {
        buang(proksi);
        if (!rencana) return;
        bangunan.tembok.forEach(t => {
            const m = new THREE.Mesh(new THREE.BoxGeometry(Math.max(t.panjang, .2), TINGGI, .34), bahanProksi);
            m.position.set((t.a[0] + t.b[0]) / 2, t.lantai * TL + TINGGI / 2, (t.a[1] + t.b[1]) / 2);
            m.rotation.y = Math.atan2(t.a[1] - t.b[1], t.b[0] - t.a[0]);
            m.userData = { jenis: 'tembok', sumber: t.sumber, lantai: t.lantai, panjang: t.panjang };
            proksi.add(m);
        });
        rencana.lantai.forEach((l, i) => l.ruang.forEach(r => {
            const m = new THREE.Mesh(new THREE.BoxGeometry(r.p, .08, r.l), bahanProksi);
            m.position.set(r.x + r.p / 2 - geser[0], i * TL + .05, r.z + r.l / 2 - geser[1]);
            m.userData = { jenis: 'ruang', sumber: r, lantai: i };
            proksi.add(m);
        }));
        proksi.updateMatrixWorld(true);
        aturProksi();
    }
    function aturProksi() {
        proksi.visible = sorot.visible = pratinjau.visible = mengedit;
        proksi.children.forEach(m => { m.visible = mengedit && m.userData.lantai === aktif; });
    }

    /** Tembok atau bagian denah di bawah kursor. t: jarak titik klik dari ujung a tembok. */
    function ambil(sinar) {
        proksi.updateMatrixWorld(true);
        const kena = sinar.intersectObjects(proksi.children.filter(m => m.visible), false)[0];
        if (!kena) return null;
        const u = kena.object.userData;
        if (u.jenis === 'ruang') return { jenis: 'ruang', r: u.sumber, i: u.lantai };
        const t = kena.object.worldToLocal(kena.point.clone()).x + u.panjang / 2;
        return { jenis: 'tembok', d: u.sumber, i: u.lantai, t, k: (u.sumber.o ?? []).findIndex(o => Math.abs(o.t - t) <= LEBAR[o.j] / 2) };
    }
    const titikDatar = (sinar, h) => sinar.ray.intersectPlane(new THREE.Plane(new THREE.Vector3(0, 1, 0), -h), new THREE.Vector3());

    function tandai() {
        buang(sorot);
        sorot.position.set(0, 0, 0);
        proksi.children.forEach(m => { m.material = bahanProksi; });
        const m = terpilih && proksi.children.find(m => m.userData.sumber === (terpilih.d ?? terpilih.r));
        if (m) {
            m.material = bahanPilih;
            const g = new THREE.Group();
            g.position.copy(m.position);
            g.rotation.copy(m.rotation);
            if (terpilih.jenis === 'tembok') {
                const n = m.userData.panjang, o = (terpilih.d.o ?? [])[terpilih.k];
                g.add(garis(Math.max(n, .2), TINGGI, .36, '#2563eb'));
                if (o) {
                    const [y1, y2] = TINGGI_BUKAAN[o.j], s = garis(LEBAR[o.j], y2 - y1, .5, '#f59e0b');
                    s.position.set(o.t - n / 2, (y1 + y2) / 2 - TINGGI / 2, 0);
                    s.name = 'bukaan';
                    g.add(s);
                }
            } else g.add(garis(terpilih.r.p, .1, terpilih.r.l, '#2563eb'));
            sorot.add(g);
        }
        isiSifat();
        pg.gambar();
    }

    /** Ubah denah, simpan riwayat untuk Batalkan, lalu bangun ulang gedungnya. */
    function ubahDenah(fn) {
        riwayat.push(keadaan());
        fn();
        kabar('');
        segarkan();
    }
    function segarkan() {
        const n = bagian.length;
        bangun();
        pasangLabel();
        pasangProksi();
        if (bagian.length !== n) isiTombolLantai();
        tampilkan(aktif === null ? null : Math.min(aktif, bagian.length - 1), false);
        isiDaftar();
        tandai();
    }

    function tambahBukaan(d, t, j) {
        const n = panjangTembok(d), w = LEBAR[j];
        if (n < w + .3) return kabar(`Tembok ini terlalu pendek untuk ${j}.`);
        const x = +Math.max(w / 2 + .15, Math.min(n - w / 2 - .15, t)).toFixed(3);
        if ((d.o ?? []).some(o => Math.abs(o.t - x) < (w + LEBAR[o.j]) / 2 + .15)) return kabar('Terlalu dekat dengan jendela atau pintu lain. Taruh di bagian tembok yang masih kosong.');
        ubahDenah(() => { d.o = [...(d.o ?? []), { t: x, j }].sort((a, b) => a.t - b.t); });
        terpilih = { jenis: 'tembok', d, i: aktif, k: d.o.findIndex(o => o.t === x) };
        tandai();
    }

    /** Bagian garis a–b yang belum ditutup tembok lain pada garis yang sama. */
    function belumBertembok(a, b, dinding) {
        const datar = a[1] === b[1], s0 = Math.min(datar ? a[0] : a[1], datar ? b[0] : b[1]), s1 = Math.max(datar ? a[0] : a[1], datar ? b[0] : b[1]), tetap = datar ? a[1] : a[0];
        const tutup = dinding.filter(d => datar ? d.a[1] === tetap && d.b[1] === tetap : d.a[0] === tetap && d.b[0] === tetap)
            .map(d => datar ? [Math.min(d.a[0], d.b[0]), Math.max(d.a[0], d.b[0])] : [Math.min(d.a[1], d.b[1]), Math.max(d.a[1], d.b[1])]).sort((p, q) => p[0] - q[0]);
        const hasil = [];
        let s = s0;
        tutup.forEach(([p, q]) => { if (p > s + .05) hasil.push([s, Math.min(p, s1)]); s = Math.max(s, q); });
        if (s1 > s + .05) hasil.push([s, s1]);
        return hasil.map(([p, q]) => datar ? [[p, tetap], [q, tetap]] : [[tetap, p], [tetap, q]]);
    }
    /** Tembok di sekeliling ruang r: pintu dan jendela di sisi depan, jendela di sisi belakang. */
    function temboki(i, r) {
        const { x, z, p, l } = r, dinding = rencana.lantai[i].dinding;
        [[[x, z + l], [x + p, z + l], true], [[x, z], [x + p, z], false], [[x, z], [x, z + l], null], [[x + p, z], [x + p, z + l], null]].forEach(([a, b, depanSisi]) => {
            belumBertembok(a, b, dinding).forEach(([s, e]) => {
                const n = Math.hypot(e[0] - s[0], e[1] - s[1]);
                const o = depanSisi === null ? [] : bukaanDinding(n, depanSisi && n >= 2.4).map(b => ({ t: +(b.x + n / 2).toFixed(3), j: b.pintu ? 'pintu' : 'jendela' }));
                dinding.push({ a: s, b: e, ...(o.length ? { o } : {}) });
            });
        });
    }
    const diTepi = (d, r) => {
        const pada = ([x, z]) => (Math.abs(x - r.x) < 1e-6 || Math.abs(x - r.x - r.p) < 1e-6) && z >= r.z - 1e-6 && z <= r.z + r.l + 1e-6
            || (Math.abs(z - r.z) < 1e-6 || Math.abs(z - r.z - r.l) < 1e-6) && x >= r.x - 1e-6 && x <= r.x + r.p + 1e-6;
        return pada(d.a) && pada(d.b) && (d.a[0] === d.b[0] ? [r.x, r.x + r.p].includes(d.a[0]) : [r.z, r.z + r.l].includes(d.a[1]));
    };

    /** Taruh benda dari palet pada titik di bawah kursor. */
    function taruh(jenis, sinar) {
        if (aktif === null) return kabar('Pilih lantai dulu dengan tombol di kiri atas gambar.');
        if (jenis === 'jendela' || jenis === 'pintu') {
            const a = ambil(sinar);
            if (a?.jenis !== 'tembok') return kabar(`Taruh ${jenis} di atas tembok.`);
            return tambahBukaan(a.d, a.t, jenis);
        }
        const p = titikDatar(sinar, aktif * TL);
        if (!p) return;
        const [cx, cz] = keDenah(p), [w, h] = jenis === 'tangga' ? [6, 3] : [7, 6];
        const r = { x: kisi(cx - w / 2), z: kisi(cz - h / 2), p: w, l: h, j: jenis === 'tangga' ? 'tangga' : $('jenisBaru').value };
        ubahDenah(() => {
            rencana.lantai[aktif].ruang.push(r);
            if (BERTEMBOK.includes(r.j)) temboki(aktif, r);
        });
        terpilih = { jenis: 'ruang', r, i: aktif };
        tandai();
        if (r.j === 'tangga' && aktif === bagian.length - 1) kabar('Tangga di lantai teratas belum punya tujuan. Tambah lantai supaya anak tangganya muncul.');
    }

    /** Ubah gedung otomatis menjadi denah yang bisa diedit penuh. */
    function mulaiDenah() {
        if (rencana) return;
        rencana = jadikanDenah(bangunan);
        geser = null;
        segarkan();
        kabar('Struktur otomatis diubah menjadi denah yang bisa diedit. Tekan Simpan untuk menyimpannya.');
    }

    // Panel sifat benda terpilih
    const bidang = (judul, masukan) => { const w = el('label', 'd-flex align-items-center gap-1 mb-1', judul); masukan.classList.add('flex-fill'); w.append(masukan); return w; };
    const isian = (nilai, ubah, langkah = .5) => Object.assign(el('input', 'form-control form-control-sm'), { type: 'number', step: langkah, min: .5, value: +nilai.toFixed(2), onchange: e => ubah(+e.target.value) });
    const pilihan = (daftar, nilai, ubah) => {
        const s = el('select', 'form-select form-select-sm');
        daftar.forEach(([v, t]) => s.append(Object.assign(el('option', '', t), { value: v, selected: String(v) === String(nilai) })));
        s.onchange = () => ubah(s.value);
        return s;
    };
    const tombol = (isi, kelas, klik) => Object.assign(el('button', `btn btn-sm ${kelas}`), { type: 'button', innerHTML: isi, onclick: klik });

    function isiSifat() {
        if (!$('sifat')) return;
        const hasil = [];
        if (!rencana) hasil.push(el('div', 'text-muted', 'Klik tembok, jendela, ruang, atau tangga untuk mengubahnya.'));
        else if (aktif === null) hasil.push(el('div', 'text-muted', 'Pilih lantai di kiri atas gambar untuk mulai mengedit.'));
        else if (!terpilih) hasil.push(el('div', 'text-muted', 'Klik tembok, jendela, pintu, ruang, atau tangga untuk memilihnya, lalu geser untuk memindahkannya. Tekan Delete untuk menghapus.'));
        else if (terpilih.jenis === 'tembok') {
            const d = terpilih.d, n = panjangTembok(d), o = (d.o ?? [])[terpilih.k], jumlah = j => (d.o ?? []).filter(b => b.j === j).length;
            hasil.push(el('div', 'fw-semibold mb-1', `Tembok · ${angka(n)} m · ${jumlah('jendela')} jendela, ${jumlah('pintu')} pintu`));
            if (o) {
                hasil.push(el('div', 'fw-semibold text-warning-emphasis mt-1', o.j === 'pintu' ? 'Pintu terpilih' : 'Jendela terpilih'));
                hasil.push(bidang('Jenis', pilihan([['jendela', 'Jendela'], ['pintu', 'Pintu']], o.j, j => ubahDenah(() => { o.j = j; }))));
                hasil.push(bidang('Jarak dari ujung (m)', isian(o.t, v => {
                    const w = LEBAR[o.j], t = Math.max(w / 2 + .1, Math.min(n - w / 2 - .1, v));
                    if (d.o.some(b => b !== o && Math.abs(b.t - t) < (w + LEBAR[b.j]) / 2 + .15)) return kabar('Terlalu dekat dengan jendela atau pintu lain.'), tandai();
                    ubahDenah(() => { o.t = +t.toFixed(3); d.o.sort((a, b) => a.t - b.t); });
                    terpilih.k = d.o.indexOf(o);
                    tandai();
                }, .1)));
                hasil.push(tombol('<i class="bi bi-x-square"></i> Hapus ' + o.j, 'btn-outline-danger w-100 mb-2', () => hapusTerpilih()));
            }
            hasil.push(bidang('Panjang (m)', isian(n, v => {
                if (!(v >= .5)) return tandai();
                const [ux, uz] = arahTembok(d);
                ubahDenah(() => {
                    d.b = [kisi(d.a[0] + ux * v), kisi(d.a[1] + uz * v)];
                    if (d.o) d.o = d.o.filter(b => b.t + LEBAR[b.j] / 2 < v);
                });
                tandai();
            })));
            const g = el('div', 'd-grid gap-1');
            g.append(
                tombol('<i class="bi bi-window"></i> Isi jendela otomatis', 'btn-outline-secondary', () => ubahDenah(() => {
                    const o = bukaanDinding(n, false).map(b => ({ t: +(b.x + n / 2).toFixed(3), j: 'jendela' })), pintu = (d.o ?? []).filter(b => b.j === 'pintu');
                    d.o = [...pintu, ...o.filter(b => !pintu.some(p => Math.abs(p.t - b.t) < 1.4))].sort((a, b) => a.t - b.t);
                })),
                tombol('<i class="bi bi-eraser"></i> Hapus semua jendela &amp; pintu', 'btn-outline-danger', () => ubahDenah(() => { delete d.o; })),
                tombol('<i class="bi bi-trash"></i> Hapus tembok', 'btn-outline-danger', () => { terpilih.k = -1; hapusTerpilih(); }),
            );
            hasil.push(g);
        } else {
            const r = terpilih.r;
            hasil.push(el('div', 'fw-semibold mb-1', `${JENIS[r.j]} · ${angka(r.p)} × ${angka(r.l)} m`));
            hasil.push(bidang('Jenis', pilihan(Object.entries(JENIS), r.j, j => { ubahDenah(() => { r.j = j; if (j !== 'ruang') delete r.r; }); tandai(); })));
            if (r.j === 'ruang') {
                const dipakai = new Set(rencana.lantai.flatMap(l => l.ruang).filter(a => a !== r && a.r != null).map(a => a.r));
                hasil.push(bidang('Ruangan', pilihan([['', '(belum dipilih)'], ...semua.filter(x => !dipakai.has(x.id)).map(x => [x.id, x.nama])], r.r ?? '', v => {
                    ubahDenah(() => { if (v) r.r = +v; else delete r.r; });
                    tandai();
                })));
            } else {
                const nama = Object.assign(el('input', 'form-control form-control-sm'), { value: r.n ?? '', maxLength: 100, placeholder: JENIS[r.j], onchange: e => { ubahDenah(() => { const v = e.target.value.trim(); if (v) r.n = v; else delete r.n; }); tandai(); } });
                hasil.push(bidang('Nama', nama));
            }
            hasil.push(bidang('Lebar x (m)', isian(r.p, v => { if (v >= .5) ubahDenah(() => { r.p = kisi(v); }); tandai(); })));
            hasil.push(bidang('Panjang z (m)', isian(r.l, v => { if (v >= .5) ubahDenah(() => { r.l = kisi(v); }); tandai(); })));
            const g = el('div', 'd-grid gap-1');
            g.append(
                tombol('<i class="bi bi-arrow-clockwise"></i> Putar 90° (R)', 'btn-outline-secondary', () => putarRuang(r)),
                tombol('<i class="bi bi-bricks"></i> Beri tembok keliling', 'btn-outline-secondary', () => ubahDenah(() => temboki(terpilih.i, r))),
                tombol('<i class="bi bi-trash"></i> Hapus ' + JENIS[r.j].toLowerCase(), 'btn-outline-danger', () => hapusTerpilih()),
                tombol('<i class="bi bi-trash"></i> Hapus beserta temboknya', 'btn-outline-danger', () => hapusTerpilih(true)),
            );
            hasil.push(g);
        }
        $('sifat').replaceChildren(...hasil);
        $('batal').disabled = !riwayat.length;
        $('simpan').disabled = !berubah();
        $('hapusLantai').disabled = !rencana || rencana.lantai.length < 2;
    }

    function putarRuang(r) {
        // Putar di sekitar titik tengahnya, tetap di kisi
        ubahDenah(() => { const cx = r.x + r.p / 2, cz = r.z + r.l / 2; [r.p, r.l] = [r.l, r.p]; r.x = kisi(cx - r.p / 2); r.z = kisi(cz - r.l / 2); });
        tandai();
    }
    function hapusTerpilih(denganTembok = false) {
        if (!terpilih) return;
        const { i } = terpilih;
        if (terpilih.jenis === 'tembok') {
            const d = terpilih.d, o = (d.o ?? [])[terpilih.k];
            ubahDenah(() => {
                if (o) { d.o = d.o.filter(b => b !== o); if (!d.o.length) delete d.o; }
                else rencana.lantai[i].dinding.splice(rencana.lantai[i].dinding.indexOf(d), 1);
            });
            terpilih = o ? { ...terpilih, k: -1 } : null;
        } else {
            const r = terpilih.r, l = rencana.lantai[i];
            ubahDenah(() => {
                l.ruang.splice(l.ruang.indexOf(r), 1);
                // Tembok bersama ruang tetangga tetap dipertahankan
                if (denganTembok) l.dinding = l.dinding.filter(d => !diTepi(d, r) || l.ruang.some(q => diTepi(d, q)));
            });
            terpilih = null;
        }
        tandai();
    }

    // Seret: pindahkan jendela/pintu sepanjang tembok, geser tembok, pindahkan ruang/tangga, atau gambar tembok baru
    const tinggiSeret = () => aktif * TL + (seret.jenis === 'ruang' || seret.jenis === 'gambar' ? 0 : 1.2);
    kanvas.addEventListener('pointerdown', e => {
        if (!mengedit || e.button !== 0) return;
        const sinar = pg.sinar(e);
        if (aktif === null || !rencana) return;
        if (alat === 'tembok') {
            const p = titikDatar(sinar, aktif * TL);
            if (!p) return;
            seret = { jenis: 'gambar', awal: [kisi(p.x), kisi(p.z)], akhir: null };
            pg.kontrol.enabled = false;
            return;
        }
        if (alat) {
            const j = alat;
            pilihAlat(null);
            pg.kontrol.enabled = false;
            seret = { jenis: 'selesai' };
            return taruh(j, sinar);
        }
        const a = ambil(sinar);
        terpilih = a;
        tandai();
        if (!a) return; // kosong: kamera tetap bisa diputar
        pg.kontrol.enabled = false;
        seret = { ...a, jenis: a.jenis === 'tembok' && a.k >= 0 ? 'bukaan' : a.jenis, x0: e.clientX, y0: e.clientY, gerak: false };
        seret.mulai = titikDatar(sinar, tinggiSeret());
    }, true);
    addEventListener('pointermove', e => {
        if (!seret || seret.jenis === 'selesai') return;
        const p = titikDatar(pg.sinar(e), tinggiSeret());
        if (!p) return;
        if (seret.jenis === 'gambar') {
            let [x, z] = [kisi(p.x), kisi(p.z)];
            const [ax, az] = seret.awal;
            if (Math.abs(x - ax) >= Math.abs(z - az)) z = az; else x = ax; // lurus mengikuti sumbu
            seret.akhir = [x, z];
            buang(pratinjau);
            const n = Math.hypot(x - ax, z - az);
            if (n >= .5) {
                const m = new THREE.Mesh(new THREE.BoxGeometry(n, TINGGI, .16), bahanBaru);
                m.position.set((x + ax) / 2, aktif * TL + TINGGI / 2, (z + az) / 2);
                m.rotation.y = Math.atan2(az - z, x - ax);
                pratinjau.add(m);
                kabar(`Tembok baru ${angka(n)} m`);
            }
            return pg.gambar();
        }
        if (!seret.gerak && Math.hypot(e.clientX - seret.x0, e.clientY - seret.y0) < 5) return;
        seret.gerak = true;
        if (!seret.mulai) return;
        if (seret.jenis === 'bukaan') {
            const d = seret.d, o = d.o[seret.k], n = panjangTembok(d), [ux, uz] = arahTembok(d), w = LEBAR[o.j];
            const [ax, az] = [d.a[0] - geser[0], d.a[1] - geser[1]];
            seret.nilai = +Math.max(w / 2 + .1, Math.min(n - w / 2 - .1, (p.x - ax) * ux + (p.z - az) * uz)).toFixed(2);
            const s = sorot.getObjectByName('bukaan');
            if (s) s.position.x = seret.nilai - n / 2;
        } else if (seret.jenis === 'tembok') {
            const [ux, uz] = arahTembok(seret.d), [nx, nz] = [-uz, ux];
            seret.nilai = kisi((p.x - seret.mulai.x) * nx + (p.z - seret.mulai.z) * nz);
            sorot.position.set(nx * seret.nilai, 0, nz * seret.nilai);
            kabar(seret.nilai ? `Geser tembok ${angka(Math.abs(seret.nilai))} m` : '');
        } else {
            seret.nilai = [kisi(p.x - seret.mulai.x), kisi(p.z - seret.mulai.z)];
            sorot.position.set(seret.nilai[0], 0, seret.nilai[1]);
        }
        pg.gambar();
    });
    addEventListener('pointerup', () => {
        if (!seret) return;
        const s = seret;
        seret = null;
        pg.kontrol.enabled = true;
        if (s.jenis === 'gambar') {
            buang(pratinjau);
            kabar('');
            if (!s.akhir || Math.hypot(s.akhir[0] - s.awal[0], s.akhir[1] - s.awal[1]) < .5) return pg.gambar();
            const d = { a: [s.awal[0] + geser[0], s.awal[1] + geser[1]], b: [s.akhir[0] + geser[0], s.akhir[1] + geser[1]] };
            ubahDenah(() => rencana.lantai[aktif].dinding.push(d));
            terpilih = { jenis: 'tembok', d, i: aktif, k: -1 };
            return tandai();
        }
        if (!s.gerak || s.nilai == null) return;
        if (s.jenis === 'bukaan') {
            const o = s.d.o[s.k], w = LEBAR[o.j];
            if (s.d.o.some(b => b !== o && Math.abs(b.t - s.nilai) < (w + LEBAR[b.j]) / 2 + .15)) { kabar('Terlalu dekat dengan jendela atau pintu lain.'); return tandai(); }
            ubahDenah(() => { o.t = s.nilai; s.d.o.sort((a, b) => a.t - b.t); });
            terpilih = { ...s, jenis: 'tembok', k: s.d.o.indexOf(o) };
        } else if (s.jenis === 'tembok') {
            if (!s.nilai) return tandai();
            const [ux, uz] = arahTembok(s.d), [nx, nz] = [-uz, ux];
            ubahDenah(() => {
                s.d.a = [kisi(s.d.a[0] + nx * s.nilai), kisi(s.d.a[1] + nz * s.nilai)];
                s.d.b = [kisi(s.d.b[0] + nx * s.nilai), kisi(s.d.b[1] + nz * s.nilai)];
            });
            kabar('');
        } else {
            if (!s.nilai[0] && !s.nilai[1]) return tandai();
            // Tembok milik ruang ini ikut pindah; tembok yang dipakai bersama ruang lain tetap di tempatnya
            const l = rencana.lantai[s.i], [dx, dz] = s.nilai;
            ubahDenah(() => {
                l.dinding.filter(d => diTepi(d, s.r) && !l.ruang.some(q => q !== s.r && diTepi(d, q))).forEach(d => {
                    d.a = [d.a[0] + dx, d.a[1] + dz];
                    d.b = [d.b[0] + dx, d.b[1] + dz];
                });
                s.r.x += dx;
                s.r.z += dz;
            });
        }
        tandai();
    });

    function pilihAlat(j) {
        alat = alat === j ? null : j;
        document.querySelectorAll('#palet [data-taruh]').forEach(t => t.classList.toggle('active', t.dataset.taruh === alat));
        $('gambarTembok')?.classList.toggle('active', alat === 'tembok');
        kanvas.style.cursor = alat ? 'crosshair' : '';
        if (alat === 'tembok') kabar('Tarik di lantai untuk menggambar tembok.');
        else if (alat) kabar(`Klik tempat untuk menaruh ${alat}.`);
        else kabar('');
    }

    if ($('modeEdit')) {
        Object.entries(JENIS).filter(([j]) => j !== 'tangga').forEach(([j, t]) => $('jenisBaru').append(Object.assign(el('option', '', t), { value: j })));
        $('modeEdit').onclick = () => {
            mengedit = !mengedit;
            $('modeEdit').setAttribute('aria-pressed', mengedit);
            $('modeEdit').className = `btn btn-sm w-100 ${mengedit ? 'btn-primary' : 'btn-outline-primary'}`;
            $('modeEdit').innerHTML = mengedit ? '<i class="bi bi-check2"></i> Selesai mengedit' : '<i class="bi bi-pencil-square"></i> Edit struktur 3D';
            $('alatEdit').classList.toggle('d-none', !mengedit);
            $('petunjuk').textContent = mengedit
                ? 'Mode edit: klik untuk memilih, seret untuk memindahkan. Seret jendela, pintu, tangga, atau ruang dari panel kanan ke gambar. Geser di bagian kosong untuk memutar kamera.'
                : 'Geser untuk memutar gedung, klik kanan lalu geser untuk berpindah, gulir untuk memperbesar. Klik gedung untuk membuka lantainya, lalu klik ruangan untuk melihat isinya.';
            terpilih = null;
            pilihAlat(null);
            if (mengedit) {
                mulaiDenah();
                if (!proksi.children.length) pasangProksi();
            }
            tampilkan(mengedit && aktif === null ? 0 : aktif, mengedit && aktif === null);
            tandai();
        };
        document.querySelectorAll('#palet [data-taruh]').forEach(t => {
            t.onclick = () => pilihAlat(t.dataset.taruh);
            t.ondragstart = e => { e.dataTransfer.setData('text/plain', t.dataset.taruh); e.dataTransfer.effectAllowed = 'copy'; };
        });
        $('gambarTembok').onclick = () => pilihAlat('tembok');
        kanvas.addEventListener('dragover', e => { if (mengedit) { e.preventDefault(); e.dataTransfer.dropEffect = 'copy'; } });
        kanvas.addEventListener('drop', e => {
            const j = e.dataTransfer.getData('text/plain');
            if (!mengedit || !['jendela', 'pintu', 'tangga', 'ruang'].includes(j)) return;
            e.preventDefault();
            pilihAlat(null);
            taruh(j, pg.sinar(e));
        });
        $('tambahLantai').onclick = () => {
            if (rencana.lantai.length >= 10) return kabar('Paling banyak 10 lantai.');
            // Lantai baru menyalin bentuk lantai teratas, tanpa ruangan terdaftar dan taman
            ubahDenah(() => {
                const atas = rencana.lantai.at(-1);
                rencana.lantai.push({ ruang: atas.ruang.filter(r => r.j !== 'taman').map(({ r, n, ...x }) => x), dinding: structuredClone(atas.dinding) });
            });
            tampilkan(rencana.lantai.length - 1, false);
            kabar(`Lantai ${rencana.lantai.length} ditambahkan.`);
        };
        $('hapusLantai').onclick = () => {
            if (rencana.lantai.length < 2 || !confirm(`Hapus lantai ${rencana.lantai.length} beserta isinya?`)) return;
            terpilih = null;
            ubahDenah(() => rencana.lantai.pop());
        };
        $('batal').onclick = () => {
            if (!riwayat.length) return;
            const s = riwayat.pop();
            rencana = s ? JSON.parse(s) : null;
            terpilih = null;
            if (!rencana) { geser = null; mulaiDenah(); riwayat.length = 0; return; }
            kabar('');
            segarkan();
        };
        $('simpan').onclick = async () => {
            $('simpan').disabled = true;
            kabar('Menyimpan...');
            const isi = keadaan();
            const r = await fetch(URL_SIMPAN, {
                method: 'PUT', body: JSON.stringify({ lantai: rencana.lantai, sudut: rencana.sudut ?? null }),
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            }).catch(() => null);
            if (r?.ok) tersimpan = isi;
            isiSifat();
            kabar(r?.ok ? 'Struktur gedung tersimpan.' : r?.status === 422 ? 'Ada data yang belum benar, periksa ukuran ruang dan tembok.' : 'Gagal menyimpan, coba lagi.');
        };
        addEventListener('keydown', e => {
            if (!mengedit || /INPUT|SELECT|TEXTAREA/.test(document.activeElement?.tagName)) return;
            if (e.key === 'Escape') { pilihAlat(null); terpilih = null; tandai(); }
            else if ((e.key === 'Delete' || e.key === 'Backspace') && terpilih) { e.preventDefault(); hapusTerpilih(); }
            else if (e.key.toLowerCase() === 'r' && terpilih?.jenis === 'ruang') putarRuang(terpilih.r);
            else if (e.key.toLowerCase() === 'z' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); $('batal').click(); }
        });
        addEventListener('beforeunload', e => { if (rencana && berubah()) e.preventDefault(); });
    }

    // Pilihan warna: langsung terlihat pada gedung, lalu disimpan
    const PALET = {
        warna_dinding: [[null, 'Krem (bawaan)', WARNA_DINDING], ['#f8f6f0', 'Putih'], ['#f3dc8f', 'Kuning'], ['#f2bf8c', 'Oranye muda'], ['#cfe4c0', 'Hijau muda'], ['#c6dcf0', 'Biru muda'], ['#efc9c3', 'Merah muda'], ['#c9c5bd', 'Abu-abu']],
        warna_atap: [[null, 'Genteng asli', '#a8553a'], ['#9c3b2a', 'Merah bata'], ['#6b4630', 'Cokelat'], ['#3f6b4a', 'Hijau'], ['#2f5d8a', 'Biru'], ['#55595f', 'Abu-abu'], ['#2b2b2d', 'Hitam']],
        warna: [['#2563eb', 'Biru'], ['#16a34a', 'Hijau'], ['#dc2626', 'Merah'], ['#ea580c', 'Oranye'], ['#eab308', 'Kuning'], ['#7c3aed', 'Ungu'], ['#64748b', 'Abu-abu'], ['#f8fafc', 'Putih']],
    };
    const warnaTersimpan = { ...warna };
    function gambarPilihan() {
        document.querySelectorAll('[data-warna]').forEach(wadah => {
            const k = wadah.dataset.warna, kotakWarna = (nilai, judul, tampil = nilai) => {
                const t = Object.assign(el('button', 'btn p-0 rounded-circle border'), { type: 'button', title: judul, onclick: () => ubahWarna(k, nilai) });
                t.setAttribute('aria-label', judul);
                t.setAttribute('aria-pressed', warna[k] === nilai);
                Object.assign(t.style, { width: '28px', height: '28px', background: tampil, outline: warna[k] === nilai ? '3px solid #0d6efd' : '', outlineOffset: '1px' });
                if (!nilai) t.innerHTML = '<i class="bi bi-arrow-counterclockwise small" style="color:#0006"></i>';
                return t;
            };
            const lain = Object.assign(el('input', 'form-control form-control-color p-0 border rounded-circle'), { type: 'color', title: 'Warna lain', value: warna[k] ?? PALET[k][0][2] });
            Object.assign(lain.style, { width: '28px', height: '28px' });
            lain.setAttribute('aria-label', 'Warna lain');
            lain.oninput = () => ubahWarna(k, lain.value, false);
            wadah.replaceChildren(...PALET[k].map(([n, j, t]) => kotakWarna(n, j, t ?? n)), lain);
        });
        const beda = Object.keys(warna).some(k => warna[k] !== warnaTersimpan[k]);
        if ($('simpanWarna')) $('simpanWarna').disabled = !beda;
    }
    function ubahWarna(k, nilai, gambarUlang = true) {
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
            if (r?.ok) Object.assign(warnaTersimpan, warna);
            gambarPilihan();
            $('statusWarna').textContent = r?.ok ? 'Warna tersimpan.' : 'Gagal menyimpan, coba lagi.';
        };
    }

    pg.sinari(new THREE.Vector3(0, bagian.length * TL / 2, 0), Math.max(jari, bagian.length * TL / 2) + 4, samping.clone().multiplyScalar(.6).addScaledVector(depan, .8).setY(1.1));
    tampilkan(null);
}
</script>
@endpush
