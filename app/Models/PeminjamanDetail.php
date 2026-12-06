<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeminjamanDetail extends Model
{
    protected $table = 'peminjaman_detail';
    protected $fillable = ['peminjaman_id', 'inventaris_id', 'jumlah', 'kondisi_kembali', 'keterangan'];

    public function peminjaman()
    {
        return $this->belongsTo(Peminjaman::class);
    }

    public function inventaris()
    {
        return $this->belongsTo(Inventaris::class)->withTrashed();
    }
}
