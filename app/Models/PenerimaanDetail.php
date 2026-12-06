<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenerimaanDetail extends Model
{
    protected $table = 'penerimaan_detail';
    protected $fillable = ['penerimaan_id', 'pengadaan_detail_id', 'jumlah', 'harga_satuan', 'inventaris_id', 'barang_id'];

    public function penerimaan()
    {
        return $this->belongsTo(Penerimaan::class);
    }

    public function pengadaanDetail()
    {
        return $this->belongsTo(PengadaanDetail::class);
    }

    public function inventaris()
    {
        return $this->belongsTo(Inventaris::class)->withTrashed();
    }

    public function barang()
    {
        return $this->belongsTo(BarangHabisPakai::class, 'barang_id');
    }
}
