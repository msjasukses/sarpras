<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatInventaris extends Model
{
    protected $table = 'riwayat_inventaris';
    protected $fillable = [
        'inventaris_id', 'tanggal', 'jenis', 'ruangan_asal_id', 'ruangan_tujuan_id',
        'kondisi_asal', 'kondisi_tujuan', 'jumlah', 'keterangan', 'user_id',
    ];
    protected $casts = ['tanggal' => 'date'];

    public const JENIS = [
        'pencatatan' => 'Pencatatan Awal',
        'pengadaan' => 'Penerimaan Pengadaan',
        'pindah' => 'Pindah Lokasi',
        'kondisi' => 'Perubahan Kondisi',
        'pecah' => 'Pemecahan Data (Sebagian Dipindah)',
        'koreksi' => 'Pembaruan Data',
        'mutasi' => 'Mutasi (Berita Acara)',
        'penghapusan' => 'Penghapusan Aset',
    ];

    public function inventaris()
    {
        return $this->belongsTo(Inventaris::class)->withTrashed();
    }

    public function ruanganAsal()
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_asal_id');
    }

    public function ruanganTujuan()
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_tujuan_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    /** Catat satu baris riwayat untuk sebuah aset. */
    public static function catat(Inventaris $inv, string $jenis, array $data = []): self
    {
        return self::create($data + [
            'inventaris_id' => $inv->id,
            'tanggal' => now()->toDateString(),
            'jenis' => $jenis,
            'jumlah' => $inv->jumlah,
            'user_id' => auth()->id(),
        ]);
    }
}
