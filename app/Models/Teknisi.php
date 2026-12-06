<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Teknisi extends Model
{
    protected $table = 'teknisi';
    protected $fillable = ['nama', 'keahlian', 'jenis', 'perusahaan', 'telepon', 'email', 'aktif', 'catatan'];
    protected $casts = ['aktif' => 'boolean'];

    public const JENIS = ['internal' => 'Teknisi Internal Sekolah', 'vendor' => 'Vendor / Pihak Luar'];

    public function pemeliharaan()
    {
        return $this->hasMany(Pemeliharaan::class);
    }

    /** Hitung beban kerja: tugas aktif & selesai. */
    public function scopeDenganBeban($q)
    {
        return $q->withCount([
            'pemeliharaan as tugas_aktif' => fn ($w) => $w->whereIn('status', ['dilaporkan', 'dijadwalkan', 'proses']),
            'pemeliharaan as tugas_proses' => fn ($w) => $w->where('status', 'proses'),
            'pemeliharaan as tugas_selesai' => fn ($w) => $w->where('status', 'selesai'),
        ]);
    }

    public function getInisialAttribute(): string
    {
        $kata = preg_split('/\s+/', trim($this->nama));
        return strtoupper(mb_substr($kata[0] ?? '?', 0, 1) . mb_substr($kata[1] ?? '', 0, 1));
    }

    public function getWarnaAttribute(): string
    {
        $warna = ['#2563eb', '#16a34a', '#f59e0b', '#7c3aed', '#db2777', '#0891b2', '#ea580c'];
        return $warna[crc32($this->nama) % count($warna)];
    }
}
