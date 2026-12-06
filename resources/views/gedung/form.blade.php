@extends('layouts.app')
@section('title', $item->exists ? 'Ubah Gedung' : 'Tambah Gedung')

@section('content')
@include('gedung._peta')
<form method="POST" action="{{ $item->exists ? route('gedung.update', $item) : route('gedung.store') }}" id="formGedung">
    @csrf
    @if ($item->exists) @method('PUT') @endif
    <input type="hidden" name="denah" id="denah">
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card"><div class="card-body row g-3 m-0">
                <div class="col-12">
                    <label class="form-label" for="nama">Nama Gedung <span class="text-danger">*</span></label>
                    <input name="nama" id="nama" value="{{ old('nama', $item->nama) }}" class="form-control" list="namaGedung" required>
                    <datalist id="namaGedung">@foreach ($tanpaLokasi as $n)<option value="{{ $n }}">@endforeach</datalist>
                    <div class="form-text">Samakan dengan kolom Gedung di Data Ruangan agar ruangannya tampil di peta.</div>
                </div>
                <div class="col-6">
                    <label class="form-label" for="latitude">Lintang <span class="text-danger">*</span></label>
                    <input name="latitude" id="latitude" value="{{ old('latitude', $item->latitude) }}" class="form-control" placeholder="-6.175392" inputmode="text" required>
                </div>
                <div class="col-6">
                    <label class="form-label" for="longitude">Bujur <span class="text-danger">*</span></label>
                    <input name="longitude" id="longitude" value="{{ old('longitude', $item->longitude) }}" class="form-control" placeholder="106.827153" inputmode="text" required>
                </div>
                <div class="col-12 form-text mt-1">Bisa menempel keduanya sekaligus di kolom Lintang, atau klik peta.</div>
                <div class="col-4">
                    <label class="form-label" for="jumlah_lantai">Lantai <span class="text-danger">*</span></label>
                    <input type="number" name="jumlah_lantai" id="jumlah_lantai" min="1" max="100" value="{{ old('jumlah_lantai', $item->jumlah_lantai) }}" class="form-control" required>
                </div>
                <div class="col-5">
                    <label class="form-label" for="tinggi_lantai">Tinggi/lantai (m)</label>
                    <input type="number" name="tinggi_lantai" id="tinggi_lantai" min="2" max="20" step="0.1" value="{{ old('tinggi_lantai', $item->tinggi_lantai) }}" class="form-control" required>
                </div>
                <div class="col-3">
                    <label class="form-label" for="warna">Lis</label>
                    <input type="color" name="warna" id="warna" value="{{ old('warna', $item->warna) }}" class="form-control form-control-color w-100" title="Warna lis dan tiang">
                </div>
                @foreach (['warna_dinding' => ['Dinding', '#efe6d2', 'Krem bawaan'], 'warna_atap' => ['Atap', '#a8553a', 'Genteng asli']] as $kolom => [$label, $bawaan, $asli])
                    @php $nilai = old($kolom, $item->$kolom); $pakaiAsli = old('_ada') ? ! $nilai : ! $item->$kolom; @endphp
                    <div class="col-6">
                        <label class="form-label" for="{{ $kolom }}">Warna {{ strtolower($label) }}</label>
                        <div class="d-flex align-items-center gap-2">
                            <input type="color" name="{{ $kolom }}" id="{{ $kolom }}" value="{{ $nilai ?: $bawaan }}" class="form-control form-control-color" @disabled($pakaiAsli)>
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" id="{{ $kolom }}_asli" @checked($pakaiAsli) onchange="document.getElementById('{{ $kolom }}').disabled = this.checked">
                                <label class="form-check-label small" for="{{ $kolom }}_asli">{{ $asli }}</label>
                            </div>
                        </div>
                    </div>
                @endforeach
                <input type="hidden" name="_ada" value="1">
                <div class="col-12">
                    <label class="form-label" for="keterangan">Keterangan</label>
                    <textarea name="keterangan" id="keterangan" class="form-control" rows="2">{{ old('keterangan', $item->keterangan) }}</textarea>
                </div>
                <div class="col-12">
                    <button class="btn btn-primary">Simpan</button>
                    <a href="{{ route('gedung.index') }}" class="btn btn-light">Batal</a>
                    @if ($item->exists)
                        <button type="submit" form="hapusGedung" class="btn btn-outline-danger float-end" title="Hapus gedung"><i class="bi bi-trash"></i></button>
                    @endif
                </div>
            </div></div>
        </div>
        <div class="col-lg-8">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <div class="btn-group btn-group-sm" role="group" aria-label="Alat peta">
                    <input type="radio" class="btn-check" name="_alat" id="alatTitik" value="titik" autocomplete="off" checked><label class="btn btn-outline-primary" for="alatTitik"><i class="bi bi-geo-alt"></i> Tentukan titik</label>
                    <input type="radio" class="btn-check" name="_alat" id="alatAmbil" value="ambil" autocomplete="off"><label class="btn btn-outline-primary" for="alatAmbil"><i class="bi bi-building-check"></i> Ambil dari peta</label>
                    <input type="radio" class="btn-check" name="_alat" id="alatGambar" value="gambar" autocomplete="off"><label class="btn btn-outline-primary" for="alatGambar"><i class="bi bi-pencil-square"></i> Gambar denah</label>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="urungkan">Urungkan sudut</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" id="hapusDenah">Hapus denah</button>
                <div class="form-check form-switch mb-0 ms-auto small">
                    <input class="form-check-input" type="checkbox" id="satelit" checked><label class="form-check-label" for="satelit">Citra satelit</label>
                </div>
            </div>
            <div class="small text-muted mb-2" id="petunjuk" role="status"></div>
            <div id="peta" class="peta3d"></div>
        </div>
    </div>
