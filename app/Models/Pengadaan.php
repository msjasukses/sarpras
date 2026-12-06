<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pengadaan extends Model
{
    protected $table = 'pengadaan';
    protected $fillable = [
        'nomor', 'tanggal', 'pengaju', 'unit', 'judul', 'alasan', 'sumber_dana', 'prioritas', 'dibutuhkan_tanggal', 'supplier_id',
        'status', 'disetujui_oleh', 'disetujui_pada', 'catatan_persetujuan', 'user_id',
    ];
    protected $casts = ['tanggal' => 'date', 'dibutuhkan_tanggal' => 'date', 'disetujui_pada' => 'datetime'];

    public const STATUS = [
        'diajukan' => 'Menunggu Persetujuan',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
        'sebagian' => 'Diterima Sebagian',
        'selesai' => 'Selesai Diterima',
    ];

    /** Label singkat untuk pill status di tabel. */
    public const STATUS_SINGKAT = ['diajukan' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'sebagian' => 'Diterima', 'selesai' => 'Selesai'];

    public const WARNA = ['diajukan' => 'warning', 'disetujui' => 'success', 'ditolak' => 'danger', 'sebagian' => 'primary', 'selesai' => 'success'];

    public const PRIORITAS = ['rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi' => 'Tinggi', 'mendesak' => 'Mendesak'];

    public const WARNA_PRIORITAS = ['rendah' => 'secondary', 'sedang' => 'info', 'tinggi' => 'warning', 'mendesak' => 'danger'];

    public function detail()
    {
        return $this->hasMany(PengadaanDetail::class);
    }

    public function penerimaan()
    {
        return $this->hasMany(Penerimaan::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function dokumentasi()
    {
        return $this->hasMany(Dokumentasi::class);
    }

    public function penyetuju()
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function getTotalEstimasiAttribute(): float
    {
        return (float) $this->detail->sum(fn ($d) => $d->jumlah * $d->harga_estimasi);
    }

    /** Ringkasan nama barang untuk tabel: barang pertama + jumlah barang lain. */
    public function getRingkasanBarangAttribute(): string
    {
        $pertama = $this->detail->first();
        if (! $pertama) {
            return $this->judul;
        }
        return $pertama->nama_barang . ($this->detail->count() > 1 ? ' +' . ($this->detail->count() - 1) . ' barang' : '');
    }

    public function getRingkasanQtyAttribute(): string
    {
        $d = $this->detail;
        return $d->count() === 1 ? $d->first()->jumlah . ' ' . $d->first()->satuan : $d->sum('jumlah') . ' item';
    }

    public function bisaDiterima(): bool
    {
        return in_array($this->status, ['disetujui', 'sebagian']);
    }
}
