<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class Dokumentasi extends Model
{
    protected $table = 'dokumentasi';
    protected $fillable = ['jenis', 'judul', 'file', 'nama_asli', 'mime', 'ukuran', 'inventaris_id', 'pengadaan_id', 'penerimaan_id', 'pemeliharaan_id', 'penghapusan_id', 'mutasi_id', 'user_id'];

    public function pemeliharaan()
    {
        return $this->belongsTo(Pemeliharaan::class);
    }

    public const JENIS = [
        'foto_barang' => 'Foto Barang',
        'kondisi' => 'Foto Kondisi / Kerusakan',
        'bast' => 'Berita Acara (BAST)',
        'faktur' => 'Faktur / Kuitansi',
        'penawaran' => 'Penawaran Harga / Brosur',
        'lainnya' => 'Lainnya',
    ];

    /** Aturan validasi berkas unggahan (foto atau PDF, maks. 5 MB). */
    public const ATURAN_FILE = 'file|mimes:jpg,jpeg,png,webp,pdf|max:5120';

    protected static function booted(): void
    {
        static::deleted(fn (self $d) => Storage::disk('local')->delete($d->file));
    }

    public static function simpan(UploadedFile $file, array $atribut): self
    {
        return self::create($atribut + [
            'file' => $file->store('dokumentasi', 'local'),
            'nama_asli' => $file->getClientOriginalName(),
            'mime' => $file->getMimeType(),
            'ukuran' => $file->getSize(),
            'jenis' => 'foto_barang',
            'user_id' => auth()->id(),
        ]);
    }

    public function inventaris()
    {
        return $this->belongsTo(Inventaris::class)->withTrashed();
    }

    public function pengadaan()
    {
        return $this->belongsTo(Pengadaan::class);
    }

    public function penerimaan()
    {
        return $this->belongsTo(Penerimaan::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getIsGambarAttribute(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }

    public function getUrlAttribute(): string
    {
        return route('dokumentasi.file', $this);
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    public function getUkuranLabelAttribute(): string
    {
        return $this->ukuran >= 1048576 ? round($this->ukuran / 1048576, 1) . ' MB' : max(1, round($this->ukuran / 1024)) . ' KB';
    }
}
