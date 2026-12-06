# SARPRAS Sekolah

Sistem Informasi Sarana & Prasarana berbasis **Laravel 12** (PHP 8.3, MySQL, Bootstrap 5).

## Fitur

| No | Modul | Isi |
|----|-------|-----|
| 1 | **Inventaris Barang** | Data aset tetap: kode, kategori, ruangan, merk, tahun perolehan, sumber dana, harga, jumlah, kondisi (baik / rusak ringan / rusak berat). Master kategori & ruangan. |
| 2 | **Stok Opname Barang Habis Pakai** | Data barang + stok minimum, transaksi barang masuk/keluar (kartu stok), stok opname (draft → final). Saat final, stok sistem otomatis disesuaikan dengan stok fisik dan tercatat sebagai mutasi "penyesuaian". |
| 3 | **Pemeliharaan** | Pemeliharaan **gedung**, **alat pembelajaran** (bisa ditautkan ke barang inventaris), dan **ruang lab**. Tipe rutin/perbaikan, status dijadwalkan/proses/selesai, pelaksana, biaya. |
| 4 | **Info Laporan** | Laporan inventaris (rekap per kategori & kondisi, nilai aset), laporan stok BHP (stok awal, masuk, keluar, penyesuaian, stok akhir per periode), berita acara stok opname, laporan pemeliharaan (rekap per jenis & biaya). Semua laporan bisa **dicetak / disimpan PDF** dan **diekspor ke Excel (CSV)**. |

### Fitur lanjutan

| Modul | Isi |
|-------|-----|
| **Inventarisasi & Kode QR** | Setiap aset punya QR (cetak label A4, 3 kolom). QR membuka halaman publik `/aset/{kode}` berisi lokasi & kondisi (tanpa harga). Mutasi aset (pindah ruang / ubah kondisi, bisa sebagian unit → data dipecah dengan kode baru) dan riwayat mutasi lengkap per aset. |
| **Sirkulasi Peminjaman** | Peminjaman barang & ruang: pengajuan → persetujuan admin → serah terima → pengembalian (kondisi per barang). Cek bentrok jadwal ruang & ketersediaan unit barang otomatis, penanda terlambat, jadwal mingguan, cetak bukti. Barang kembali rusak otomatis dibuatkan tiket perbaikan. |
| **Pemeliharaan & Pengadaan** | Servis berkala (interval hari) otomatis menjadwalkan servis berikutnya saat selesai; halaman jadwal (terlambat / proses / akan datang). Pengadaan: pengajuan multi-barang → persetujuan admin → penerimaan bertahap (BAST); aset otomatis masuk inventaris, barang habis pakai menambah stok. |
| **Pelaporan** | Tambahan: Kartu Inventaris Ruangan (KIR), mutasi aset, peminjaman, pengadaan, dan **Rekapitulasi Sarpras untuk Evaluasi & Akreditasi** (kondisi per kategori & ruang, kelayakan ruang, pemeliharaan, pemanfaatan, pengadaan, persediaan). Semua siap cetak/PDF dan CSV. |
| **Peta 3D Gedung** | Masukkan NPSN sekolah atau titik koordinat untuk melihat lokasi dan bangunannya dalam 3D di atas foto satelit (Esri World Imagery). Dari NPSN, bangunan sekolah dipilih otomatis (nama & koordinat dari portal Data Referensi Kemendikdasmen). Rekap Sarana & Prasarana sekolah (ruang kelas, perpustakaan, laboratorium beserta kondisinya, dari data terbuka "Sekolah Kita" Kemendikdasmen) ikut ditampilkan dan bisa langsung dijadikan ruangan berperabot di gedungnya; ruang kantor, UKS, toilet, dan kantin diisi perkiraan yang bisa diubah. Gedung bisa disalin bentuknya dari peta atau digambar sendiri, lalu diklik untuk melihat ruangan per lantai. Perlu koneksi internet. |
| **Isi Gedung & Ruangan 3D** | Gedung 3D dengan bentuk dan jumlah lantai sesuai peta, yang bisa diputar, digeser, diperbesar, dan dibuka per lantai. Isi ruangan (meja, kursi, komputer, dll.) tersusun otomatis dari inventaris lalu bisa ditata sendiri. Warna dinding, atap genteng, serta lis & tiang bisa dipilih langsung di halaman gedung 3D atau di formulir gedung. Model dan tekstur 3D dimuat dari Poly Haven (CC0), perlu koneksi internet. |

Persetujuan peminjaman & pengadaan hanya dapat dilakukan akun ber-role `admin`.

Dashboard menampilkan ringkasan aset, stok menipis, pemeliharaan terbaru, daftar "Perlu tindakan", penggunaan hari ini, dan jadwal servis 14 hari.

## Instalasi (Laragon)

```bash
composer install
cp .env.example .env        # lalu atur DB_DATABASE=sarpras, DB_USERNAME=root
php artisan key:generate
php artisan migrate --seed
```

Buka melalui Laragon di `http://sarpras.test` (klik **Reload** di Laragon agar virtual host terbentuk)
atau jalankan `php artisan serve` lalu buka `http://localhost:8000`.

## Akun awal (dari seeder)

Dibuat oleh `database/seeders/DatabaseSeeder.php`: `admin@sarpras.test` dan `petugas@sarpras.test`,
password lihat di seeder. **Segera ganti password** sebelum dipakai sungguhan.

## Struktur penting

- `app/Http/Controllers` — `InventarisController`, `BarangHabisPakaiController` (termasuk mutasi stok), `StokOpnameController`, `PemeliharaanController`, `LaporanController`
- `app/Models` — `Inventaris`, `Kategori`, `Ruangan`, `BarangHabisPakai`, `MutasiStok`, `StokOpname`, `StokOpnameDetail`, `Pemeliharaan`
- `resources/views` — tampilan Blade per modul, `layouts/print.blade.php` untuk format cetak
- `tests/Feature/SarprasTest.php` — uji otomatis (`php artisan test`)
