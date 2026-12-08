@extends('layouts.app')
@section('title', 'Peta 3D Gedung')
@section('actions')
    <a href="{{ route('gedung.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Gedung</a>
@endsection

@section('content')
@include('gedung._peta')
@include('ruang3d._pustaka')
<form class="card card-body mb-3" id="formKoordinat">
    <div class="row g-2">
        <div class="col-md">
            <input id="koordinat" class="form-control" placeholder="NPSN sekolah atau titik koordinat" aria-label="NPSN sekolah atau titik koordinat" autocomplete="off" required>
            <div class="invalid-feedback" id="salahLokasi"></div>
        </div>
        <div class="col-md-auto"><button class="btn btn-secondary w-100"><i class="bi bi-geo-alt"></i> Tampilkan Lokasi</button></div>
    </div>
    <div class="small mt-2 d-none" id="hasilLokasi" role="status">
        <span id="infoLokasi" class="text-muted"></span>
        <a id="simpanLokasi" href="#">Simpan lokasi ini sebagai gedung</a>
    </div>
</form>

<div class="row g-3">
    <div class="col-lg-8">
        <div id="peta" class="peta3d"></div>
        <div class="d-flex flex-wrap justify-content-between gap-2 mt-2 small text-muted">
            <span>Geser untuk berpindah. Tahan klik kanan lalu geser untuk memutar dan memiringkan.</span>
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="satelit" checked><label class="form-check-label" for="satelit">Citra satelit</label>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <form class="card mb-3 d-none" id="panelSekolah">
            <div class="card-header bg-white d-flex align-items-center gap-2">
                <span class="fw-semibold flex-grow-1" id="namaSekolah"></span>
                <button type="button" class="btn-close" id="batalSekolah" aria-label="Batal"></button>
            </div>
            <div class="card-body">
                <p class="small text-muted" id="infoSekolah"></p>
                <div id="daftarBangunan" style="max-height:45vh;overflow-y:auto"></div>
                <div id="rekapSekolah" class="d-none mt-3 border-top pt-2">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="fw-semibold small">Rekap Sarana &amp; Prasarana</span>
                        <a id="sumberRekap" target="_blank" rel="noopener noreferrer" class="small">Sumber <i class="bi bi-box-arrow-up-right"></i></a>
                    </div>
                    <table class="table table-sm small align-middle mb-1"><tbody id="isiRekap"></tbody></table>
                    <div class="form-check small">
                        <input class="form-check-input" type="checkbox" id="pakaiRekap" checked>
                        <label class="form-check-label" for="pakaiRekap" id="labelRekap">Buat ruangannya di gedung</label>
                    </div>
                    <div class="form-text mt-0" id="catatanRekap"></div>
                </div>
                <datalist id="namaGedung">@foreach ($tanpaLokasi as $n)<option value="{{ $n }}">@endforeach</datalist>
                <div class="text-danger small mt-2" id="salahSekolah" role="alert"></div>
                <button class="btn btn-primary w-100 mt-2" id="simpanSekolah"></button>
            </div>
        </form>
        <div class="card mb-3 d-none" id="panel">
            <div class="card-header bg-white d-flex align-items-center gap-2">
                <span class="fw-semibold flex-grow-1" id="panelNama"></span>
                <a class="btn btn-sm btn-outline-secondary" id="panelDenah" title="Atur denah lantai (ruang, tembok, jendela, pintu)"><i class="bi bi-bounding-box"></i></a>
                <a class="btn btn-sm btn-outline-secondary" id="panelUbah" title="Ubah gedung"><i class="bi bi-pencil"></i></a>
                <button type="button" class="btn-close" id="panelTutup" aria-label="Tutup"></button>
            </div>
            <div class="card-body" id="panelIsi"></div>
        </div>
        <div class="card mb-3">
            <div class="card-header bg-white fw-semibold">Daftar Gedung</div>
            <div class="list-group list-group-flush">
                @forelse ($gedung as $g)
                    <button type="button" class="list-group-item list-group-item-action d-flex justify-content-between" data-gedung="{{ $g['id'] }}">
                        <span><i class="bi bi-building me-1" style="color:{{ $g['warna'] }}"></i>{{ $g['nama'] }}</span>
                        <span class="text-muted small">{{ $g['jumlah_lantai'] }} lantai · {{ count($g['ruangan']) }} ruangan</span>
                    </button>
                @empty
                    <div class="list-group-item text-muted">Belum ada gedung di peta.</div>
                @endforelse
            </div>
        </div>
        @if ($tanpaLokasi->isNotEmpty())
            <div class="card">
                <div class="card-header bg-white fw-semibold">Belum Punya Lokasi</div>
                <div class="list-group list-group-flush">
                    @foreach ($tanpaLokasi as $nama)
                        <div class="list-group-item d-flex justify-content-between gap-2">
                            <a class="text-decoration-none" href="{{ route('gedung.3d', ['nama' => $nama]) }}" title="Lihat isi gedung 3D"><i class="bi bi-badge-3d me-1"></i>{{ $nama }}</a>
                            <a class="small" href="{{ route('gedung.create', ['nama' => $nama]) }}">Tentukan lokasi</a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const gedung = {{ Js::from($gedung) }};
    const $ = id => document.getElementById(id);
    let siap = false, nyata = null, penanda = null, urutan = 0;
    let geser = [0, 0]; // selisih data peta dengan foto satelit di sekolah itu
    let sekolah = false, pilihan = []; // bangunan sekolah yang akan disimpan (id negatif)

    const opsi = {};
    if (gedung.length) {
        const sudut = gedung.flatMap(g => Peta3D.denah(g));
        const [x, y] = [0, 1].map(i => sudut.map(t => t[i]));
        const batas = [[Math.min(...x), Math.min(...y)], [Math.max(...x), Math.max(...y)]];
        Object.assign(opsi, { bounds: batas, fitBoundsOptions: { padding: 80, maxZoom: 17.5 }, pitch: 55, bearing: -20 });
    }
    const map = Peta3D.buat('peta', opsi, () => {
        siap = true;
        Peta3D.tambahLapisanGedung(map, []);
        map.addLayer({ id: 'tepi', type: 'line', source: 'gedung', filter: ['<', ['get', 'id'], 0], paint: { 'line-width': 6, 'line-color': ['case', ['<', ['get', 'id'], 0], '#22c55e', '#f59e0b'] } });
        // Gedung bergenteng menggantikan balok polos; balok tetap ada (tak terlihat) untuk menerima klik
        import('gedung3d').then(m => {
            nyata = m.lapisanPeta(map);
            map.moveLayer('nama-gedung');
            map.setPaintProperty('gedung', 'fill-extrusion-opacity', 0);
            gambar();
        }).catch(() => {});
        map.addSource('nama-gedung', { type: 'geojson', data: Peta3D.KOSONG });
        map.addLayer({
            id: 'nama-gedung', type: 'symbol', source: 'nama-gedung', minzoom: 14,
            layout: { 'text-field': ['get', 'nama'], 'text-font': ['Noto Sans Bold'], 'text-size': 14 },
            paint: { 'text-color': '#0f172a', 'text-halo-color': '#fff', 'text-halo-width': 2 },
        });
        gambar();
        map.on('click', e => {
            const id = map.queryRenderedFeatures(e.point, { layers: ['gedung'] })[0]?.properties.id;
            if (id > 0) return pilih(id);
            if (id < 0) return buang(id);
            const b = sekolah && Peta3D.bangunanDiklik(map, e.point);
            if (b) { tambah(b); susunDaftar(); }
        });
        map.on('mouseenter', 'gedung', () => map.getCanvas().style.cursor = 'pointer');
        map.on('mouseleave', 'gedung', () => map.getCanvas().style.cursor = '');
        gantiLatar();
    });

    /** Di atas foto satelit, bangunan abu-abu hanya muncul (tembus pandang) saat memilih bangunan sekolah. */
    function gantiLatar() {
        if (!siap) return;
        const foto = $('satelit').checked;
        Peta3D.tampil(map, 'satelit', foto);
        [Peta3D.LAPISAN_OSM, 'sekitar'].forEach(l => map.setPaintProperty(l, 'fill-extrusion-opacity', foto ? (sekolah ? .35 : 0) : 1));
    }

    function gambar() {
        const semua = [...gedung, ...pilihan];
        Peta3D.isiGedung(map, semua);
        nyata?.atur(semua.map(g => ({ ...g, denah: Peta3D.denah(g) })));
        map.getSource('nama-gedung').setData({ type: 'FeatureCollection', features: semua.map(g => ({
            type: 'Feature', properties: { nama: g.nama }, geometry: { type: 'Point', coordinates: Peta3D.tengah(Peta3D.denah(g)) },
        })) });
    }

    function tambah({ denah, tinggi }) {
        denah = denah.map(([x, y]) => [x + geser[0], y + geser[1]]);
        const tengah = Peta3D.tengah(denah);
        if ([...gedung, ...pilihan].some(g => Peta3D.diDalam(tengah, Peta3D.denah(g)))) return;
        const dipakai = new Set([...gedung, ...pilihan].map(g => g.nama.toLowerCase()));
        let n = 1;
        while (dipakai.has(`bangunan ${n}`)) n++;
        pilihan.push({
            id: -(++urutan), nama: `Bangunan ${n}`, denah, longitude: tengah[0], latitude: tengah[1],
            jumlah_lantai: Peta3D.jumlahLantai(tinggi), tinggi_lantai: 3.5, warna: '#16a34a',
        });
    }

    function buang(id) {
        pilihan = pilihan.filter(b => b.id !== id);
        susunDaftar();
    }

    function susunDaftar() {
        $('daftarBangunan').replaceChildren(...pilihan.map(b => {
            const baris = buat('div', 'input-group input-group-sm mb-1', '');
            const nama = buat('input', 'form-control', '');
            Object.assign(nama, { value: b.nama, required: true, maxLength: 255 });
            nama.setAttribute('list', 'namaGedung');
            nama.setAttribute('aria-label', 'Nama gedung');
            nama.onchange = () => { b.nama = nama.value.trim(); gambar(); };
            const lantai = buat('input', 'form-control', '');
            Object.assign(lantai, { type: 'number', min: 1, max: 100, required: true, value: b.jumlah_lantai, style: 'max-width:4.2rem', title: 'Jumlah lantai' });
            lantai.onchange = () => { if (lantai.validity.valid) { b.jumlah_lantai = +lantai.value; gambar(); } };
            const hapus = buat('button', 'btn btn-outline-secondary', '×');
            Object.assign(hapus, { type: 'button', title: 'Buang dari daftar', onclick: () => buang(b.id) });
            baris.append(nama, lantai, buat('span', 'input-group-text', 'lantai'), hapus);
            return baris;
        }));
        const ruang = rekapDipakai() ? rekap.reduce((n, b) => n + b.jumlah, 0) : 0;
        $('simpanSekolah').textContent = pilihan.length
            ? `Simpan ${pilihan.length} gedung` + (ruang ? ` + ${ruang} ruangan` : '')
            : `Buat ${ruang} ruangan di gedung yang sudah ada`;
        $('simpanSekolah').disabled = !pilihan.length && !ruang;
        $('labelRekap').textContent = `Buat ${ruang || ''} ruangan ini di ` + (pilihan.length && gedungAda.length ? 'gedung baru dan gedung yang sudah ada'
            : pilihan.length ? (pilihan.length > 1 ? `${pilihan.length} gedung baru` : 'gedung baru') : gedungAda.map(g => g.nama).join(', '));
        $('salahSekolah').textContent = '';
        if (siap) gambar();
    }

    /* Rekap sarana & prasarana sekolah: jumlah ruangan per jenis yang akan dibuat di gedungnya */
    let rekap = null, gedungAda = [], npsn = null;
    const rekapDipakai = () => !!rekap && $('pakaiRekap').checked && (pilihan.length > 0 || gedungAda.length > 0);
    const namaKondisi = { baik: 'baik', rusak_ringan: 'rusak ringan', rusak_sedang: 'rusak sedang', rusak_berat: 'rusak berat' };
    function susunRekap() {
        $('rekapSekolah').classList.toggle('d-none', !rekap);
        if (!rekap) return;
        $('isiRekap').replaceChildren(...rekap.map(b => {
            const tr = document.createElement('tr'), jumlah = buat('input', 'form-control form-control-sm text-end', '');
            Object.assign(jumlah, { type: 'number', min: 0, max: 200, value: b.jumlah, style: 'width:4.2rem' });
            jumlah.setAttribute('aria-label', `Jumlah ${b.nama}`);
            jumlah.onchange = () => { b.jumlah = Math.max(0, Math.min(200, Math.round(+jumlah.value || 0))); jumlah.value = b.jumlah; susunDaftar(); };
            const kondisi = b.kondisi && Object.entries(b.kondisi).filter(([, n]) => n).map(([k, n]) => `${n} ${namaKondisi[k]}`).join(', ');
            const tanda = b.perkiraan ? buat('span', 'badge text-bg-warning fw-normal', 'perkiraan') : buat('span', 'badge text-bg-success fw-normal', 'Dapodik');
            tanda.title = b.perkiraan ? 'Tidak ada di data terbuka Kemendikdasmen. Sesuaikan dengan Rekap Sarana & Prasarana di Dapodik.' : `Kondisi: ${kondisi}`;
            const [a, c, d] = [0, 1, 2].map(() => document.createElement('td'));
            a.append(b.nama, ...(kondisi && kondisi !== `${b.jumlah} baik` ? [buat('div', 'text-muted', kondisi)] : []));
            c.append(tanda);
            d.append(jumlah);
            c.className = 'text-end';
            tr.append(a, c, d);
            return tr;
        }));
    }
    $('pakaiRekap').onchange = susunDaftar;

    function tutupSekolah() {
        sekolah = false;
        pilihan = [];
        rekap = null;
        gedungAda = [];
        susunRekap();
        gantiLatar();
        $('panelSekolah').classList.add('d-none');
        susunDaftar();
    }

    $('batalSekolah').onclick = tutupSekolah;
    $('panelSekolah').onsubmit = async e => {
        e.preventDefault();
        $('simpanSekolah').disabled = true;
        $('salahSekolah').textContent = '';
        try {
            const r = await fetch({{ Js::from(route('gedung.massal')) }}, {
                method: 'POST', body: JSON.stringify({
                    bangunan: pilihan.map(({ id, ...b }) => b), npsn,
                    ...(rekapDipakai() ? { ruang: rekap, gedung_ada: gedungAda.map(g => g.id) } : {}),
                }),
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
            });
            if (r.ok) return location.reload();
            const galat = r.status === 422 ? Object.values((await r.json()).errors)[0][0] : null;
            $('salahSekolah').textContent = galat ?? 'Gagal menyimpan. Muat ulang halaman, lalu coba lagi.';
        } catch {
            $('salahSekolah').textContent = 'Gagal menyimpan. Periksa koneksi, lalu coba lagi.';
        }
        $('simpanSekolah').disabled = false;
    };

    function buat(tag, kelas, teks) {
        const el = document.createElement(tag);
        el.className = kelas;
        el.textContent = teks;
        return el;
    }

    function pilih(id) {
        const g = gedung.find(x => x.id === id);
        $('panelNama').textContent = g.nama;
        $('panelUbah').href = g.url_ubah;
        $('panelDenah').href = g.url_denah;
        const isi = $('panelIsi');
        isi.replaceChildren();
        if (g.keterangan) isi.append(buat('p', 'text-muted small', g.keterangan));
        isi.append(Object.assign(buat('a', 'btn btn-primary w-100', 'Masuk ke gedung 3D'), { href: g.url_3d }));
        if (!g.ruangan.length) isi.append(buat('div', 'text-muted mt-2', 'Belum ada ruangan di gedung ini.'));
        let lantai;
        g.ruangan.forEach(r => { // sudah urut per lantai
            if (r.lantai !== lantai) {
                lantai = r.lantai;
                isi.append(buat('div', 'fw-semibold small text-muted mt-2', lantai ? `Lantai ${lantai}` : 'Lantai belum diisi'));
            }
            const a = buat('a', 'd-flex justify-content-between text-decoration-none py-1', r.nama);
            a.href = r.url;
            a.append(buat('span', 'text-muted small', `${r.inventaris} inventaris`));
            isi.append(a);
        });
        $('panel').classList.remove('d-none');
        $('panel').scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        if (siap) map.setFilter('tepi', ['any', ['<', ['get', 'id'], 0], ['==', ['get', 'id'], id]]);
    }

    $('panelTutup').onclick = () => {
        $('panel').classList.add('d-none');
        if (siap) map.setFilter('tepi', ['<', ['get', 'id'], 0]);
    };
    document.querySelectorAll('[data-gedung]').forEach(b => b.onclick = () => {
        const id = +b.dataset.gedung;
        pilih(id);
        map?.flyTo({ center: Peta3D.tengah(Peta3D.denah(gedung.find(g => g.id === id))), zoom: 18, pitch: 60 });
    });
    $('satelit').onchange = gantiLatar;

    function salah(teks) {
        $('salahLokasi').textContent = teks;
        $('koordinat').classList.add('is-invalid');
        $('hasilLokasi').classList.add('d-none');
    }

    function info(teks, k = null) {
        $('infoLokasi').textContent = teks;
        $('simpanLokasi').classList.toggle('d-none', !k);
        if (k) $('simpanLokasi').href = {{ Js::from(route('gedung.create')) }} + `?lat=${k.lat.toFixed(7)}&lng=${k.lng.toFixed(7)}`;
        $('hasilLokasi').classList.remove('d-none');
    }

    let pencarian = 0;
    $('koordinat').oninput = e => e.target.classList.remove('is-invalid');
    $('formKoordinat').onsubmit = async e => {
        e.preventDefault();
        const isi = $('koordinat').value.trim(), nomor = ++pencarian;
        let k, dataSekolah = null;
        $('koordinat').classList.remove('is-invalid');
        tutupSekolah();

        if (/^[0-9a-z]\d{7}$/i.test(isi)) {
            info('Mencari sekolah…');
            try {
                const r = await fetch({{ Js::from(url('gedung/npsn')) }} + '/' + isi, { headers: { Accept: 'application/json' } });
                const hasil = await r.json();
                if (nomor !== pencarian) return;
                if (!r.ok) return salah(hasil.message);
                k = dataSekolah = hasil;
            } catch {
                return nomor === pencarian && salah('Pencarian NPSN gagal. Periksa koneksi, lalu coba lagi.');
            }
        } else {
            k = Peta3D.bacaKoordinat(isi);
            if (!k) return salah('Isi 8 digit NPSN, atau lintang lalu bujur, mis. -6.175392, 106.827153.');
        }
        if (!map) return;

        penanda ??= new maplibregl.Marker({ color: '#dc2626' });
        penanda.setLngLat([k.lng, k.lat]).addTo(map);
        info('Memuat bangunan di sekitar lokasi…', dataSekolah ? null : k);
        map.flyTo({ center: [k.lng, k.lat], zoom: 17.3, pitch: 60, bearing: -20 });
        map.once('idle', async () => {
            if (nomor !== pencarian) return;
            if (dataSekolah) {
                const asal = [k.lng, k.lat];
                if (!Peta3D.titikSekolah(map, k.nama, asal)) { // koordinat resmi meleset jauh: cari namanya di area lebih luas
                    info('Mencari letak sekolah di sekitarnya…');
                    const pindah = opsi => new Promise(r => { map.once('idle', r); map.jumpTo(opsi); });
                    await pindah({ center: asal, zoom: 14, pitch: 0 });
                    if (nomor !== pencarian) return;
                    const ketemu = Peta3D.titikSekolah(map, k.nama, asal, 5000) ?? asal;
                    await pindah({ center: ketemu, zoom: 17.3, pitch: 60 });
                    if (nomor !== pencarian) return;
                    [k.lng, k.lat] = ketemu;
                }
                return tampilSekolah(k);
            }
            const ada = map.queryRenderedFeatures({ layers: [Peta3D.LAPISAN_OSM, 'sekitar', 'gedung'] }).length;
            info(ada ? '' : 'Peta belum punya data bangunan di sekitar titik ini. Anda bisa menggambarnya sendiri.', k);
        });
    };

    async function tampilSekolah(s) {
        const { pusat, cocok, bangunan } = Peta3D.bangunanSekolah(map, s.nama, [s.lng, s.lat]), nomor = pencarian;
        geser = await Peta3D.geseran(bangunan.slice(0, 100).map(b => b.denah));
        if (nomor !== pencarian) return;
        sekolah = true;
        gantiLatar();
        bangunan.slice(0, 100).forEach(tambah);
        if (pilihan.length === 1 && !gedung.some(g => g.nama.toLowerCase() === s.nama.toLowerCase())) pilihan[0].nama = s.nama;
        // Gedung sekolah ini yang sudah tersimpan juga bisa diisi ruangan dari rekap
        gedungAda = gedung.filter(g => g.nama.toLowerCase() === s.nama.toLowerCase()
            || bangunan.some(b => Peta3D.diDalam(Peta3D.tengah(b.denah.map(([x, y]) => [x + geser[0], y + geser[1]])), Peta3D.denah(g))));
        rekap = s.rekap ? structuredClone(s.rekap) : null;
        npsn = s.npsn ?? null;
        const berisi = gedungAda.filter(g => g.ruangan.length);
        $('pakaiRekap').checked = !berisi.length;
        $('sumberRekap').href = s.sumber_rekap ?? '#';
        $('catatanRekap').textContent = (berisi.length ? `${berisi.map(g => g.nama).join(', ')} sudah punya ruangan, jadi ruangan dari rekap tidak dibuat kecuali dicentang. ` : '')
            + 'Ruang berlabel "perkiraan" tidak ada di data terbuka; sesuaikan jumlahnya dengan Dapodik.';
        susunRekap();
        penanda.setLngLat(pusat);
        $('panel').classList.add('d-none');
        $('namaSekolah').textContent = s.nama;
        $('infoSekolah').textContent = pilihan.length
            ? (cocok ? '' : 'Nama sekolah ini tidak ditemukan di peta, jadi periksa apakah bangunannya benar. ')
                + 'Bangunan bergaris hijau akan disimpan. Klik bangunan di peta untuk menambah atau membuangnya.'
            : bangunan.length ? 'Bangunan sekolah ini sudah ada di peta Anda. Klik bangunan lain untuk menambahkannya.'
            : 'Bangunan sekolah ini tidak bisa dikenali otomatis. Klik bangunannya di peta, atau gambar sendiri lewat Tambah Gedung.';
        $('panelSekolah').classList.remove('d-none');
        susunDaftar();
        info(s.alamat, { lng: pusat[0], lat: pusat[1] });
        if (pilihan.length) {
            const sudut = pilihan.flatMap(b => b.denah), [x, y] = [0, 1].map(i => sudut.map(t => t[i]));
            map.fitBounds([[Math.min(...x), Math.min(...y)], [Math.max(...x), Math.max(...y)]], { padding: 70, maxZoom: 18.5, pitch: 55, bearing: -20 });
        }
    }
})();
</script>
@endpush
