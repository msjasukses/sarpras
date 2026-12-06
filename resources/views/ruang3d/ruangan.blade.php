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
    </div>
</div>
@endsection

@push('scripts')
<script type="module">
import { THREE, KATALOG, Perabot, buatPanggung, buatKamar, tataLetak, susunOtomatis, rapikan, tampakDari, tinggiDasar, jenisDari } from 'sarpras3d';

const ruangan = {{ Js::from($data) }};
const $ = id => document.getElementById(id);
const pg = buatPanggung($('panggung'));
let tata = tataLetak(ruangan), terpilih = null, berubah = false, kamar = null;

if (pg) {
    const perabot = new Perabot(pg);
    const bingkai = new THREE.LineSegments(new THREE.EdgesGeometry(new THREE.BoxGeometry(1, 1, 1)), new THREE.LineBasicMaterial({ color: '#2563eb' }));
    bingkai.visible = false;
    pg.scene.add(bingkai);
    let sembunyi = '';
    const terlihat = () => tata.benda.filter(b => tampakDari(b, pg.camera));
    pg.sebelumGambar = () => {
        kamar?.userData.sembunyikan(pg.camera);
        const tanda = tata.benda.map(b => +tampakDari(b, pg.camera)).join('');
        if (tanda !== sembunyi) { sembunyi = tanda; perabot.atur(terlihat()); }
    };

    const tandai = () => { berubah = true; $('simpan').disabled = false; $('simpan').querySelector('span').textContent = 'Simpan'; };

    function segarkan() {
        tata.benda.forEach(b => { b.y = tinggiDasar(b, tata.benda); });
        perabot.atur(terlihat());
        bingkai.visible = !!terpilih;
        if (terpilih) {
            const [w, t, d] = KATALOG[terpilih.j].ukuran;
            bingkai.scale.set(w + .05, t + .05, d + .05);
            bingkai.position.set(terpilih.x, terpilih.y + t / 2, terpilih.z);
            bingkai.rotation.y = terpilih.r;
        }
    }

    function pilih(b) {
        terpilih = b;
        const inv = b && ruangan.inventaris.find(i => i.id === b.i);
        $('alat').classList.toggle('d-none', !b);
        if (b) $('namaBenda').textContent = inv ? `${inv.nama} · ${inv.kondisi}` : KATALOG[b.j].nama;
        segarkan();
    }

    function bangun(pandang = false) {
        const { panjang: p, lebar: l } = tata;
        if (kamar) {
            pg.scene.remove(kamar);
            kamar.traverse(o => o.geometry?.dispose());
        }
        kamar = buatKamar(p, l);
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
                if (tata.benda.every(o => !KATALOG[o.j].dinding || Math.abs(o.z - z) > .5 || Math.abs(o.x - x) > (w + KATALOG[o.j].ukuran[0]) / 2 + .1)) return rapikan({ j, x, z, r: 0 }, tata.panjang, tata.lebar);
            }
        }
        for (let i = 0; i < 400; i++) {
            const jarak = Math.sqrt(i) * .35, b = rapikan({ j, x: t.x + Math.cos(i * 2.4) * jarak, z: t.z + Math.sin(i * 2.4) * jarak, r: 0 }, tata.panjang, tata.lebar);
            const bebas = tata.benda.every(o => {
                const a = KATALOG[j], k = KATALOG[o.j];
                if (a.atas || !!a.plafon !== !!k.plafon || !!a.dinding !== !!k.dinding) return a.atas ? Math.hypot(o.x - b.x, o.z - b.z) > .35 || !!k.alas : true;
                return Math.hypot(o.x - b.x, o.z - b.z) > (Math.max(a.ukuran[0], a.ukuran[2]) + Math.max(k.ukuran[0], k.ukuran[2])) / 2;
            });
            if (bebas && (!KATALOG[j].atas || i > 300 || tinggiDasar(b, tata.benda) > 0 || !tata.benda.some(o => KATALOG[o.j].alas))) return b;
        }
        return rapikan({ j, x: t.x, z: t.z, r: 0 }, tata.panjang, tata.lebar);
    }

    function tambah(j, i) {
        if (tata.benda.length >= 600) return void ($('galat').textContent = 'Ruangan ini sudah penuh (600 barang).');
        const b = { ...tempatKosong(j), ...(i ? { i } : {}) };
        tata.benda.push(b);
        tandai();
        pilih(b);
        daftarTercatat();
    }

    function daftarTercatat() {
        const el = (tag, kelas, teks = '') => Object.assign(document.createElement(tag), { className: kelas, textContent: teks });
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

    $('katalog').append(...Object.entries(KATALOG).map(([j, k]) => Object.assign(document.createElement('button'), {
        type: 'button', className: 'btn btn-sm btn-light border', textContent: k.nama, onclick: () => tambah(j),
    })));

    // Pilih & geser barang. Fase capture supaya berjalan sebelum kontrol kamera.
    const kanvas = pg.renderer.domElement;
    let geser = null, awal = null;
    kanvas.addEventListener('pointerdown', e => {
        if (e.button !== 0 || !e.isPrimary) return;
        awal = [e.clientX, e.clientY];
        const sinar = pg.sinar(e), kena = perabot.ambil(sinar);
        if (!kena) return;
        pg.kontrol.enabled = false;
        kanvas.setPointerCapture(e.pointerId);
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
        const { b } = geser, [x, z] = [b.x, b.z];
        b.x = t.x + geser.dx;
        b.z = t.z + geser.dz;
        rapikan(b, tata.panjang, tata.lebar);
        geser.ikut.forEach(o => { o.x += b.x - x; o.z += b.z - z; });
        tandai();
        segarkan();
    });
    const lepas = e => {
        if (!geser && awal && e.type === 'pointerup' && Math.hypot(e.clientX - awal[0], e.clientY - awal[1]) < 5) pilih(null);
        geser = awal = null;
        pg.kontrol.enabled = true;
    };
    kanvas.addEventListener('pointerup', lepas);
    kanvas.addEventListener('pointercancel', lepas);

    const putar = () => {
        if (!terpilih) return;
        terpilih.r = (terpilih.r + Math.PI / 4) % (Math.PI * 2);
        rapikan(terpilih, tata.panjang, tata.lebar);
        tandai();
        segarkan();
    };
    const hapus = () => {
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
        rapikan(terpilih, tata.panjang, tata.lebar);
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
        tata.benda.forEach(b => rapikan(b, tata.panjang, tata.lebar));
        tandai();
        bangun();
    });
    $('otomatis').onclick = () => {
        if (tata.benda.length && !confirm('Susunan sekarang akan diganti. Lanjutkan?')) return;
        tata = susunOtomatis(ruangan);
        tandai();
        pilih(null);
        bangun(true);
        daftarTercatat();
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
}
</script>
@endpush
