<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Lokasi dan bentuk 3D gedung. Ruangan terhubung lewat nama gedung (ruangan.gedung). */
class Gedung extends Model
{
    protected $table = 'gedung';
    protected $fillable = ['nama', 'latitude', 'longitude', 'denah', 'jumlah_lantai', 'tinggi_lantai', 'warna', 'warna_dinding', 'warna_atap', 'keterangan'];

    protected $attributes = ['jumlah_lantai' => 1, 'tinggi_lantai' => 3.5, 'warna' => '#2563eb'];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'denah' => 'array',
        'tata_denah' => 'array',
        'ubah_dinding' => 'array',
        'jumlah_lantai' => 'integer',
        'tinggi_lantai' => 'float',
    ];

    /** Bentuk nama untuk mencocokkan gedung dengan ruangan tanpa peduli huruf besar/kecil. */
    public static function kunci(?string $nama): string
    {
        return mb_strtolower(trim((string) $nama));
    }
}
