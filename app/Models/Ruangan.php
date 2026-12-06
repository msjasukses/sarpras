<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ruangan extends Model
{
    protected $table = 'ruangan';
    protected $fillable = ['kode', 'nama', 'jenis', 'gedung', 'lantai', 'penanggung_jawab', 'keterangan'];

    protected $casts = ['tata_letak' => 'array'];

    public const JENIS = [
        'kelas' => 'Ruang Kelas',
        'lab' => 'Ruang Laboratorium',
        'kantor' => 'Ruang Kantor',
        'perpustakaan' => 'Perpustakaan',
        'lainnya' => 'Lainnya',
    ];

    public function inventaris()
    {
        return $this->hasMany(Inventaris::class);
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }
}
