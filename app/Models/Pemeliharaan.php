<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Pemeliharaan extends Model
{
    protected $table = 'pemeliharaan';
    protected $fillable = [
        'nomor', 'jenis', 'objek', 'ruangan_id', 'inventaris_id', 'tanggal', 'tanggal_selesai', 'mulai_dikerjakan',
        'tipe', 'interval_hari', 'lanjutan_id', 'uraian', 'tindakan', 'pelaksana', 'teknisi_id', 'dilaporkan_oleh', 'prioritas',
        'biaya', 'kondisi_setelah', 'status', 'user_id',
    ];
    protected $casts = ['tanggal' => 'date', 'tanggal_selesai' => 'date', 'mulai_dikerjakan' => 'datetime', 'biaya' => 'decimal:2'];

    public const JENIS = [
        'gedung' => 'Gedung',
        'alat_pembelajaran' => 'Alat Pembelajaran',
        'ruang_lab' => 'Ruang Laboratorium',
    ];

    public const TIPE = [
        'rutin' => 'Rutin / Terjadwal',
        'perbaikan' => 'Perbaikan Kerusakan',
    ];

    public const STATUS = [
        'dilaporkan' => 'Baru Dilaporkan',
        'dijadwalkan' => 'Dijadwalkan',
        'proses' => 'Dalam Proses',
        'selesai' => 'Selesai',
    ];

    public const STATUS_SINGKAT = ['dilaporkan' => 'Baru', 'dijadwalkan' => 'Terjadwal', 'proses' => 'Proses', 'selesai' => 'Selesai'];

    public const WARNA_STATUS = ['dilaporkan' => 'danger', 'dijadwalkan' => 'secondary', 'proses' => 'warning', 'selesai' => 'success'];

    /** Status yang masih butuh penanganan. */
    public const STATUS_AKTIF = ['dilaporkan', 'dijadwalkan', 'proses'];

    public const PRIORITAS = ['rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi' => 'Tinggi', 'darurat' => 'Darurat'];

    public const WARNA_PRIORITAS = ['rendah' => 'secondary', 'sedang' => 'info', 'tinggi' => 'warning', 'darurat' => 'danger'];

    public function lanjutan()
    {
        return $this->belongsTo(Pemeliharaan::class, 'lanjutan_id');
    }

    public function ruangan()
    {
        return $this->belongsTo(Ruangan::class);
    }

    public function inventaris()
    {
        return $this->belongsTo(Inventaris::class)->withTrashed();
    }

    public function teknisi()
    {
        return $this->belongsTo(Teknisi::class);
    }

    public function dokumentasi()
    {
        return $this->hasMany(Dokumentasi::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeKerusakanAktif(Builder $q): Builder
    {
        return $q->where('tipe', 'perbaikan')->whereIn('status', self::STATUS_AKTIF);
    }

    /** Urutkan dari prioritas tertinggi. */
    public function scopeUrutPrioritas(Builder $q): Builder
    {
        return $q->orderByRaw("CASE prioritas WHEN 'darurat' THEN 1 WHEN 'tinggi' THEN 2 WHEN 'sedang' THEN 3 ELSE 4 END");
    }

    public function getTerlambatAttribute(): bool
    {
        return $this->status === 'dijadwalkan' && $this->tanggal->lt(today());
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    public function getTipeLabelAttribute(): string
    {
        return self::TIPE[$this->tipe] ?? $this->tipe;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    /** Nama pelaksana: teknisi terdaftar, atau teks pelaksana lama. */
    public function getNamaTeknisiAttribute(): ?string
    {
        return $this->teknisi?->nama ?? $this->pelaksana;
    }

    /** Lama pengerjaan sampai selesai (mis. "2 hari"). */
    public function getLamaPengerjaanAttribute(): ?string
    {
        if (! $this->tanggal_selesai) {
            return null;
        }
        $hari = $this->tanggal->diffInDays($this->tanggal_selesai);
        return $hari < 1 ? 'hari yang sama' : (int) $hari . ' hari';
    }
}
