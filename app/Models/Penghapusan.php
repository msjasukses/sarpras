<?php

namespace App\Models;

use App\Support\AsetService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Penghapusan extends Model
{
    protected $table = 'penghapusan';
    protected $fillable = [
        'nomor', 'inventaris_id', 'aset_dihapus_id', 'jumlah', 'tanggal', 'pengaju', 'alasan', 'keterangan', 'metode', 'nilai_buku',
        'status', 'disetujui_oleh', 'disetujui_pada', 'catatan_persetujuan', 'user_id',
    ];
    protected $casts = ['tanggal' => 'date', 'disetujui_pada' => 'datetime', 'nilai_buku' => 'decimal:2'];

    public const ALASAN = [
        'rusak_berat' => 'Rusak berat, tidak dapat diperbaiki',
        'tidak_ekonomis' => 'Biaya perbaikan tidak ekonomis',
        'usang' => 'Usang / melebihi masa pakai',
        'tidak_digunakan' => 'Tidak digunakan lagi',
        'hilang' => 'Hilang / dicuri',
        'lainnya' => 'Lainnya',
    ];

    public const METODE = ['dimusnahkan' => 'Dimusnahkan', 'dilelang' => 'Dilelang', 'dijual' => 'Dijual', 'dihibahkan' => 'Dihibahkan', 'dihapus_buku' => 'Hapus buku saja (hilang)'];

    public const STATUS = ['diajukan' => 'Review Kepsek', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'];

    public const WARNA = ['diajukan' => 'warning', 'disetujui' => 'success', 'ditolak' => 'danger'];

    public function inventaris()
    {
        return $this->belongsTo(Inventaris::class)->withTrashed();
    }

    public function asetDihapus()
    {
        return $this->belongsTo(Inventaris::class, 'aset_dihapus_id')->withTrashed();
    }

    public function beritaAcara()
    {
        return $this->hasOne(BeritaAcara::class);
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

    public function getAlasanLabelAttribute(): string
    {
        return self::ALASAN[$this->alasan] ?? $this->alasan;
    }

    public function getMetodeLabelAttribute(): string
    {
        return self::METODE[$this->metode] ?? $this->metode;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    /** Setujui: aset diarsipkan (sebagian/seluruh unit) dan BA penghapusan diterbitkan. */
    public function setujui(User $oleh, ?string $catatan = null): BeritaAcara
    {
        return DB::transaction(function () use ($oleh, $catatan) {
            $inv = $this->inventaris;
            abort_if(! $inv || $inv->trashed(), 422, 'Aset sudah tidak ada di inventaris.');
            abort_if($this->jumlah > $inv->jumlah, 422, "Jumlah aset tersisa {$inv->jumlah}, kurang dari yang diajukan.");

            $snapshot = [
                'kode' => $inv->kode, 'nama' => $inv->nama, 'kategori' => $inv->kategori?->nama, 'merk' => $inv->merk,
                'nomor_seri' => $inv->nomor_seri, 'ruangan' => $inv->ruangan?->nama, 'tahun' => $inv->tahun_perolehan,
                'jumlah' => $this->jumlah, 'satuan' => $inv->satuan, 'kondisi' => $inv->kondisi_label,
                'harga' => (float) $inv->harga, 'nilai_buku' => (float) $this->nilai_buku,
                'alasan' => $this->alasan_label, 'keterangan' => $this->keterangan, 'metode' => $this->metode_label,
                'nomor_pengajuan' => $this->nomor, 'pengaju' => $this->pengaju, 'catatan' => $catatan,
            ];

            $arsip = AsetService::arsipkan($inv, $this->jumlah, 'penghapusan',
                "Dihapuskan ({$this->metode_label}) melalui {$this->nomor}: {$this->alasan_label}", now()->toDateString());

            $this->update([
                'status' => 'disetujui', 'disetujui_oleh' => $oleh->id, 'disetujui_pada' => now(),
                'catatan_persetujuan' => $catatan, 'aset_dihapus_id' => $arsip->id,
            ]);

            return BeritaAcara::terbitkan('penghapusan', [
                'penghapusan_id' => $this->id,
                'perihal' => "Penghapusan {$inv->nama} ({$this->jumlah} {$inv->satuan})",
                'data' => $snapshot + ['kode_arsip' => $arsip->kode],
                'pihak_pertama' => $this->pengaju,
                'pihak_kedua' => $oleh->name,
            ]);
        });
    }
}
