<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MutasiStok extends Model
{
    protected $table = 'mutasi_stok';
    protected $fillable = ['barang_id', 'tanggal', 'jenis', 'jumlah', 'stok_akhir', 'keterangan', 'stok_opname_id', 'user_id'];
    protected $casts = ['tanggal' => 'date'];

    public const JENIS = [
        'masuk' => 'Barang Masuk',
        'keluar' => 'Barang Keluar',
        'penyesuaian' => 'Penyesuaian Opname',
    ];

    public function barang()
    {
        return $this->belongsTo(BarangHabisPakai::class, 'barang_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
