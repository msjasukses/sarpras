<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Peminjaman extends Model
{
    protected $table = 'peminjaman';
    protected $fillable = [
        'nomor', 'tipe', 'ruangan_id', 'peminjam', 'kategori_peminjam', 'unit', 'kontak', 'keperluan',
        'mulai', 'selesai', 'status', 'disetujui_oleh', 'disetujui_pada', 'catatan_persetujuan',
        'dipinjam_pada', 'dikembalikan_pada', 'catatan_pengembalian', 'user_id',
    ];
    protected $casts = [
        'mulai' => 'datetime', 'selesai' => 'datetime', 'disetujui_pada' => 'datetime',
        'dipinjam_pada' => 'datetime', 'dikembalikan_pada' => 'datetime',
    ];

    public const TIPE = ['barang' => 'Peminjaman Barang', 'ruang' => 'Peminjaman Ruang'];

    public const KATEGORI_PEMINJAM = ['guru' => 'Guru', 'siswa' => 'Siswa', 'tendik' => 'Tenaga Kependidikan', 'umum' => 'Umum / Eksternal'];

    public const STATUS = [
        'diajukan' => 'Menunggu Persetujuan',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
        'dipinjam' => 'Sedang Dipinjam',
        'dikembalikan' => 'Dikembalikan',
        'dibatalkan' => 'Dibatalkan',
    ];

    public const STATUS_SINGKAT = ['diajukan' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dipinjam' => 'Dipakai', 'dikembalikan' => 'Selesai', 'dibatalkan' => 'Batal'];

    /** Status yang mengunci barang/ruang pada rentang waktunya. */
    public const STATUS_AKTIF = ['disetujui', 'dipinjam'];

    public function detail()
    {
        return $this->hasMany(PeminjamanDetail::class);
    }

    public function ruangan()
    {
        return $this->belongsTo(Ruangan::class);
    }

    public function penyetuju()
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Peminjaman aktif yang rentang waktunya beririsan dengan [mulai, selesai). */
    public function scopeBentrok(Builder $q, $mulai, $selesai, ?int $kecualiId = null): Builder
    {
        return $q->whereIn('status', self::STATUS_AKTIF)
            ->where('mulai', '<', $selesai)
            ->where('selesai', '>', $mulai)
            ->when($kecualiId, fn ($w) => $w->where('id', '!=', $kecualiId));
    }

    public function scopeTerlambat(Builder $q): Builder
    {
        return $q->where('status', 'dipinjam')->where('selesai', '<', now());
    }

    public function getTerlambatAttribute(): bool
    {
        return $this->status === 'dipinjam' && $this->selesai->isPast();
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->terlambat ? 'Terlambat Dikembalikan' : (self::STATUS[$this->status] ?? $this->status);
    }

    public function getStatusWarnaAttribute(): string
    {
        if ($this->terlambat) {
            return 'danger';
        }
        return [
            'diajukan' => 'warning', 'disetujui' => 'info', 'ditolak' => 'dark',
            'dipinjam' => 'primary', 'dikembalikan' => 'success', 'dibatalkan' => 'secondary',
        ][$this->status] ?? 'light';
    }

    public function getInisialAttribute(): string
    {
        $kata = preg_split('/\s+/', trim($this->peminjam));
        return strtoupper(mb_substr($kata[0] ?? '?', 0, 1) . mb_substr($kata[1] ?? '', 0, 1));
    }

    /** Warna avatar konsisten per nama peminjam. */
    public function getWarnaAvatarAttribute(): string
    {
        $warna = ['#2563eb', '#16a34a', '#f59e0b', '#7c3aed', '#db2777', '#0891b2', '#ea580c'];
        return $warna[crc32($this->peminjam) % count($warna)];
    }

    public function getKategoriLabelAttribute(): string
    {
        return self::KATEGORI_PEMINJAM[$this->kategori_peminjam] ?? '';
    }

    /** Teks keterlambatan, mis. "2 hari", null bila tepat waktu / belum lewat. */
    public function getKeterlambatanAttribute(): ?string
    {
        $acuan = $this->dikembalikan_pada ?? ($this->status === 'dipinjam' ? now() : null);
        return $acuan && $acuan->gt($this->selesai) ? $this->selesai->diffForHumans($acuan, \Carbon\CarbonInterface::DIFF_ABSOLUTE, false, 2) : null;
    }

    public function getDurasiAttribute(): string
    {
        return $this->mulai->diffForHumans($this->selesai, \Carbon\CarbonInterface::DIFF_ABSOLUTE, false, 2);
    }

    public function getObjekAttribute(): string
    {
        if ($this->tipe === 'ruang') {
            return $this->ruangan?->nama ?? '-';
        }
        return $this->detail->map(fn ($d) => ($d->inventaris?->nama ?? '?') . ' (' . $d->jumlah . ')')->implode(', ');
    }
}
