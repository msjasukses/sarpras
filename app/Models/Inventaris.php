<?php

namespace App\Models;

use chillerlan\QRCode\QRCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class Inventaris extends Model
{
    // Aset yang dihapuskan/dimutasi keluar diarsipkan, tidak dihapus permanen
    use SoftDeletes;

    protected $table = 'inventaris';
    protected $fillable = [
        'kode', 'nama', 'kategori_id', 'ruangan_id', 'merk', 'nomor_seri', 'spesifikasi', 'spesifikasi_detail',
        'tahun_perolehan', 'sumber_dana', 'garansi_sampai', 'harga', 'jumlah', 'satuan', 'kondisi', 'keterangan', 'foto',
    ];

    protected $casts = ['harga' => 'decimal:2', 'spesifikasi_detail' => 'array', 'garansi_sampai' => 'date'];

    public const KONDISI = [
        'baik' => 'Baik',
        'rusak_ringan' => 'Rusak Ringan',
        'rusak_berat' => 'Rusak Berat',
    ];

    public const WARNA_KONDISI = ['baik' => 'success', 'rusak_ringan' => 'warning', 'rusak_berat' => 'danger'];

    /** Label kolom untuk catatan riwayat "data diperbarui". */
    public const LABEL_KOLOM = [
        'kode' => 'kode', 'nama' => 'nama', 'kategori_id' => 'kategori', 'merk' => 'merk', 'nomor_seri' => 'no. seri',
        'spesifikasi' => 'spesifikasi', 'spesifikasi_detail' => 'detail spesifikasi', 'tahun_perolehan' => 'tahun perolehan',
        'sumber_dana' => 'sumber dana', 'garansi_sampai' => 'garansi', 'harga' => 'harga', 'satuan' => 'satuan',
        'keterangan' => 'keterangan', 'foto' => 'foto',
    ];

    public function kategori()
    {
        return $this->belongsTo(Kategori::class);
    }

    public function ruangan()
    {
        return $this->belongsTo(Ruangan::class);
    }

    public function pemeliharaan()
    {
        return $this->hasMany(Pemeliharaan::class);
    }

    public function riwayat()
    {
        return $this->hasMany(RiwayatInventaris::class);
    }

    public function dokumentasi()
    {
        return $this->hasMany(Dokumentasi::class);
    }

    public function peminjamanDetail()
    {
        return $this->hasMany(PeminjamanDetail::class);
    }

    public function getKondisiLabelAttribute(): string
    {
        return self::KONDISI[$this->kondisi] ?? $this->kondisi;
    }

    public function getKondisiWarnaAttribute(): string
    {
        return self::WARNA_KONDISI[$this->kondisi] ?? 'secondary';
    }

    public function getTotalNilaiAttribute(): float
    {
        return (float) $this->harga * $this->jumlah;
    }

    /** Umur ekonomis (tahun) dari kategori, atau bawaan per golongan KIB. */
    public function getUmurEkonomisAttribute(): int
    {
        return (int) ($this->kategori?->umur_ekonomis ?? Kategori::UMUR_BAWAAN[$this->kategori?->golongan] ?? 5);
    }

    /** Nilai buku per unit (penyusutan garis lurus sejak tahun perolehan). */
    public function getNilaiBukuSatuanAttribute(): float
    {
        $umur = $this->umur_ekonomis;
        if ($umur <= 0 || ! $this->tahun_perolehan) {
            return (float) $this->harga;
        }
        $pakai = max(0, now()->year - $this->tahun_perolehan);
        return round((float) $this->harga * max(0, 1 - $pakai / $umur), 2);
    }

    public function getFotoUrlAttribute(): ?string
    {
        return $this->foto ? route('inventaris.foto', $this) . '?v=' . $this->updated_at?->timestamp : null;
    }

    public function getGaransiAktifAttribute(): ?bool
    {
        return $this->garansi_sampai ? $this->garansi_sampai->gte(today()) : null;
    }

    /** URL yang ditanam di QR label: membuka halaman info aset saat dipindai. */
    public function getUrlScanAttribute(): string
    {
        return route('aset.scan', $this->kode);
    }

    /** Gambar QR (SVG data-URI) siap dipakai di <img src>. */
    public function getQrAttribute(): string
    {
        return (new QRCode())->render($this->url_scan);
    }

    /** Jumlah unit yang sedang terikat peminjaman aktif pada rentang waktu tertentu. */
    public function jumlahTerpinjam($mulai, $selesai, ?int $kecualiPeminjamanId = null): int
    {
        return (int) PeminjamanDetail::where('inventaris_id', $this->id)
            ->whereHas('peminjaman', fn ($q) => $q->bentrok($mulai, $selesai, $kecualiPeminjamanId))
            ->sum('jumlah');
    }

    /**
     * Linimasa gabungan: riwayat mutasi/perubahan data, pemeliharaan, dan peminjaman.
     * Setiap item: waktu, judul, keterangan, oleh, warna, ikon, url.
     */
    public function linimasa(?int $limit = null): Collection
    {
        $riwayat = $this->riwayat()->with(['ruanganAsal', 'ruanganTujuan', 'user'])->latest('id')->take($limit ?? 200)->get()
            ->map(function (RiwayatInventaris $r) {
                $judul = match ($r->jenis) {
                    'pindah' => 'Dipindah: ' . ($r->ruanganAsal?->nama ?? 'tanpa ruang') . ' → ' . ($r->ruanganTujuan?->nama ?? 'tanpa ruang'),
                    'kondisi' => 'Kondisi diperbarui — ' . (self::KONDISI[$r->kondisi_tujuan] ?? '-'),
                    'pencatatan' => 'Aset dicatat' . ($r->ruanganTujuan ? ' di ' . $r->ruanganTujuan->nama : ''),
                    'pengadaan' => 'Diterima dari pengadaan',
                    'pecah' => 'Sebagian unit dipisah',
                    'mutasi' => 'Dimutasi: ' . ($r->ruanganAsal?->nama ?? 'tanpa ruang') . ' → ' . ($r->ruanganTujuan?->nama ?? 'keluar unit'),
                    'penghapusan' => 'Dihapuskan dari inventaris',
                    default => 'Data diperbarui',
                };
                return (object) [
                    'waktu' => $r->created_at, 'judul' => $judul, 'keterangan' => $r->keterangan, 'oleh' => $r->user?->name,
                    'warna' => ['pindah' => 'warning', 'kondisi' => 'primary', 'pencatatan' => 'secondary', 'pengadaan' => 'info', 'pecah' => 'warning', 'mutasi' => 'info', 'penghapusan' => 'danger'][$r->jenis] ?? 'dark',
                    'ikon' => ['pindah' => 'bi-arrow-left-right', 'kondisi' => 'bi-heart-pulse', 'pencatatan' => 'bi-plus-circle', 'pengadaan' => 'bi-cart-check', 'pecah' => 'bi-scissors', 'mutasi' => 'bi-file-earmark-arrow-up', 'penghapusan' => 'bi-trash3'][$r->jenis] ?? 'bi-pencil',
                    'url' => null,
                ];
            });

        $pemeliharaan = $this->pemeliharaan()->with('user')->latest('id')->take($limit ?? 200)->get()->map(fn (Pemeliharaan $p) => (object) [
            'waktu' => $p->status === 'selesai' && $p->tanggal_selesai ? $p->tanggal_selesai->copy()->setTimeFrom($p->updated_at) : $p->created_at,
            'judul' => ($p->status === 'selesai' ? 'Selesai ' : ($p->status === 'proses' ? 'Sedang ' : 'Dijadwalkan ')) . ($p->tipe === 'rutin' ? 'servis' : 'perbaikan') . ': ' . $p->uraian,
            'keterangan' => $p->pelaksana ? 'Pelaksana: ' . $p->pelaksana : null,
            'oleh' => $p->user?->name, 'warna' => $p->status === 'selesai' ? 'success' : 'danger', 'ikon' => 'bi-tools',
            'url' => route('pemeliharaan.show', $p),
        ]);

        $peminjaman = $this->peminjamanDetail()->with('peminjaman')->latest('id')->take($limit ?? 200)->get()
            ->filter(fn ($d) => $d->peminjaman && ! in_array($d->peminjaman->status, ['ditolak', 'dibatalkan']))
            ->map(fn ($d) => (object) [
                'waktu' => $d->peminjaman->dikembalikan_pada ?? $d->peminjaman->dipinjam_pada ?? $d->peminjaman->created_at,
                'judul' => ($d->peminjaman->status === 'dikembalikan' ? 'Dikembalikan oleh ' : 'Dipinjam ') . $d->peminjaman->peminjam . " ({$d->jumlah} {$this->satuan})",
                'keterangan' => $d->keterangan, 'oleh' => null, 'warna' => 'info', 'ikon' => 'bi-arrow-repeat',
                'url' => route('peminjaman.show', $d->peminjaman),
            ]);

        $semua = $riwayat->concat($pemeliharaan)->concat($peminjaman)->sortByDesc('waktu')->values();
        return $limit ? $semua->take($limit) : $semua;
    }

    /** Kode aset berikutnya: AST-{KODE KATEGORI}-0001, atau INV-0001 bila kategori belum berkode. */
    public static function nextKode(?Kategori $kategori = null): string
    {
        $prefix = $kategori?->kode ? 'AST-' . strtoupper($kategori->kode) . '-' : 'INV-';
        $last = self::withTrashed()->where('kode', 'like', $prefix . '%')->orderByRaw('LENGTH(kode) DESC')->orderByDesc('kode')->value('kode');
        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;
        return $prefix . str_pad($n, 4, '0', STR_PAD_LEFT);
    }
}
