<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    protected $table = 'supplier';
    protected $fillable = ['nama', 'bidang', 'kontak_person', 'telepon', 'email', 'alamat', 'npwp', 'aktif', 'catatan'];
    protected $casts = ['aktif' => 'boolean'];

    public function penerimaan()
    {
        return $this->hasMany(Penerimaan::class);
    }

    public function pengadaan()
    {
        return $this->hasMany(Pengadaan::class);
    }

    /** Nilai rata-rata dari penilaian saat penerimaan barang (1–5). */
    public function getRatingAttribute(): ?float
    {
        $avg = $this->penerimaan_avg_penilaian ?? $this->penerimaan()->avg('penilaian');
        return $avg ? round((float) $avg, 1) : null;
    }

    public function scopeDenganStatistik($q)
    {
        return $q->withCount('penerimaan')->withAvg('penerimaan', 'penilaian');
    }
}
