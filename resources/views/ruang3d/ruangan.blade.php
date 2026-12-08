@extends('layouts.app')
@section('title', $ruangan->nama)
@section('actions')
    @if ($ruangan->gedung)
        <a href="{{ route('gedung.3d', ['nama' => $ruangan->gedung]) }}" class="btn btn-outline-secondary"><i class="bi bi-building"></i> {{ $ruangan->gedung }}</a>
    @endif
    <button type="button" class="btn btn-primary" id="simpan" disabled><i class="bi bi-check-lg"></i> <span>Simpan</span></button>
@endsection

@section('content')
@include('ruang3d._pustaka')
<div class="row g-3">
    <div class="col-lg-9">
        <div class="panggung" id="panggung">
            <div class="melayang card card-body p-2 d-none" id="alat" style="left:12px;top:12px">
                <div class="fw-semibold small mb-1" id="namaBenda"></div>
                <div class="btn-group btn-group-sm">
                    <button type="button" class="btn btn-outline-secondary" id="putar" title="Tombol R"><i class="bi bi-arrow-clockwise"></i> Putar</button>
                    <button type="button" class="btn btn-outline-secondary" id="gandakan"><i class="bi bi-copy"></i> Gandakan</button>
                    <button type="button" class="btn btn-outline-danger" id="hapus" title="Tombol Delete"><i class="bi bi-trash"></i> Hapus</button>
                </div>
            </div>
        </div>
        <div class="small text-muted mt-2">Geser barang untuk memindahkannya. Geser lantai untuk memutar pandangan, klik kanan lalu geser untuk berpindah, gulir untuk memperbesar.</div>
        <div class="text-danger small" id="galat" role="alert"></div>
    </div>
    <div class="col-lg-3">
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Barang Tercatat</div>
            <div class="list-group list-group-flush" id="tercatat" style="max-height:32vh;overflow-y:auto"></div>
        </div>
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Tambah Barang</div>
            <div class="card-body p-2 d-flex flex-wrap gap-1" id="katalog"></div>
        </div>
        <div class="card"><div class="card-body">
            <div class="row g-2 mb-2">
                <div class="col-6"><label class="form-label small mb-1" for="panjang">Panjang (m)</label><input type="number" class="form-control form-control-sm" id="panjang" min="2" max="40" step="0.5"></div>
                <div class="col-6"><label class="form-label small mb-1" for="lebar">Lebar (m)</label><input type="number" class="form-control form-control-sm" id="lebar" min="2" max="40" step="0.5"></div>
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary w-100" id="otomatis">Susun ulang dari inventaris</button>
        </div></div>
        <div class="card mt-3">
            <div class="card-header bg-white fw-semibold">Dinding, Pintu &amp; Sekat</div>
            <div class="card-body p-2">
                <div class="border rounded p-2 mb-2 small" id="daftarDinding"></div>
                <div id="daftarPintu"></div>
                <div id="daftarSekat"></div>
                <div class="d-flex flex-wrap gap-1">
                    <button type="button" class="btn btn-sm btn-outline-primary" id="tambahPintu"><i class="bi bi-door-open"></i> Tambah pintu</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="splitPanjang" title="Sekat melintang yang membagi panjang ruangan"><i class="bi bi-layout-split"></i> Split panjang</button>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="splitLebar" title="Sekat memanjang yang membagi lebar ruangan"><i class="bi bi-layout-split" style="display:inline-block;transform:rotate(90deg)"></i> Split lebar</button>
                </div>
                <div class="small text-muted mt-2">Pintu dan sekat juga bisa digeser langsung di tampilan 3D. Klik dinding di tampilan 3D lalu Hapus untuk membuangnya.</div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script type="module">
import { THREE, KATALOG, TINGGI, SISI, Perabot, buatPanggung, buatKamar, tataLetak, susunOtomatis, rapikan, tampakDari, tinggiDasar, jenisDari,
    letakPintu, pasPintu, pasSekat, panjangSisi, tempatPintu } from 'sarpras3d';

