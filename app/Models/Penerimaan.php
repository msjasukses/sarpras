<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Penerimaan extends Model
{
    protected $table = 'penerimaan';
    protected $fillable = ['nomor', 'pengadaan_id', 'tanggal', 'penerima', 'supplier_id', 'pemasok', 'no_faktur', 'penilaian', 'ruangan_id', 'catatan', 'user_id'];
    protected $casts = ['tanggal' => 'date'];

    public function pengadaan()
    {
        return $this->belongsTo(Pengadaan::class);
    }

    public function detail()
    {
        return $this->hasMany(PenerimaanDetail::class);
    }

    public function ruangan()
    {
        return $this->belongsTo(Ruangan::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function dokumentasi()
    {
        return $this->hasMany(Dokumentasi::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getNamaPemasokAttribute(): string
    {
        return $this->supplier?->nama ?? $this->pemasok ?? '-';
    }

    public function getNilaiAttribute(): float
    {
        return (float) $this->detail->sum(fn ($d) => $d->jumlah * $d->harga_satuan);
    }

    public function getRingkasanAttribute(): string
    {
        return $this->detail->map(fn ($d) => $d->jumlah . ' ' . ($d->pengadaanDetail?->nama_barang ?? '?'))->implode(', ');
    }
}