</form>
@if ($item->exists)
    <form method="POST" action="{{ route('gedung.destroy', $item) }}" id="hapusGedung" data-confirm="Hapus gedung ini dari peta? Data ruangan tidak ikut terhapus.">@csrf @method('DELETE')</form>
@endif
@endsection

@push('scripts')
<script>
(() => {
    const $ = id => document.getElementById(id);
    const PETUNJUK = {
        titik: 'Klik peta untuk menentukan titik gedung. Jika denah sudah ada, denah ikut berpindah.',
        ambil: 'Klik bangunan abu-abu di peta untuk menyalin bentuknya.',
        gambar: 'Klik setiap sudut gedung secara berurutan (minimal 3 sudut).',
    };
    const awal = {{ Js::from(old('denah', $item->denah)) }};
    let denah = Array.isArray(awal) ? awal : [];
    let alat = 'titik', siap = false;

    const angka = id => $(id).value.trim() === '' ? NaN : Number($(id).value);
    const titik = () => {
        const [lat, lng] = [angka('latitude'), angka('longitude')];
        return Math.abs(lat) <= 90 && Math.abs(lng) <= 180 ? { lat, lng } : null;
    };
    const isiTitik = (lng, lat) => { $('latitude').value = lat.toFixed(7); $('longitude').value = lng.toFixed(7); };
    let terakhir = titik();

    const map = Peta3D.buat('peta', terakhir ? { center: terakhir, zoom: 18, pitch: 50 } : {}, () => {
        siap = true;
        Peta3D.tambahLapisanGedung(map, []);
        map.addSource('sketsa', { type: 'geojson', data: Peta3D.KOSONG });
        map.addLayer({ id: 'sketsa-isi', type: 'fill', source: 'sketsa', filter: ['==', ['geometry-type'], 'Polygon'], paint: { 'fill-color': '#2563eb', 'fill-opacity': .3 } });
        map.addLayer({ id: 'sketsa-garis', type: 'line', source: 'sketsa', filter: ['!=', ['geometry-type'], 'Point'], paint: { 'line-color': '#1d4ed8', 'line-width': 3 } });
        map.addLayer({ id: 'sketsa-sudut', type: 'circle', source: 'sketsa', filter: ['==', ['geometry-type'], 'Point'], paint: { 'circle-radius': 5, 'circle-color': '#fff', 'circle-stroke-color': '#1d4ed8', 'circle-stroke-width': 3 } });
        Peta3D.tampil(map, 'satelit', $('satelit').checked);
        pakaiAlat();
        map.on('click', klik);
    });
    const penanda = map && new maplibregl.Marker({ color: '#dc2626' });

    function gambarUlang() {
        $('denah').value = denah.length ? JSON.stringify(denah) : '';
        $('urungkan').classList.toggle('d-none', alat !== 'gambar');
        $('urungkan').disabled = $('hapusDenah').disabled = !denah.length;
        if (!map) return;
        const t = titik();
        t ? penanda.setLngLat(t).addTo(map) : penanda.remove();
        if (!siap) return;

        const menggambar = alat === 'gambar';
        const sketsa = [];
        if (menggambar && denah.length) {
            denah.forEach(c => sketsa.push({ type: 'Point', coordinates: c }));
            if (denah.length === 2) sketsa.push({ type: 'LineString', coordinates: denah });
            if (denah.length > 2) sketsa.push({ type: 'Polygon', coordinates: [[...denah, denah[0]]] });
        }
        map.getSource('sketsa').setData({ type: 'FeatureCollection', features: sketsa.map(geometry => ({ type: 'Feature', properties: {}, geometry })) });
        Peta3D.isiGedung(map, t && !menggambar && alat !== 'ambil' ? [{
            id: 0, latitude: t.lat, longitude: t.lng, denah, warna: $('warna').value,
            jumlah_lantai: Math.min(Math.max(Math.trunc(angka('jumlah_lantai')) || 1, 1), 100), tinggi_lantai: Math.max(angka('tinggi_lantai') || 3.5, 2),
        }] : []);
        Peta3D.tampil(map, Peta3D.LAPISAN_OSM, !menggambar);
    }

    function pakaiAlat() {
        $('petunjuk').textContent = PETUNJUK[alat];
        if (siap) map.easeTo({ pitch: alat === 'gambar' ? 0 : 50 });
        gambarUlang();
    }

    /** Titik dipindah: denah digeser sejauh perpindahan titik. */
    function titikBerubah() {
        const t = titik();
        if (t && terakhir && denah.length) {
            const skala = Math.cos(terakhir.lat * Math.PI / 180) / Math.max(Math.cos(t.lat * Math.PI / 180), .01);
            denah = denah.map(([x, y]) => [t.lng + (x - terakhir.lng) * skala, t.lat + (y - terakhir.lat)]);
        }
        if (t) terakhir = t;
        gambarUlang();
    }

    /** Denah berubah: titik mengikuti tengah denah. */
    function denahBerubah() {
        if (denah.length > 2) {
            isiTitik(...Peta3D.tengah(denah));
            terakhir = titik();
        }
        gambarUlang();
    }

    async function klik(e) {
        const { lng, lat } = e.lngLat;
        if (alat === 'titik') {
            isiTitik(lng, lat);
            titikBerubah();
        } else if (alat === 'gambar') {
            denah.push([lng, lat]);
            denahBerubah();
        } else {
            const b = Peta3D.bangunanDiklik(map, e.point);
            if (!b) {
                $('petunjuk').textContent = 'Tidak ada data bangunan di titik itu. Perbesar peta, klik bangunan lain, atau pakai Gambar denah.';
                return;
            }
            const [gx, gy] = await Peta3D.geseran([b.denah]); // paskan ke foto satelit
            denah = b.denah.map(([x, y]) => [x + gx, y + gy]);
            $('jumlah_lantai').value = Peta3D.jumlahLantai(b.tinggi, angka('tinggi_lantai') || 3.5);
            denahBerubah();
            $('alatTitik').checked = true;
            alat = 'titik';
            pakaiAlat();
            $('petunjuk').textContent = 'Bentuk bangunan sudah disalin. Periksa jumlah lantainya, lalu simpan.';
        }
    }

    document.querySelectorAll('[name=_alat]').forEach(r => r.onchange = () => { alat = r.value; pakaiAlat(); });
    $('urungkan').onclick = () => { denah.pop(); denahBerubah(); };
    $('hapusDenah').onclick = () => { denah = []; gambarUlang(); };
    $('satelit').onchange = e => siap && Peta3D.tampil(map, 'satelit', e.target.checked);
    ['jumlah_lantai', 'tinggi_lantai', 'warna'].forEach(id => $(id).oninput = gambarUlang);
    ['latitude', 'longitude'].forEach(id => $(id).onchange = () => {
        const k = Peta3D.bacaKoordinat($(id).value); // keduanya ditempel di satu kolom
        if (k) isiTitik(k.lng, k.lat);
        titikBerubah();
        if (map && titik()) map.flyTo({ center: titik(), zoom: Math.max(map.getZoom(), 18) });
    });
    $('formGedung').addEventListener('submit', e => {
        if (denah.length > 0 && denah.length < 3) {
            e.preventDefault();
            $('petunjuk').textContent = 'Denah belum selesai: tambahkan sudut hingga minimal 3, atau hapus denah.';
            $('petunjuk').scrollIntoView({ block: 'center' });
        }
    });
    gambarUlang();
})();
</script>
@endpush
