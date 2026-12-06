<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengadaanDetail extends Model
{
    protected $table = 'pengadaan_detail';
    protected $fillable = [
        'pengadaan_id', 'jenis', 'nama_barang', 'kategori_id', 'barang_id', 'spesifikasi',
        'jumlah', 'satuan', 'harga_estimasi', 'jumlah_diterima',
    ];

    public const JENIS = ['inventaris' => 'Aset / Inventaris', 'bhp' => 'Barang Habis Pakai'];

    public function pengadaan()
    {
        return $this->belongsTo(Pengadaan::class);
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class);
    }

    public function barang()
    {
        return $this->belongsTo(BarangHabisPakai::class, 'barang_id');
    }

    public function getSisaAttribute(): int
    {
        return max(0, $this->jumlah - $this->jumlah_diterima);
    }
}
