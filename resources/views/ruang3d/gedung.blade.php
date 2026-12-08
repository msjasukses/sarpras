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
import { THREE, BAHAN, KATALOG, Perabot, bahanFoto, buatPanggung, rapikan, tataLetak, tinggiDasar } from 'sarpras3d';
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
    const bahan = bahanGedung(warna);
    const bangunan = rencana ? buatGedungDenah(rencana, new Map(semua.map(r => [r.id, r])), bahan) : buatGedung(denah, lantai.map(l => l.ruangan), bahan), { lantai: bagian, atap, kamar } = bangunan;
    kamar.forEach(k => Object.assign(k.ruangan, { kamar: k, pusat: k.pusat }));
    scene.add(...bagian, atap);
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
        potong.constant = luar ? 1e4 : i * TL + 1.5;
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

    pg.sinari(new THREE.Vector3(0, lantai.length * TL / 2, 0), Math.max(jari, lantai.length * TL / 2) + 4, samping.clone().multiplyScalar(.6).addScaledVector(depan, .8).setY(1.1));
    tampilkan(null);
}
</script>
@endpush
