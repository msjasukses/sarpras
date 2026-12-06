<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kategori extends Model
{
    protected $table = 'kategori';
    protected $fillable = ['kode', 'nama', 'golongan', 'umur_ekonomis', 'ikon', 'warna', 'keterangan'];

    /** Umur ekonomis bawaan (tahun) per golongan bila kategori tidak mengisi. 0 = tidak disusutkan. */
    public const UMUR_BAWAAN = ['A' => 0, 'B' => 5, 'C' => 20, 'D' => 10, 'E' => 4, 'F' => 0];

    /** Golongan aset tetap mengikuti Kartu Inventaris Barang (KIB). */
    public const GOLONGAN = [
        'A' => 'KIB A · Tanah',
        'B' => 'KIB B · Peralatan dan Mesin',
        'C' => 'KIB C · Gedung dan Bangunan',
        'D' => 'KIB D · Jalan, Irigasi, dan Jaringan',
        'E' => 'KIB E · Aset Tetap Lainnya (buku, alat peraga, dll.)',
        'F' => 'KIB F · Konstruksi dalam Pengerjaan',
    ];

    public const WARNA = ['primary' => 'Biru', 'success' => 'Hijau', 'warning' => 'Kuning', 'danger' => 'Merah', 'info' => 'Toska', 'secondary' => 'Abu-abu', 'dark' => 'Gelap'];

    public const IKON = [
        'bi-laptop' => 'Elektronik / Komputer', 'bi-projector' => 'Proyektor / Multimedia', 'bi-lamp' => 'Mebel / Furnitur',
        'bi-eyedropper' => 'Alat Laboratorium', 'bi-easel' => 'Alat Peraga', 'bi-dribbble' => 'Alat Olahraga',
        'bi-book' => 'Buku', 'bi-building' => 'Gedung / Bangunan', 'bi-truck' => 'Kendaraan', 'bi-music-note-beamed' => 'Alat Musik',
        'bi-tools' => 'Perkakas', 'bi-box-seam' => 'Lainnya',
    ];

    public function inventaris()
    {
        return $this->hasMany(Inventaris::class);
    }

    public function getIkonClassAttribute(): string
    {
        return $this->ikon ?: 'bi-box-seam';
    }

    public function getWarnaClassAttribute(): string
    {
        return $this->warna ?: 'secondary';
    }

    public function getGolonganLabelAttribute(): string
    {
        return self::GOLONGAN[$this->golongan] ?? '-';
    }
}
