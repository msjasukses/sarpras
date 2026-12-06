{{-- Isi dokumen berita acara (dipakai tampilan layar & cetak). Param: $item --}}
@php $d = $item->data; $hapus = $item->jenis === 'penghapusan'; @endphp
<div class="text-center mb-3">
    <div class="fw-bold text-uppercase" style="letter-spacing:.05em;font-size:1.05rem">Berita Acara {{ $hapus ? 'Penghapusan Aset' : 'Serah Terima Mutasi Aset' }}</div>
    <div>Nomor: {{ $item->nomor }}</div>
</div>
<p>Pada hari ini, <b>{{ $item->tanggal->translatedFormat('l') }}</b> tanggal <b>{{ tgl($item->tanggal, 'd F Y') }}</b>, bertempat di {{ config('sarpras.nama_sekolah') }},
    @if ($hapus)
        telah dilakukan penghapusan barang milik sekolah dari daftar inventaris berdasarkan pengajuan nomor <b>{{ $d['nomor_pengajuan'] ?? '-' }}</b> dengan rincian sebagai berikut:
    @else
        telah dilakukan serah terima mutasi barang milik sekolah berdasarkan pengajuan nomor <b>{{ $d['nomor_pengajuan'] ?? '-' }}</b> dengan rincian sebagai berikut:
    @endif
</p>
<table class="table table-bordered table-sm">
    <tr><th style="width:32%">Kode Aset</th><td>{{ $d['kode'] ?? '-' }}{{ ! empty($d['kode_asal']) && $d['kode_asal'] !== ($d['kode'] ?? '') ? ' (dari ' . $d['kode_asal'] . ')' : '' }}</td></tr>
    <tr><th>Nama Aset</th><td>{{ $d['nama'] ?? '-' }}</td></tr>
    <tr><th>Kategori</th><td>{{ $d['kategori'] ?? '-' }}</td></tr>
    @if (! empty($d['merk']))<tr><th>Merk / Tipe</th><td>{{ $d['merk'] }}</td></tr>@endif
    @if (! empty($d['nomor_seri']))<tr><th>Nomor Seri</th><td>{{ $d['nomor_seri'] }}</td></tr>@endif
    <tr><th>Jumlah</th><td>{{ $d['jumlah'] ?? '-' }} {{ $d['satuan'] ?? '' }}</td></tr>
    <tr><th>Kondisi</th><td>{{ $d['kondisi'] ?? '-' }}</td></tr>
    @if ($hapus)
        <tr><th>Lokasi Terakhir</th><td>{{ $d['ruangan'] ?? '-' }}</td></tr>
        <tr><th>Tahun Perolehan</th><td>{{ $d['tahun'] ?? '-' }}</td></tr>
        <tr><th>Harga Perolehan / unit</th><td>{{ rupiah($d['harga'] ?? 0) }}</td></tr>
        <tr><th>Nilai Buku</th><td>{{ rupiah($d['nilai_buku'] ?? 0) }}</td></tr>
        <tr><th>Alasan Penghapusan</th><td>{{ $d['alasan'] ?? '-' }}{{ ! empty($d['keterangan']) ? ' — ' . $d['keterangan'] : '' }}</td></tr>
        <tr><th>Tindak Lanjut</th><td>{{ $d['metode'] ?? '-' }}</td></tr>
    @else
        <tr><th>Jenis Mutasi</th><td>{{ $d['jenis'] ?? '-' }}</td></tr>
        <tr><th>Dari</th><td>{{ $d['asal'] ?? '-' }}</td></tr>
        <tr><th>Ke</th><td>{{ $d['tujuan'] ?? '-' }}</td></tr>
        <tr><th>Nilai Buku</th><td>{{ rupiah($d['nilai_buku'] ?? 0) }}</td></tr>
        <tr><th>Alasan Mutasi</th><td>{{ $d['alasan'] ?? '-' }}</td></tr>
    @endif
    @if (! empty($d['catatan']))<tr><th>Catatan Persetujuan</th><td>{{ $d['catatan'] }}</td></tr>@endif
</table>
<p>{{ $hapus ? 'Dengan ditandatanganinya berita acara ini, aset tersebut dikeluarkan dari daftar inventaris sekolah.' : 'Dengan ditandatanganinya berita acara ini, tanggung jawab atas aset tersebut berpindah kepada pihak penerima.' }}
   Berita acara ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.</p>
<div class="row text-center mt-4 g-2">
    <div class="col-4">{{ $hapus ? 'Pengaju' : 'Yang Menyerahkan' }}<br><br><br><b>{{ $item->pihak_pertama }}</b></div>
    <div class="col-4">{{ $hapus ? 'Petugas Sarpras' : 'Yang Menerima' }}<br><br><br><b>{{ $hapus ? '................................' : $item->pihak_kedua }}</b></div>
    <div class="col-4">Mengetahui / Menyetujui,<br>Kepala Sekolah<br>
        <div class="text-success small my-1"><i class="bi bi-patch-check-fill"></i> Ditandatangani digital<br>oleh {{ $item->penandatangan?->name }}<br>{{ tgl($item->ditandatangani_pada, 'd M Y H.i') }}</div>
        <b>{{ $item->mengetahui }}</b>@if (config('sarpras.nip_kepala'))<br>NIP. {{ config('sarpras.nip_kepala') }}@endif
    </div>
</div>
<div class="d-flex align-items-center gap-2 mt-4 pt-2 border-top small">
    <img src="{{ $item->qr }}" width="72" height="72" alt="QR verifikasi">
    <div>Kode verifikasi: <b class="font-monospace">{{ $item->kode_singkat }}</b><br>Pindai QR untuk memeriksa keaslian dokumen ini secara daring.</div>
</div>
