<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BarangHabisPakai extends Model
{
    protected $table = 'barang_habis_pakai';
    protected $fillable = ['kode', 'nama', 'satuan', 'stok', 'stok_minimum', 'harga_satuan', 'keterangan'];

    public function mutasi()
    {
        return $this->hasMany(MutasiStok::class, 'barang_id');
    }

    public static function nextKode(): string
    {
        $last = self::where('kode', 'like', 'BHP-%')->orderByRaw('LENGTH(kode) DESC')->orderByDesc('kode')->value('kode');
        $n = $last ? ((int) substr($last, 4)) + 1 : 1;
        return 'BHP-' . str_pad($n, 3, '0', STR_PAD_LEFT);
    }

    public function getStokMenipisAttribute(): bool
    {
        return $this->stok <= $this->stok_minimum;
    }
}
