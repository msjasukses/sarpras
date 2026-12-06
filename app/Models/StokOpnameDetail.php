<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StokOpnameDetail extends Model
{
    protected $table = 'stok_opname_detail';
    protected $fillable = ['stok_opname_id', 'barang_id', 'stok_sistem', 'stok_fisik', 'selisih', 'keterangan'];

    public function opname()
    {
        return $this->belongsTo(StokOpname::class, 'stok_opname_id');
    }

    public function barang()
    {
        return $this->belongsTo(BarangHabisPakai::class, 'barang_id');
    }
}
