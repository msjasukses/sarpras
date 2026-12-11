<?php

namespace Database\Seeders;

use App\Models\Kategori;
use App\Models\Ruangan;
use App\Models\Supplier;
use App\Models\Teknisi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Data contoh: hanya user, kategori, dan data referensi (ruangan, supplier, teknisi).
     * Data transaksi (inventaris, BHP, peminjaman, pemeliharaan, pengadaan, dst.) diisi lewat aplikasi.
     */
    public function run(): void
    {
        // Akun default (ganti password setelah login pertama)
        User::updateOrCreate(['email' => 'admin@sarpras.test'], [
            'name' => 'Administrator',
            'role' => 'admin',
            'password' => Hash::make('password'),
        ]);
        User::updateOrCreate(['email' => 'petugas@sarpras.test'], [
            'name' => 'Petugas Sarpras',
            'role' => 'petugas',
            'password' => Hash::make('password'),
        ]);
        // Akun Kepala Sekolah (penyetuju penghapusan / mutasi)
        User::updateOrCreate(['email' => 'kepsek@sarpras.test'], [
            'name' => 'Kepala Sekolah',
            'role' => 'kepsek',
            'password' => Hash::make('password'),
        ]);

        // Kategori & klasifikasi (kode, golongan, ikon, warna hanya mengisi yang masih kosong)
        $klasifikasi = [
            'Mebel' => ['FRN', 'B', 'bi-lamp', 'success'],
            'Elektronik' => ['ELK', 'B', 'bi-laptop', 'primary'],
            'Alat Peraga' => ['APR', 'E', 'bi-easel', 'warning'],
            'Alat Laboratorium' => ['LAB', 'B', 'bi-eyedropper', 'info'],
            'Alat Olahraga' => ['ORG', 'E', 'bi-dribbble', 'danger'],
            'Buku' => ['BKU', 'E', 'bi-book', 'secondary'],
        ];
        foreach ($klasifikasi as $nama => [$kode, $gol, $ikon, $warna]) {
            $k = Kategori::firstOrCreate(['nama' => $nama]);
            $k->update(array_filter(['kode' => $k->kode ?: $kode, 'golongan' => $k->golongan ?: $gol, 'ikon' => $k->ikon ?: $ikon, 'warna' => $k->warna ?: $warna]));
        }

        // Referensi: Ruangan
        foreach ([
            ['R-01', 'Kelas X-1', 'kelas', 'Gedung A', '1'],
            ['R-02', 'Kelas X-2', 'kelas', 'Gedung A', '1'],
            ['LAB-KOM', 'Laboratorium Komputer', 'lab', 'Gedung B', '2'],
            ['LAB-IPA', 'Laboratorium IPA', 'lab', 'Gedung B', '1'],
            ['TU', 'Ruang Tata Usaha', 'kantor', 'Gedung A', '1'],
            ['PERPUS', 'Perpustakaan', 'perpustakaan', 'Gedung C', '1'],
        ] as [$kode, $nama, $jenis, $gedung, $lantai]) {
            Ruangan::firstOrCreate(['kode' => $kode], compact('nama', 'jenis', 'gedung', 'lantai'));
        }

        // Referensi: Supplier
        foreach ([
            ['PT Sumber Tekno', 'Elektronik & IT', 'Rudi Hartono', '0812-3456-7801'],
            ['CV Maju Jaya Furniture', 'Furnitur & Mebel', 'Siti Aminah', '0813-2222-4455'],
            ['UD Alat Tulis Pratama', 'ATK & Perlengkapan', 'Agus Pratama', '0857-1111-2233'],
        ] as [$nama, $bidang, $kontak, $telp]) {
            Supplier::firstOrCreate(['nama' => $nama], ['bidang' => $bidang, 'kontak_person' => $kontak, 'telepon' => $telp, 'aktif' => true]);
        }

        // Referensi: Teknisi
        foreach ([
            ['Pak Hartono', 'Teknisi Elektronik', 'internal', '0812-7000-1111'],
            ['Pak Doni', 'Teknisi IT/Komputer', 'internal', '0812-7000-2222'],
            ['Pak Bambang', 'Teknisi Sipil/Bangunan', 'internal', '0812-7000-3333'],
        ] as [$nama, $keahlian, $jenis, $telp]) {
            Teknisi::firstOrCreate(['nama' => $nama], ['keahlian' => $keahlian, 'jenis' => $jenis, 'telepon' => $telp, 'aktif' => true]);
        }
    }
}