const ruangan = {{ Js::from($data) }};
const $ = id => document.getElementById(id);
const pg = buatPanggung($('panggung'));
let tata = tataLetak(ruangan), terpilih = null, bukaan = null, berubah = false, kamar = null;

if (pg) {
    const perabot = new Perabot(pg);
    const bingkai = new THREE.LineSegments(new THREE.EdgesGeometry(new THREE.BoxGeometry(1, 1, 1)), new THREE.LineBasicMaterial({ color: '#2563eb' }));
    bingkai.visible = false;
    pg.scene.add(bingkai);
    let sembunyi = '';
    const terlihat = () => tata.benda.filter(b => tampakDari(b, pg.camera));
    const rapi = b => rapikan(b, tata.panjang, tata.lebar, tata.sekat, tata.buka);
    pg.sebelumGambar = () => {
        kamar?.userData.sembunyikan(pg.camera);
        const tanda = tata.benda.map(b => +tampakDari(b, pg.camera)).join('');
        if (tanda !== sembunyi) { sembunyi = tanda; perabot.atur(terlihat()); }
    };

    const tandai = () => { berubah = true; $('simpan').disabled = false; $('simpan').querySelector('span').textContent = 'Simpan'; };
    const bingkaiKe = (x, y, z, w, t, d, r) => {
        bingkai.scale.set(w, t, d);
        bingkai.position.set(x, y + t / 2, z);
        bingkai.rotation.y = r;
    };

    function segarkan() {
        tata.benda.forEach(b => { b.y = tinggiDasar(b, tata.benda); });
        perabot.atur(terlihat());
        bingkai.visible = !!(terpilih || bukaan);
        if (terpilih) {
            const [w, t, d] = KATALOG[terpilih.j].ukuran;
            bingkaiKe(terpilih.x, terpilih.y, terpilih.z, w + .05, t + .05, d + .05, terpilih.r);
        } else if (bukaan?.jenis === 'pintu') {
            const { x, z, r } = letakPintu(bukaan.o, tata.panjang, tata.lebar);
            bingkaiKe(x, 0, z, 1.1, 2.22, .32, r);
        } else if (bukaan?.jenis === 'dinding') {
            const { s } = bukaan.o, { panjang: p, lebar: l } = tata;
            s < 2 ? bingkaiKe((s ? 1 : -1) * (p / 2 + .07), 0, 0, .24, TINGGI, l + .28, 0) : bingkaiKe(0, 0, (s === 3 ? 1 : -1) * (l / 2 + .07), p + .28, TINGGI, .24, 0);
        } else if (bukaan) {
            const { s, v } = bukaan.o;
            s ? bingkaiKe(0, 0, v, tata.panjang, TINGGI, .24, 0) : bingkaiKe(v, 0, 0, .24, TINGGI, tata.lebar, 0);
        }
    }

    /** Pilih barang (b) atau pintu/sekat (x = {jenis, o}). */
    function pilih(b, x = null) {
        terpilih = b;
        bukaan = b ? null : x;
        const inv = b && ruangan.inventaris.find(i => i.id === b.i);
        $('alat').classList.toggle('d-none', !b && !bukaan);
        ['putar', 'gandakan'].forEach(id => $(id).classList.toggle('d-none', !b));
        if (b) $('namaBenda').textContent = inv ? `${inv.nama} · ${inv.kondisi}` : KATALOG[b.j].nama;
        else if (bukaan) $('namaBenda').textContent = bukaan.jenis === 'pintu' ? `Pintu · ${SISI[bukaan.o.s]}` : bukaan.jenis === 'dinding' ? SISI[bukaan.o.s] : `Sekat ruangan · split ${bukaan.o.s ? 'lebar' : 'panjang'}`;
        segarkan();
        document.querySelectorAll('[data-bukaan]').forEach(el => el.classList.toggle('border-primary', el.bukaan === bukaan?.o));
    }

    function bangun(pandang = false) {
        const { panjang: p, lebar: l } = tata;
        if (kamar) {
            pg.scene.remove(kamar);
            kamar.traverse(o => o.geometry?.dispose());
        }
        kamar = buatKamar(p, l, tata);
        pg.scene.add(kamar);
        $('panjang').value = p;
        $('lebar').value = l;
        pg.sinari(new THREE.Vector3(), Math.hypot(p, l) / 2 + 1);
        if (pandang) {
            const jauh = Math.max(p, l * 1.2) * 1.02 * Math.max(1, 1.1 / pg.camera.aspect);
            pg.pandang(new THREE.Vector3(jauh * .62, jauh * .78, jauh * .86), new THREE.Vector3(0, .4, 0));
        }
        segarkan();
    }

    /** Titik kosong terdekat dari tengah pandangan. */
    function tempatKosong(j) {
        const t = pg.kontrol.target;
        if (KATALOG[j].dinding) { // dinding belakang, di sela barang dinding yang sudah ada
            const w = KATALOG[j].ukuran[0], z = -tata.lebar / 2;
            for (let x = -tata.panjang / 2 + w / 2 + .1; x < tata.panjang / 2 - w / 2; x += .25) {
                if (tata.benda.every(o => !KATALOG[o.j].dinding || Math.abs(o.z - z) > .5 || Math.abs(o.x - x) > (w + KATALOG[o.j].ukuran[0]) / 2 + .1)) return rapi({ j, x, z, r: 0 });
            }
        }
        for (let i = 0; i < 400; i++) {
            const jarak = Math.sqrt(i) * .35, b = rapi({ j, x: t.x + Math.cos(i * 2.4) * jarak, z: t.z + Math.sin(i * 2.4) * jarak, r: 0 });
            const bebas = tata.benda.every(o => {
                const a = KATALOG[j], k = KATALOG[o.j];
                if (a.atas || !!a.plafon !== !!k.plafon || !!a.dinding !== !!k.dinding) return a.atas ? Math.hypot(o.x - b.x, o.z - b.z) > .35 || !!k.alas : true;
                return Math.hypot(o.x - b.x, o.z - b.z) > (Math.max(a.ukuran[0], a.ukuran[2]) + Math.max(k.ukuran[0], k.ukuran[2])) / 2;
            });
            if (bebas && (!KATALOG[j].atas || i > 300 || tinggiDasar(b, tata.benda) > 0 || !tata.benda.some(o => KATALOG[o.j].alas))) return b;
        }
        return rapi({ j, x: t.x, z: t.z, r: 0 });
    }

    function tambah(j, i) {
        if (tata.benda.length >= 600) return void ($('galat').textContent = 'Ruangan ini sudah penuh (600 barang).');
        const b = { ...tempatKosong(j), ...(i ? { i } : {}) };
        tata.benda.push(b);
        tandai();
        pilih(b);
        daftarTercatat();
    }

    const el = (tag, kelas, teks = '') => Object.assign(document.createElement(tag), { className: kelas, textContent: teks });

    function daftarTercatat() {
        $('tercatat').replaceChildren(...ruangan.inventaris.map(i => {
            const ada = tata.benda.filter(b => b.i === i.id).length;
            const baris = el('div', 'list-group-item d-flex align-items-center gap-2 py-2'), teks = el('div', 'flex-grow-1 small');
            const nama = Object.assign(el('a', 'text-decoration-none d-block', i.nama), { href: i.url });
            teks.append(nama, el('span', 'text-muted', `${ada} dari ${i.jumlah} ditata`));
            const tombol = Object.assign(el('button', 'btn btn-sm btn-outline-primary', '+'), { type: 'button', disabled: ada >= i.jumlah, title: `Taruh ${i.nama}`, onclick: () => tambah(jenisDari(i.nama), i.id) });
            baris.append(teks, tombol);
            return baris;
        }));
        if (!ruangan.inventaris.length) $('tercatat').append(el('div', 'list-group-item text-muted small', 'Belum ada inventaris di ruangan ini.'));
    }

    /* ---------- Pintu & sekat ---------- */

    /** Barang dinding ikut menempel ke sekat yang dipindah atau ke dinding lain bila sekatnya dihapus. */
    const ubahBukaan = x => {
        tata.benda.forEach(b => KATALOG[b.j].dinding && rapi(b));
        tandai();
        bangun();
        pilih(null, x);
    };

    function geseran(label, min, max, nilai, ubah) {
        const id = `g${Math.random().toString(36).slice(2)}`, wadah = el('div', 'mt-1');
        const masukan = Object.assign(el('input', 'form-range'), { type: 'range', id, min, max, step: .05, value: nilai, oninput: () => ubah(+masukan.value, masukan) });
        wadah.append(Object.assign(el('label', 'form-label small text-muted mb-0', label), { htmlFor: id }), masukan);
        return wadah;
    }

    function kartu(judul, x, hapusIni) {
        const k = el('div', 'border rounded p-2 mb-2 small');
        Object.assign(k.dataset, { bukaan: '' });
        k.bukaan = x.o;
        k.onclick = e => { if (!e.target.closest('button')) pilih(null, x); };
        const kepala = el('div', 'd-flex align-items-center justify-content-between');
        const buang = Object.assign(el('button', 'btn btn-sm btn-link text-danger p-0'), { type: 'button', title: `Hapus ${judul.toLowerCase()}`, onclick: hapusIni });
        buang.innerHTML = '<i class="bi bi-trash"></i>';
        kepala.append(el('span', 'fw-semibold', judul), buang);
        k.append(kepala);
        return k;
    }

    function daftarBukaan() {
        const { panjang: p, lebar: l } = tata;
        // Centang = dindingnya ada; hilangkan centang untuk menghapus dinding itu
        $('daftarDinding').replaceChildren(el('div', 'fw-semibold mb-1', 'Dinding keliling'), ...SISI.map((nama, s) => {
            const cek = el('div', 'form-check'), id = `dk${s}`;
            const kotak = Object.assign(el('input', 'form-check-input'), { type: 'checkbox', id, checked: !tata.buka.includes(s) });
            kotak.onchange = () => {
                if (kotak.checked) { tata.buka = tata.buka.filter(q => q !== s); ubahBukaan(null); daftarBukaan(); } else hapusBukaan({ jenis: 'dinding', o: { s } });
            };
            cek.append(kotak, Object.assign(el('label', 'form-check-label', nama), { htmlFor: id }));
            return cek;
        }));
        $('daftarPintu').replaceChildren(...tata.pintu.map((o, n) => {
            const x = { jenis: 'pintu', o }, k = kartu(`Pintu ${n + 1}`, x, () => hapusBukaan(x));
            const sisi = Object.assign(el('select', 'form-select form-select-sm mt-1'), { title: 'Dinding tempat pintu' });
            sisi.append(...SISI.map((nama, s) => Object.assign(el('option', '', nama + (tata.buka.includes(s) ? ' (dihapus)' : '')), { value: s, selected: s === o.s, disabled: tata.buka.includes(s) })));
            sisi.onchange = () => {
                const baru = tempatPintu(+sisi.value, tata.pintu.filter(q => q !== o), p, l);
                if (!baru) return void ($('galat').textContent = 'Dinding itu sudah penuh pintu.', sisi.value = o.s);
                Object.assign(o, baru);
                ubahBukaan(x);
                daftarBukaan();
            };
            const b = panjangSisi(o.s, p, l) / 2 - .6;
            k.append(sisi, geseran('Posisi di dinding', -b, b, o.t, (v, m) => {
                const lama = o.t;
                o.t = v;
                if (!pasPintu(o, tata.pintu, p, l)) { o.t = lama; m.value = lama; return; }
                ubahBukaan(x);
            }));
            return k;
        }));
        $('daftarSekat').replaceChildren(...tata.sekat.map((o, n) => {
            const x = { jenis: 'sekat', o }, k = kartu(`Sekat ${n + 1} · split ${o.s ? 'lebar' : 'panjang'}`, x, () => hapusBukaan(x));
            const batasV = (o.s ? l : p) / 2 - .4, batasT = (o.s ? p : l) / 2 - .6;
            k.append(geseran('Posisi sekat', -batasV, batasV, o.v, v => { o.v = v; ubahBukaan(x); }));
            const cek = el('div', 'form-check mt-1'), id = `pk${n}`;
            const kotak = Object.assign(el('input', 'form-check-input'), { type: 'checkbox', id, checked: o.t != null });
            kotak.onchange = () => {
                if (kotak.checked) o.t = 0; else delete o.t;
                ubahBukaan(x);
                daftarBukaan();
            };
            cek.append(kotak, Object.assign(el('label', 'form-check-label', 'Ada pintu di sekat'), { htmlFor: id }));
            k.append(cek);
            if (o.t != null) k.append(geseran('Posisi pintu sekat', -batasT, batasT, o.t, v => { o.t = v; ubahBukaan(x); }));
            return k;
        }));
        document.querySelectorAll('[data-bukaan]').forEach(el => el.classList.toggle('border-primary', el.bukaan === bukaan?.o));
    }

    function hapusBukaan({ jenis, o }) {
        if (jenis === 'dinding') {
            // Pintu di dinding itu ikut hilang; barang dinding pindah ke dinding terdekat yang tersisa
            tata.buka = [...new Set([...tata.buka, o.s])].sort();
            tata.pintu = tata.pintu.filter(q => q.s !== o.s);
        } else if (jenis === 'pintu') tata.pintu = tata.pintu.filter(q => q !== o);
        else tata.sekat = tata.sekat.filter(q => q !== o);
        ubahBukaan(null);
        daftarBukaan();
    }

    $('tambahPintu').onclick = () => {
        if (tata.pintu.length >= 8) return void ($('galat').textContent = 'Paling banyak 8 pintu.');
        const o = [3, 2, 1, 0].filter(s => !tata.buka.includes(s)).map(s => tempatPintu(s, tata.pintu, tata.panjang, tata.lebar)).find(Boolean);
        if (!o) return void ($('galat').textContent = 'Tidak ada dinding yang masih muat untuk pintu baru.');
        tata.pintu.push(o);
        ubahBukaan({ jenis: 'pintu', o });
        daftarBukaan();
    };
    [['splitPanjang', 0], ['splitLebar', 1]].forEach(([id, s]) => $(id).onclick = () => {
        if (tata.sekat.length >= 6) return void ($('galat').textContent = 'Paling banyak 6 sekat.');
        // Sekat baru di tengah, atau di sela sekat searah yang sudah ada
        const ada = tata.sekat.filter(q => q.s === s).map(q => q.v), n = s ? tata.lebar : tata.panjang;
        const titik = [-n / 2, ...ada.sort((a, b) => a - b), n / 2], i = titik.slice(1).reduce((m, v, k) => v - titik[k] > titik[m + 1] - titik[m] ? k : m, 0);
        const o = pasSekat({ s, v: (titik[i] + titik[i + 1]) / 2, t: 0 }, tata.panjang, tata.lebar);
        tata.sekat.push(o);
        ubahBukaan({ jenis: 'sekat', o });
        daftarBukaan();
    });

    /** Pintu, sekat, atau dinding keliling di bawah penunjuk. Yang sedang disembunyikan dilewati. */
    function ambilBukaan(sinar) {
        const calon = [...kamar.userData.pintu.filter(m => m.userData.dinding.visible), ...kamar.userData.sekat, ...kamar.userData.dinding.filter(d => d.visible)];
        const kena = sinar.intersectObjects(calon, true)[0];
        if (!kena) return null;
        let o = kena.object;
        while (!o.userData.pintu && !o.userData.sekat && o.userData.sisi == null) o = o.parent;
        // Pintu di dalam sekat dipilih bersama sekatnya
        const x = o.userData.pintu ? { jenis: 'pintu', o: o.userData.pintu } : o.userData.sekat ? { jenis: 'sekat', o: o.userData.sekat } : { jenis: 'dinding', o: { s: o.userData.sisi } };
        return { x, jarak: kena.distance };
    }

    $('katalog').append(...Object.entries(KATALOG).map(([j, k]) => Object.assign(document.createElement('button'), {
        type: 'button', className: 'btn btn-sm btn-light border', textContent: k.nama, onclick: () => tambah(j),
    })));

    // Pilih & geser barang, pintu, atau sekat. Fase capture supaya berjalan sebelum kontrol kamera.
    const kanvas = pg.renderer.domElement;
    let geser = null, awal = null;
    kanvas.addEventListener('pointerdown', e => {
        if (e.button !== 0 || !e.isPrimary) return;
        awal = [e.clientX, e.clientY];
        const sinar = pg.sinar(e), kena = perabot.ambil(sinar), kb = ambilBukaan(sinar);
        if (!kena && !kb) return;
        pg.kontrol.enabled = false;
        kanvas.setPointerCapture(e.pointerId);
        if (kb && (!kena || kb.jarak < kena.jarak)) {
            const titik = sinar.ray.at(kb.jarak, new THREE.Vector3()), { o } = kb.x;
            const pusat = kb.x.jenis === 'pintu' ? letakPintu(o, tata.panjang, tata.lebar) : kb.x.jenis === 'dinding' ? titik : { x: o.s ? titik.x : o.v, z: o.s ? o.v : titik.z };
            geser = { bukaan: kb.x, bidang: new THREE.Plane(new THREE.Vector3(0, 1, 0), -titik.y), dx: pusat.x - titik.x, dz: pusat.z - titik.z, jalan: false };
            pilih(null, kb.x);
            return;
        }
        const titik = sinar.ray.at(kena.jarak, new THREE.Vector3()), b = kena.benda;
        geser = { b, bidang: new THREE.Plane(new THREE.Vector3(0, 1, 0), -titik.y), dx: b.x - titik.x, dz: b.z - titik.z, jalan: false };
        // Barang di atas meja ikut terbawa saat mejanya digeser
        geser.ikut = KATALOG[b.j].alas ? tata.benda.filter(o => KATALOG[o.j].atas && tinggiDasar(o, [b]) > 0) : [];
        pilih(b);
    }, { capture: true });
    kanvas.addEventListener('pointermove', e => {
        if (!geser || (!geser.jalan && Math.hypot(e.clientX - awal[0], e.clientY - awal[1]) < 5)) return;
        geser.jalan = true;
        const t = pg.sinar(e).ray.intersectPlane(geser.bidang, new THREE.Vector3());
        if (!t) return;
        const x = t.x + geser.dx, z = t.z + geser.dz, { panjang: p, lebar: l } = tata;
        if (geser.bukaan) {
            const { jenis, o } = geser.bukaan;
            if (jenis === 'dinding') return; // dinding keliling tidak digeser; ukuran ruangan diatur di panel
            if (jenis === 'pintu') {
                // Pintu pindah ke dinding terdekat dari penunjuk
                const jarak = [x + p / 2, p / 2 - x, z + l / 2, l / 2 - z].map((j, s) => tata.buka.includes(s) ? Infinity : j), s = jarak.indexOf(Math.min(...jarak)), lama = { ...o };
                Object.assign(o, { s, t: s < 2 ? z : x });
                if (!pasPintu(o, tata.pintu, p, l)) return void Object.assign(o, lama);
                if (o.s === lama.s && o.t === lama.t) return;
                tandai();
                bangun();
                pilih(null, geser.bukaan);
            } else {
                o.v = o.s ? z : x;
                pasSekat(o, p, l);
                ubahBukaan(geser.bukaan);
            }
            return;
        }
        const { b } = geser, [x0, z0] = [b.x, b.z];
        b.x = x;
        b.z = z;
        rapi(b);
        geser.ikut.forEach(o => { o.x += b.x - x0; o.z += b.z - z0; });
        tandai();
        segarkan();
    });
    const lepas = e => {
        if (!geser && awal && e.type === 'pointerup' && Math.hypot(e.clientX - awal[0], e.clientY - awal[1]) < 5) pilih(null);
        if (geser?.bukaan && geser.jalan) daftarBukaan();
        geser = awal = null;
        pg.kontrol.enabled = true;
    };
    kanvas.addEventListener('pointerup', lepas);
    kanvas.addEventListener('pointercancel', lepas);

    const putar = () => {
        if (!terpilih) return;
        terpilih.r = (terpilih.r + Math.PI / 4) % (Math.PI * 2);
        rapi(terpilih);
        tandai();
        segarkan();
    };
    const hapus = () => {
        if (bukaan) return hapusBukaan(bukaan);
        if (!terpilih) return;
        tata.benda = tata.benda.filter(b => b !== terpilih);
        tandai();
        pilih(null);
        daftarTercatat();
    };
    $('putar').onclick = putar;
    $('hapus').onclick = hapus;
    $('gandakan').onclick = () => {
        const { j, i, r } = terpilih, inv = ruangan.inventaris.find(v => v.id === i);
        // Salinan tetap tertaut ke inventaris selama jumlah tercatatnya masih cukup
        tambah(j, inv && tata.benda.filter(b => b.i === i).length < inv.jumlah ? i : undefined);
        terpilih.r = r;
        rapi(terpilih);
        segarkan();
    };
    addEventListener('keydown', e => {
        if (e.target.matches('input, textarea, select') || e.ctrlKey || e.metaKey) return;
        if (e.key === 'r' || e.key === 'R') putar();
        if (e.key === 'Delete') hapus();
        if (e.key === 'Escape') pilih(null);
    });

    ['panjang', 'lebar'].forEach(id => $(id).onchange = () => {
        if (!$(id).value || !$(id).validity.valid) return void ($(id).value = tata[id]);
        tata[id] = +$(id).value;
        tata.pintu.forEach(o => pasPintu(o, tata.pintu, tata.panjang, tata.lebar));
        tata.sekat.forEach(o => pasSekat(o, tata.panjang, tata.lebar));
        tata.benda.forEach(rapi);
        tandai();
        bangun();
        daftarBukaan();
    });
    $('otomatis').onclick = () => {
        if (tata.benda.length && !confirm('Susunan barang sekarang akan diganti. Pintu dan sekat tetap. Lanjutkan?')) return;
        const { pintu, sekat, buka } = tata;
        tata = { ...susunOtomatis(ruangan), pintu, sekat, buka };
        tata.pintu.forEach(o => pasPintu(o, tata.pintu, tata.panjang, tata.lebar));
        tata.sekat.forEach(o => pasSekat(o, tata.panjang, tata.lebar));
        tata.benda.forEach(rapi);
        tandai();
        pilih(null);
        bangun(true);
        daftarTercatat();
        daftarBukaan();
    };
    $('simpan').onclick = async () => {
        const teks = $('simpan').querySelector('span');
        $('simpan').disabled = true;
        $('galat').textContent = '';
        berubah = false;
        try {
            const r = await fetch({{ Js::from(route('ruangan.3d.simpan', $ruangan)) }}, {
                method: 'PUT', body: JSON.stringify({ ...tata, benda: tata.benda.map(({ y, ...b }) => b) }),
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            });
            if (!r.ok) throw new Error();
            if (!berubah) teks.textContent = 'Tersimpan';
        } catch {
            tandai();
            $('galat').textContent = 'Gagal menyimpan. Periksa koneksi atau muat ulang halaman, lalu coba lagi.';
        }
    };
    addEventListener('beforeunload', e => { if (berubah) e.preventDefault(); });

    tata.benda = tata.benda.filter(b => KATALOG[b.j]);
    if (!ruangan.tata_letak) $('simpan').disabled = false;
    bangun(true);
    daftarTercatat();
    daftarBukaan();
}
</script>
@endpush
