<?php

namespace App\Models;

use chillerlan\QRCode\QRCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BeritaAcara extends Model
{
    protected $table = 'berita_acara';
    protected $fillable = [
        'nomor', 'jenis', 'penghapusan_id', 'mutasi_id', 'tanggal', 'perihal', 'data',
        'pihak_pertama', 'pihak_kedua', 'mengetahui', 'ditandatangani_oleh', 'ditandatangani_pada', 'kode_verifikasi',
    ];
    protected $casts = ['tanggal' => 'date', 'data' => 'array', 'ditandatangani_pada' => 'datetime'];

    public const JENIS = ['penghapusan' => 'BA Penghapusan Aset', 'mutasi' => 'BA Serah Terima Mutasi Aset'];

    public function penghapusan()
    {
        return $this->belongsTo(Penghapusan::class);
    }

    public function mutasi()
    {
        return $this->belongsTo(MutasiAset::class, 'mutasi_id');
    }

    public function penandatangan()
    {
        return $this->belongsTo(User::class, 'ditandatangani_oleh');
    }

    /** Terbitkan BA bertanda tangan digital (nama penanda tangan + waktu + kode verifikasi). */
    public static function terbitkan(string $jenis, array $atribut): self
    {
        $prefix = $jenis === 'penghapusan' ? 'BA-HPS' : 'BA-MTS';
        return self::create($atribut + [
            'nomor' => nomor_dokumen(self::class, $prefix),
            'jenis' => $jenis,
            'tanggal' => now()->toDateString(),
            'mengetahui' => config('sarpras.kepala_sekolah'),
            'ditandatangani_oleh' => auth()->id(),
            'ditandatangani_pada' => now(),
            'kode_verifikasi' => Str::random(40),
        ]);
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    public function getUrlVerifikasiAttribute(): string
    {
        return route('ba.verifikasi', $this->kode_verifikasi);
    }

    public function getQrAttribute(): string
    {
        return (new QRCode())->render($this->url_verifikasi);
    }

    /** Kode singkat untuk ditulis manual, mis. "A1B2-C3D4". */
    public function getKodeSingkatAttribute(): string
    {
        return strtoupper(substr($this->kode_verifikasi, 0, 4) . '-' . substr($this->kode_verifikasi, 4, 4));
    }
}
