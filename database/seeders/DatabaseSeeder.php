<?php

namespace Database\Seeders;

use App\Models\BarangHabisPakai;
use App\Models\Inventaris;
use App\Models\Kategori;
use App\Models\MutasiStok;
use App\Models\Pemeliharaan;
use App\Models\Peminjaman;
use App\Models\Pengadaan;
use App\Models\RiwayatInventaris;
use App\Models\Ruangan;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun default (ganti password setelah login pertama)
        $admin = User::updateOrCreate(['email' => 'admin@sarpras.test'], [
            'name' => 'Administrator',
            'role' => 'admin',
            'password' => Hash::make('password'),
        ]);
        User::updateOrCreate(['email' => 'petugas@sarpras.test'], [
            'name' => 'Petugas Sarpras',
            'role' => 'petugas',
            'password' => Hash::make('password'),
        ]);

        // Kategori
        $kategori = [];
        foreach (['Mebel', 'Elektronik', 'Alat Peraga', 'Alat Laboratorium', 'Alat Olahraga', 'Buku'] as $nama) {
            $kategori[$nama] = Kategori::firstOrCreate(['nama' => $nama]);
        }

        // Klasifikasi kategori (hanya mengisi yang masih kosong)
        $klasifikasi = [
            'Mebel' => ['FRN', 'B', 'bi-lamp', 'success'],
            'Elektronik' => ['ELK', 'B', 'bi-laptop', 'primary'],
            'Alat Peraga' => ['APR', 'E', 'bi-easel', 'warning'],
            'Alat Laboratorium' => ['LAB', 'B', 'bi-eyedropper', 'info'],
            'Alat Olahraga' => ['ORG', 'E', 'bi-dribbble', 'danger'],
            'Buku' => ['BKU', 'E', 'bi-book', 'secondary'],
        ];
        foreach ($klasifikasi as $nama => [$kode, $gol, $ikon, $warna]) {
            $k = $kategori[$nama];
            $k->update(array_filter(['kode' => $k->kode ?: $kode, 'golongan' => $k->golongan ?: $gol, 'ikon' => $k->ikon ?: $ikon, 'warna' => $k->warna ?: $warna]));
        }

        // Ruangan
        $ruangan = [];
        $dataRuangan = [
            ['R-01', 'Kelas X-1', 'kelas', 'Gedung A', '1'],
            ['R-02', 'Kelas X-2', 'kelas', 'Gedung A', '1'],
            ['LAB-KOM', 'Laboratorium Komputer', 'lab', 'Gedung B', '2'],
            ['LAB-IPA', 'Laboratorium IPA', 'lab', 'Gedung B', '1'],
            ['TU', 'Ruang Tata Usaha', 'kantor', 'Gedung A', '1'],
            ['PERPUS', 'Perpustakaan', 'perpustakaan', 'Gedung C', '1'],
        ];
        foreach ($dataRuangan as [$kode, $nama, $jenis, $gedung, $lantai]) {
            $ruangan[$kode] = Ruangan::firstOrCreate(['kode' => $kode], compact('nama', 'jenis', 'gedung', 'lantai'));
        }

        // Inventaris
        $dataInventaris = [
            ['INV-0001', 'Meja Siswa', 'Mebel', 'R-01', 'Olympic', 2022, 'BOS', 450000, 36, 'baik'],
            ['INV-0002', 'Kursi Siswa', 'Mebel', 'R-01', 'Chitose', 2022, 'BOS', 300000, 36, 'baik'],
            ['INV-0003', 'Proyektor', 'Elektronik', 'R-02', 'Epson EB-X51', 2023, 'BOS', 6500000, 1, 'baik'],
            ['INV-0004', 'Komputer PC', 'Elektronik', 'LAB-KOM', 'Lenovo ThinkCentre', 2021, 'APBD', 8000000, 30, 'rusak_ringan'],
            ['INV-0005', 'Mikroskop', 'Alat Laboratorium', 'LAB-IPA', 'Olympus CX23', 2020, 'Bantuan Pemerintah', 3500000, 10, 'baik'],
            ['INV-0006', 'Torso Manusia', 'Alat Peraga', 'LAB-IPA', '-', 2019, 'Komite', 1200000, 1, 'rusak_berat'],
            ['INV-0007', 'Printer', 'Elektronik', 'TU', 'Epson L3210', 2023, 'BOS', 2500000, 2, 'baik'],
        ];
        foreach ($dataInventaris as [$kode, $nama, $kat, $ru, $merk, $tahun, $dana, $harga, $jumlah, $kondisi]) {
            Inventaris::firstOrCreate(['kode' => $kode], [
                'nama' => $nama,
                'kategori_id' => $kategori[$kat]->id,
                'ruangan_id' => $ruangan[$ru]->id,
                'merk' => $merk,
                'tahun_perolehan' => $tahun,
                'sumber_dana' => $dana,
                'harga' => $harga,
                'jumlah' => $jumlah,
                'satuan' => 'unit',
                'kondisi' => $kondisi,
            ]);
        }

        // Contoh detail & spesifikasi aset
        Inventaris::where('kode', 'INV-0003')->whereNull('nomor_seri')->update([
            'nomor_seri' => 'EPS-2023-0087', 'garansi_sampai' => '2026-06-30',
            'spesifikasi_detail' => json_encode([['nama' => 'Kecerahan', 'nilai' => '3.600 lumen'], ['nama' => 'Resolusi', 'nilai' => 'XGA 1024×768']]),
        ]);
        Inventaris::where('kode', 'INV-0004')->whereNull('nomor_seri')->update([
            'nomor_seri' => 'LNV-2021-TC30',
            'spesifikasi_detail' => json_encode([['nama' => 'Prosesor', 'nilai' => 'Intel Core i5-10400'], ['nama' => 'RAM / Storage', 'nilai' => '8GB / 256GB SSD']]),
        ]);
        if (! Inventaris::where('nama', 'Laptop ASUS VivoBook 14')->exists()) {
            Inventaris::create([
                'kode' => Inventaris::nextKode($kategori['Elektronik']->fresh()), 'nama' => 'Laptop ASUS VivoBook 14',
                'kategori_id' => $kategori['Elektronik']->id, 'ruangan_id' => $ruangan['LAB-KOM']->id, 'merk' => 'ASUS VivoBook 14 A1404',
                'nomor_seri' => 'ASUS-2024-0012', 'tahun_perolehan' => 2024, 'sumber_dana' => 'BOS', 'harga' => 8500000,
                'jumlah' => 1, 'satuan' => 'unit', 'kondisi' => 'baik', 'garansi_sampai' => '2026-03-31',
                'spesifikasi_detail' => [['nama' => 'Prosesor', 'nilai' => 'Intel Core i5-1235U'], ['nama' => 'RAM / Storage', 'nilai' => '8GB / 512GB SSD'], ['nama' => 'Layar', 'nilai' => '14" FHD']],
            ]);
        }

        // Barang habis pakai
        $dataBhp = [
            ['BHP-001', 'Kertas HVS A4 70gr', 'rim', 25, 10, 55000],
            ['BHP-002', 'Spidol Whiteboard', 'pcs', 40, 20, 8000],
            ['BHP-003', 'Tinta Printer Hitam', 'botol', 4, 5, 90000],
            ['BHP-004', 'Kapur Tulis', 'kotak', 12, 5, 15000],
            ['BHP-005', 'Map Plastik', 'pcs', 100, 30, 2500],
        ];
        foreach ($dataBhp as [$kode, $nama, $satuan, $stok, $min, $harga]) {
            $b = BarangHabisPakai::firstOrCreate(['kode' => $kode], [
                'nama' => $nama, 'satuan' => $satuan, 'stok' => $stok,
                'stok_minimum' => $min, 'harga_satuan' => $harga,
            ]);
            if ($b->wasRecentlyCreated) {
                MutasiStok::create([
                    'barang_id' => $b->id, 'tanggal' => now()->toDateString(), 'jenis' => 'masuk',
                    'jumlah' => $stok, 'stok_akhir' => $stok, 'keterangan' => 'Saldo awal', 'user_id' => $admin->id,
                ]);
            }
        }

        // Pemeliharaan
        if (Pemeliharaan::count() === 0) {
            Pemeliharaan::create([
                'nomor' => 'PML-' . now()->format('Ym') . '-0001', 'jenis' => 'gedung', 'objek' => 'Atap Gedung A',
                'tanggal' => now()->subDays(10), 'tanggal_selesai' => now()->subDays(7), 'tipe' => 'perbaikan',
                'uraian' => 'Atap bocor di atas kelas X-1', 'tindakan' => 'Penggantian genteng dan talang',
                'pelaksana' => 'CV Bangun Jaya', 'biaya' => 2750000, 'status' => 'selesai', 'user_id' => $admin->id,
            ]);
            Pemeliharaan::create([
                'nomor' => 'PML-' . now()->format('Ym') . '-0002', 'jenis' => 'ruang_lab', 'objek' => 'Laboratorium Komputer',
                'ruangan_id' => $ruangan['LAB-KOM']->id, 'tanggal' => now()->subDays(3), 'tipe' => 'rutin',
                'uraian' => 'Servis AC dan pembersihan jaringan listrik', 'pelaksana' => 'Teknisi Sekolah',
                'biaya' => 600000, 'status' => 'proses', 'user_id' => $admin->id,
            ]);
            Pemeliharaan::create([
                'nomor' => 'PML-' . now()->format('Ym') . '-0003', 'jenis' => 'alat_pembelajaran', 'objek' => 'Proyektor',
                'inventaris_id' => Inventaris::where('kode', 'INV-0003')->value('id'),
                'ruangan_id' => $ruangan['R-02']->id, 'tanggal' => now()->addDays(5), 'tipe' => 'rutin',
                'uraian' => 'Pembersihan lensa dan filter udara', 'status' => 'dijadwalkan', 'user_id' => $admin->id,
            ]);
        }
        // Servis berkala: AC lab tiap 90 hari, proyektor tiap 180 hari
        Pemeliharaan::where('objek', 'Laboratorium Komputer')->whereNull('interval_hari')->update(['interval_hari' => 90]);
        Pemeliharaan::where('objek', 'Proyektor')->whereNull('interval_hari')->update(['interval_hari' => 180]);

        // Riwayat pencatatan awal untuk aset yang belum punya riwayat
        Inventaris::doesntHave('riwayat')->get()->each(fn ($inv) => RiwayatInventaris::create([
            'inventaris_id' => $inv->id, 'tanggal' => $inv->created_at->toDateString(), 'jenis' => 'pencatatan',
            'ruangan_tujuan_id' => $inv->ruangan_id, 'kondisi_tujuan' => $inv->kondisi, 'jumlah' => $inv->jumlah,
            'keterangan' => 'Aset dicatat ke dalam inventaris', 'user_id' => $admin->id,
        ]));

        // Contoh peminjaman
        if (Peminjaman::count() === 0) {
            $proyektor = Inventaris::where('kode', 'INV-0003')->first();
            $p1 = Peminjaman::create([
                'nomor' => 'PJM-' . now()->format('Ym') . '-0001', 'tipe' => 'barang', 'peminjam' => 'Siti Rahma, S.Pd',
                'kategori_peminjam' => 'guru', 'unit' => 'X-1', 'keperluan' => 'Presentasi pembelajaran Biologi',
                'mulai' => today()->setTime(7, 30), 'selesai' => today()->setTime(12, 0), 'status' => 'dipinjam',
                'disetujui_oleh' => $admin->id, 'disetujui_pada' => now()->subDay(), 'dipinjam_pada' => today()->setTime(7, 30),
                'user_id' => $admin->id,
            ]);
            $p1->detail()->create(['inventaris_id' => $proyektor->id, 'jumlah' => 1]);

            Peminjaman::create([
                'nomor' => 'PJM-' . now()->format('Ym') . '-0002', 'tipe' => 'ruang', 'ruangan_id' => $ruangan['LAB-KOM']->id,
                'peminjam' => 'OSIS', 'kategori_peminjam' => 'siswa', 'unit' => 'OSIS', 'kontak' => '0812xxxx',
                'keperluan' => 'Pelatihan desain grafis anggota OSIS',
                'mulai' => today()->addDays(2)->setTime(13, 0), 'selesai' => today()->addDays(2)->setTime(15, 30),
                'status' => 'diajukan', 'user_id' => $admin->id,
            ]);
        }

        // Contoh peminjaman tambahan: booking ruang hari ini, keterlambatan, riwayat
        $pinjam = function (string $keperluan, array $atribut, array $barang = []) use ($admin) {
            if (Peminjaman::where('keperluan', $keperluan)->exists()) {
                return;
            }
            $p = Peminjaman::create($atribut + ['nomor' => nomor_dokumen(Peminjaman::class, 'PJM'), 'keperluan' => $keperluan, 'user_id' => $admin->id]);
            $p->detail()->createMany($barang);
        };
        $setuju = ['disetujui_oleh' => $admin->id, 'disetujui_pada' => now()->subDays(2)];
        $pinjam('Praktikum TIK kelas X', $setuju + ['tipe' => 'ruang', 'ruangan_id' => $ruangan['LAB-KOM']->id, 'peminjam' => 'Bu Sari', 'kategori_peminjam' => 'guru', 'unit' => 'Guru TIK',
            'mulai' => today()->setTime(7, 0), 'selesai' => today()->setTime(9, 0), 'status' => 'dipinjam', 'dipinjam_pada' => today()->setTime(7, 0)]);
        $pinjam('Praktikum Kimia', $setuju + ['tipe' => 'ruang', 'ruangan_id' => $ruangan['LAB-IPA']->id, 'peminjam' => 'Pak Sigit', 'kategori_peminjam' => 'guru', 'unit' => 'Guru Kimia',
            'mulai' => today()->setTime(13, 0), 'selesai' => today()->setTime(15, 0), 'status' => 'disetujui']);
        $pinjam('Remedial Fisika', ['tipe' => 'ruang', 'ruangan_id' => $ruangan['R-02']->id, 'peminjam' => 'Bu Wati', 'kategori_peminjam' => 'guru', 'unit' => 'Guru Fisika',
            'mulai' => today()->setTime(15, 30), 'selesai' => today()->setTime(17, 30), 'status' => 'diajukan']);
        $pinjam('Pembelajaran kelas XI', $setuju + ['tipe' => 'barang', 'peminjam' => 'Bu Wati', 'kategori_peminjam' => 'guru', 'unit' => 'Guru Fisika',
            'mulai' => today()->subDays(3)->setTime(8, 0), 'selesai' => today()->subDay()->setTime(14, 0), 'status' => 'dipinjam', 'dipinjam_pada' => today()->subDays(3)->setTime(8, 0)],
            [['inventaris_id' => Inventaris::where('kode', 'INV-0005')->value('id'), 'jumlah' => 2]]);
        $pinjam('Dokumentasi upacara bendera', $setuju + ['tipe' => 'barang', 'peminjam' => 'Dika Ramadhan', 'kategori_peminjam' => 'siswa', 'unit' => 'XII IPA 1',
            'mulai' => today()->subDays(10)->setTime(7, 0), 'selesai' => today()->subDays(10)->setTime(10, 0), 'status' => 'dikembalikan',
            'dipinjam_pada' => today()->subDays(10)->setTime(7, 0), 'dikembalikan_pada' => today()->subDays(10)->setTime(9, 45)],
            [['inventaris_id' => Inventaris::where('kode', 'INV-0007')->value('id'), 'jumlah' => 1, 'kondisi_kembali' => 'baik']]);
        $pinjam('Rapat koordinasi OSIS', $setuju + ['tipe' => 'ruang', 'ruangan_id' => $ruangan['PERPUS']->id, 'peminjam' => 'Bu Lestari', 'kategori_peminjam' => 'guru', 'unit' => 'Wali Kelas XA',
            'mulai' => today()->subDays(6)->setTime(9, 0), 'selesai' => today()->subDays(6)->setTime(11, 0), 'status' => 'dikembalikan',
            'dipinjam_pada' => today()->subDays(6)->setTime(9, 0), 'dikembalikan_pada' => today()->subDays(6)->setTime(12, 30)]);

        // Teknisi
        $tek = [];
        foreach ([
            ['Pak Hartono', 'Teknisi Elektronik', 'internal', '0812-7000-1111'],
            ['Pak Doni', 'Teknisi IT/Komputer', 'internal', '0812-7000-2222'],
            ['Pak Bambang', 'Teknisi Sipil/Bangunan', 'internal', '0812-7000-3333'],
        ] as [$nama, $keahlian, $jenis, $telp]) {
            $tek[$nama] = \App\Models\Teknisi::firstOrCreate(['nama' => $nama], ['keahlian' => $keahlian, 'jenis' => $jenis, 'telepon' => $telp, 'aktif' => true]);
        }
        Pemeliharaan::where('pelaksana', 'Teknisi Sekolah')->whereNull('teknisi_id')->update(['teknisi_id' => $tek['Pak Bambang']->id]);

        // Contoh laporan kerusakan & jadwal rutin
        $pml = function (string $uraian, array $atribut) use ($admin) {
            if (! Pemeliharaan::where('uraian', $uraian)->exists()) {
                Pemeliharaan::create($atribut + ['nomor' => nomor_dokumen(Pemeliharaan::class, 'PML'), 'uraian' => $uraian, 'biaya' => $atribut['biaya'] ?? 0, 'user_id' => $admin->id]);
            }
        };
        $proyektor = Inventaris::where('kode', 'INV-0003')->first();
        $pc = Inventaris::where('kode', 'INV-0004')->first();
        $pml('Lampu mati, tidak menyala', ['tipe' => 'perbaikan', 'jenis' => 'alat_pembelajaran', 'objek' => $proyektor->nama, 'inventaris_id' => $proyektor->id,
            'ruangan_id' => $proyektor->ruangan_id, 'tanggal' => today()->subDays(2), 'dilaporkan_oleh' => 'Bu Wati', 'prioritas' => 'tinggi',
            'status' => 'proses', 'teknisi_id' => $tek['Pak Hartono']->id, 'mulai_dikerjakan' => now()->subDay()]);
        $pml('Freon habis, tidak dingin', ['tipe' => 'perbaikan', 'jenis' => 'ruang_lab', 'objek' => 'AC Ruang Lab Komputer', 'ruangan_id' => $ruangan['LAB-KOM']->id,
            'tanggal' => today()->subDay(), 'dilaporkan_oleh' => 'Bu Sari', 'prioritas' => 'darurat', 'status' => 'dilaporkan']);
        $pml('Hard disk bermasalah', ['tipe' => 'perbaikan', 'jenis' => 'alat_pembelajaran', 'objek' => $pc->nama, 'inventaris_id' => $pc->id,
            'ruangan_id' => $pc->ruangan_id, 'tanggal' => today()->subDays(5), 'dilaporkan_oleh' => 'Admin Lab', 'prioritas' => 'sedang', 'status' => 'selesai',
            'teknisi_id' => $tek['Pak Doni']->id, 'mulai_dikerjakan' => now()->subDays(4), 'tanggal_selesai' => today()->subDays(3),
            'tindakan' => 'Ganti SSD 256GB dan instal ulang sistem', 'biaya' => 450000, 'kondisi_setelah' => 'baik']);
        $pml('Kabel mikrofon putus', ['tipe' => 'perbaikan', 'jenis' => 'gedung', 'objek' => 'Mikrofon Aula', 'tanggal' => today(),
            'dilaporkan_oleh' => 'OSIS', 'prioritas' => 'rendah', 'status' => 'dilaporkan']);
        $pml('Servis AC semua kelas', ['tipe' => 'rutin', 'jenis' => 'gedung', 'objek' => '24 unit AC Gedung A & B', 'tanggal' => today()->addDays(4),
            'interval_hari' => 90, 'status' => 'dijadwalkan', 'teknisi_id' => $tek['Pak Bambang']->id]);
        $pml('Update software lab', ['tipe' => 'rutin', 'jenis' => 'ruang_lab', 'objek' => '30 unit PC Lab Komputer', 'ruangan_id' => $ruangan['LAB-KOM']->id,
            'tanggal' => today()->addDays(9), 'interval_hari' => 180, 'status' => 'dijadwalkan', 'teknisi_id' => $tek['Pak Doni']->id]);
        $pml('Cek instalasi listrik', ['tipe' => 'rutin', 'jenis' => 'gedung', 'objek' => 'Gedung A & B', 'tanggal' => today()->addDays(17),
            'interval_hari' => 365, 'status' => 'dijadwalkan', 'teknisi_id' => $tek['Pak Hartono']->id]);

        // Akun Kepala Sekolah (penyetuju penghapusan / mutasi). Ganti password setelah login pertama.
        $kepsek = User::updateOrCreate(['email' => 'kepsek@sarpras.test'], [
            'name' => 'Kepala Sekolah', 'role' => 'kepsek', 'password' => Hash::make('password'),
        ]);

        // Contoh penghapusan & mutasi (dijalankan sekali)
        if (\App\Models\Penghapusan::count() === 0) {
            auth()->setUser($kepsek); // BA ditandatangani atas nama Kepala Sekolah
            $tu = $ruangan['TU'];
            $mesinKetik = Inventaris::create([
                'kode' => Inventaris::nextKode($kategori['Elektronik']->fresh()), 'nama' => 'Mesin Ketik Manual', 'kategori_id' => $kategori['Elektronik']->id,
                'ruangan_id' => $tu->id, 'merk' => 'Brother', 'tahun_perolehan' => 2005, 'sumber_dana' => 'APBD', 'harga' => 1500000,
                'jumlah' => 1, 'satuan' => 'unit', 'kondisi' => 'rusak_berat',
            ]);
            $buatHps = fn (Inventaris $inv, int $jml, string $alasan, string $ket, string $pengaju, int $hariLalu) => \App\Models\Penghapusan::create([
                'nomor' => nomor_dokumen(\App\Models\Penghapusan::class, 'HPS'), 'inventaris_id' => $inv->id, 'jumlah' => $jml,
                'tanggal' => today()->subDays($hariLalu), 'pengaju' => $pengaju, 'alasan' => $alasan, 'keterangan' => $ket,
                'metode' => 'dimusnahkan', 'nilai_buku' => $inv->nilai_buku_satuan * $jml, 'status' => 'diajukan', 'user_id' => $admin->id,
            ]);
            $buatHps($mesinKetik, 1, 'tidak_digunakan', 'Sudah tidak digunakan, usang', 'Ka. TU', 6)->setujui($kepsek, 'Disetujui, musnahkan sesuai prosedur');
            $buatHps(Inventaris::where('kode', 'INV-0006')->first(), 1, 'rusak_berat', 'Torso pecah di beberapa bagian, tidak ekonomis diperbaiki', 'Waka Sarpras', 2);
            $buatHps(Inventaris::where('kode', 'INV-0004')->first(), 2, 'tidak_ekonomis', 'Mainboard rusak, biaya perbaikan melebihi 50% harga baru', 'Admin Lab', 1);

            $kursi = Inventaris::where('kode', 'INV-0002')->first();
            $buatMts = fn (array $a) => \App\Models\MutasiAset::create($a + [
                'nomor' => nomor_dokumen(\App\Models\MutasiAset::class, 'MTS'), 'inventaris_id' => $kursi->id, 'ruangan_asal_id' => $kursi->ruangan_id,
                'tanggal' => today()->subDays(3), 'pengaju' => 'Waka Kurikulum', 'jenis' => 'antar_ruang', 'status' => 'diajukan', 'user_id' => $admin->id,
            ]);
            $buatMts(['jumlah' => 4, 'ruangan_tujuan_id' => $ruangan['R-02']->id, 'alasan' => 'Penambahan siswa kelas X-2', 'status' => 'disetujui',
                'disetujui_oleh' => $kepsek->id, 'disetujui_pada' => now()->subDays(2)])->laksanakan($kepsek, 'Wali Kelas X-2', today()->subDay()->toDateString());
            $buatMts(['jumlah' => 2, 'ruangan_tujuan_id' => $ruangan['PERPUS']->id, 'alasan' => 'Kursi tambahan ruang baca']);
            $buatMts(['jumlah' => 3, 'jenis' => 'antar_unit', 'unit_tujuan' => 'SD Negeri 3 (hibah)', 'alasan' => 'Hibah kursi berlebih ke sekolah mitra',
                'status' => 'disetujui', 'disetujui_oleh' => $kepsek->id, 'disetujui_pada' => now()->subDay()]);
            auth()->forgetUser();
        }

        // Contoh pengadaan
        if (Pengadaan::count() === 0) {
            $pg = Pengadaan::create([
                'nomor' => 'PGD-' . now()->format('Ym') . '-0001', 'tanggal' => today()->subDays(2), 'pengaju' => 'Kepala Lab IPA',
                'unit' => 'Laboratorium IPA', 'judul' => 'Pengadaan alat praktikum IPA semester genap', 'sumber_dana' => 'BOS',
                'alasan' => 'Mikroskop kurang untuk praktikum satu kelas penuh', 'status' => 'diajukan', 'user_id' => $admin->id,
            ]);
            $pg->detail()->createMany([
                ['jenis' => 'inventaris', 'nama_barang' => 'Mikroskop Binokuler', 'kategori_id' => $kategori['Alat Laboratorium']->id, 'jumlah' => 5, 'satuan' => 'unit', 'harga_estimasi' => 3500000],
                ['jenis' => 'bhp', 'nama_barang' => 'Kaca Preparat', 'jumlah' => 10, 'satuan' => 'kotak', 'harga_estimasi' => 45000],
            ]);
        }

        // Supplier
        $sup = [];
        foreach ([
            ['PT Sumber Tekno', 'Elektronik & IT', 'Rudi Hartono', '0812-3456-7801'],
            ['CV Maju Jaya Furniture', 'Furnitur & Mebel', 'Siti Aminah', '0813-2222-4455'],
            ['UD Alat Tulis Pratama', 'ATK & Perlengkapan', 'Agus Pratama', '0857-1111-2233'],
        ] as [$nama, $bidang, $kontak, $telp]) {
            $sup[$nama] = Supplier::firstOrCreate(['nama' => $nama], ['bidang' => $bidang, 'kontak_person' => $kontak, 'telepon' => $telp, 'aktif' => true]);
        }

        // Contoh pengajuan dengan berbagai status
        $buat = function (string $judul, array $atribut, array $barang) use ($admin) {
            if (Pengadaan::where('judul', $judul)->exists()) {
                return null;
            }
            $p = Pengadaan::create($atribut + ['nomor' => nomor_dokumen(Pengadaan::class, 'PGD'), 'judul' => $judul, 'sumber_dana' => 'BOS', 'user_id' => $admin->id]);
            $p->detail()->createMany($barang);
            return $p;
        };
        $buat('AC ruang Lab Komputer', [
            'tanggal' => today()->subDays(1), 'pengaju' => 'Pak Budi', 'unit' => 'Waka Sarpras', 'prioritas' => 'mendesak',
            'dibutuhkan_tanggal' => today()->addDays(14), 'alasan' => 'Untuk Lab Komputer 2, suhu ruang tinggi', 'status' => 'diajukan', 'supplier_id' => $sup['PT Sumber Tekno']->id,
        ], [['jenis' => 'inventaris', 'nama_barang' => 'AC Split Daikin 1 PK', 'kategori_id' => $kategori['Elektronik']->id, 'jumlah' => 2, 'satuan' => 'unit', 'harga_estimasi' => 4900000]]);
        $buat('Laptop pengganti unit rusak', [
            'tanggal' => today()->subDays(3), 'pengaju' => 'Bu Sari', 'unit' => 'Kepala Lab', 'prioritas' => 'tinggi', 'status' => 'disetujui',
            'disetujui_oleh' => $admin->id, 'disetujui_pada' => now()->subDays(2), 'supplier_id' => $sup['PT Sumber Tekno']->id, 'dibutuhkan_tanggal' => today()->addDays(7),
        ], [['jenis' => 'inventaris', 'nama_barang' => 'Laptop Lenovo IdeaPad', 'kategori_id' => $kategori['Elektronik']->id, 'jumlah' => 5, 'satuan' => 'unit', 'harga_estimasi' => 8500000]]);
        $buat('Papan tulis kelas 10', [
            'tanggal' => today()->subDays(6), 'pengaju' => 'Bu Lina', 'unit' => 'Sarana', 'prioritas' => 'rendah', 'status' => 'ditolak',
            'disetujui_oleh' => $admin->id, 'disetujui_pada' => now()->subDays(5), 'catatan_persetujuan' => 'Ditunda ke anggaran semester depan', 'alasan' => 'Kelas 10A, 10B, 10C',
        ], [['jenis' => 'inventaris', 'nama_barang' => 'Papan Tulis Whiteboard', 'kategori_id' => $kategori['Mebel']->id, 'jumlah' => 3, 'satuan' => 'unit', 'harga_estimasi' => 750000]]);

        // Satu pengadaan yang sudah selesai diterima lengkap dengan BAST
        $kursi = $buat('Kursi siswa kelas baru', [
            'tanggal' => today()->subDays(8), 'pengaju' => 'Pak Eko', 'unit' => 'Kurikulum', 'prioritas' => 'sedang', 'status' => 'selesai',
            'disetujui_oleh' => $admin->id, 'disetujui_pada' => now()->subDays(7), 'supplier_id' => $sup['CV Maju Jaya Furniture']->id, 'alasan' => 'Penambahan kelas baru',
        ], [['jenis' => 'inventaris', 'nama_barang' => 'Kursi Siswa Plastik', 'kategori_id' => $kategori['Mebel']->id, 'jumlah' => 40, 'satuan' => 'unit', 'harga_estimasi' => 200000, 'jumlah_diterima' => 40]]);
        if ($kursi) {
            $d = $kursi->detail()->first();
            $pn = $kursi->penerimaan()->create([
                'nomor' => nomor_dokumen(\App\Models\Penerimaan::class, 'BAST'), 'tanggal' => today()->subDays(2), 'penerima' => 'Administrator',
                'supplier_id' => $sup['CV Maju Jaya Furniture']->id, 'pemasok' => 'CV Maju Jaya Furniture', 'no_faktur' => 'MJ/INV/0815',
                'penilaian' => 5, 'ruangan_id' => $ruangan['R-02']->id, 'user_id' => $admin->id,
            ]);
            $inv = Inventaris::create([
                'kode' => Inventaris::nextKode($kategori['Mebel']->fresh()), 'nama' => 'Kursi Siswa Plastik', 'kategori_id' => $kategori['Mebel']->id,
                'ruangan_id' => $ruangan['R-02']->id, 'tahun_perolehan' => now()->year, 'sumber_dana' => 'BOS', 'harga' => 200000,
                'jumlah' => 40, 'satuan' => 'unit', 'kondisi' => 'baik', 'keterangan' => "Pengadaan {$kursi->nomor} dari CV Maju Jaya Furniture",
            ]);
            RiwayatInventaris::create([
                'inventaris_id' => $inv->id, 'tanggal' => today()->subDays(2), 'jenis' => 'pengadaan', 'ruangan_tujuan_id' => $inv->ruangan_id,
                'kondisi_tujuan' => 'baik', 'jumlah' => 40, 'keterangan' => "Diterima melalui {$pn->nomor} ({$kursi->nomor})", 'user_id' => $admin->id,
            ]);
            $pn->detail()->create(['pengadaan_detail_id' => $d->id, 'jumlah' => 40, 'harga_satuan' => 200000, 'inventaris_id' => $inv->id]);
        }
    }
}
