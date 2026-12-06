<?php

namespace App\Models;

use App\Support\AsetService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class MutasiAset extends Model
{
    protected $table = 'mutasi_aset';
    protected $fillable = [
        'nomor', 'inventaris_id', 'aset_hasil_id', 'jumlah', 'jenis', 'ruangan_asal_id', 'ruangan_tujuan_id', 'unit_tujuan',
        'tanggal', 'pengaju', 'alasan', 'status', 'disetujui_oleh', 'disetujui_pada', 'catatan_persetujuan',
        'tanggal_pelaksanaan', 'penerima', 'user_id',
    ];
    protected $casts = ['tanggal' => 'date', 'tanggal_pelaksanaan' => 'date', 'disetujui_pada' => 'datetime'];

    public const JENIS = ['antar_ruang' => 'Antar Ruangan', 'antar_unit' => 'Keluar ke Unit / Sekolah Lain'];

    public const STATUS = ['diajukan' => 'Menunggu Persetujuan', 'disetujui' => 'Siap Dilaksanakan', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'];

    public const STATUS_SINGKAT = ['diajukan' => 'Review', 'disetujui' => 'Disetujui', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'];

    public const WARNA = ['diajukan' => 'warning', 'disetujui' => 'info', 'selesai' => 'success', 'ditolak' => 'danger'];

    public function inventaris()
    {
        return $this->belongsTo(Inventaris::class)->withTrashed();
    }

    public function asetHasil()
    {
        return $this->belongsTo(Inventaris::class, 'aset_hasil_id')->withTrashed();
    }

    public function ruanganAsal()
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_asal_id');
    }

    public function ruanganTujuan()
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_tujuan_id');
    }

    public function beritaAcara()
    {
        return $this->hasOne(BeritaAcara::class, 'mutasi_id');
    }

    public function penyetuju()
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    public function getTujuanAttribute(): string
    {
        return $this->jenis === 'antar_unit' ? ($this->unit_tujuan ?: 'Unit lain') : ($this->ruanganTujuan?->nama ?? 'Tanpa ruangan / gudang');
    }

    public function getAsalAttribute(): string
    {
        return $this->ruanganAsal?->nama ?? 'Tanpa ruangan / gudang';
    }

    /** Laksanakan mutasi: aset dipindah (atau diarsipkan bila keluar unit) dan BA serah terima diterbitkan. */
    public function laksanakan(User $oleh, string $penerima, $tanggal = null): BeritaAcara
    {
        return DB::transaction(function () use ($oleh, $penerima, $tanggal) {
            $inv = $this->inventaris;
            abort_if(! $inv || $inv->trashed(), 422, 'Aset sudah tidak ada di inventaris.');
            abort_if($this->jumlah > $inv->jumlah, 422, "Jumlah aset tersisa {$inv->jumlah}, kurang dari yang dimutasi.");
            $tanggal = $tanggal ?: now()->toDateString();
            $asal = $inv->ruangan?->nama ?? 'Tanpa ruangan';

            $hasil = $this->jenis === 'antar_unit'
                ? AsetService::arsipkan($inv, $this->jumlah, 'mutasi', "Dimutasi keluar ke {$this->unit_tujuan} melalui {$this->nomor}", $tanggal)
                : AsetService::pindahkan($inv, $this->jumlah, $this->ruangan_tujuan_id, $inv->kondisi,
                    ['tanggal' => $tanggal, 'keterangan' => "Mutasi {$this->nomor}: {$this->alasan}"], 'mutasi');

            $this->update(['status' => 'selesai', 'tanggal_pelaksanaan' => $tanggal, 'penerima' => $penerima, 'aset_hasil_id' => $hasil->id]);

            return BeritaAcara::terbitkan('mutasi', [
                'mutasi_id' => $this->id,
                'perihal' => "Serah terima mutasi {$inv->nama} ({$this->jumlah} {$inv->satuan})",
                'data' => [
                    'kode' => $hasil->kode, 'kode_asal' => $inv->kode, 'nama' => $inv->nama, 'kategori' => $inv->kategori?->nama,
                    'merk' => $inv->merk, 'nomor_seri' => $inv->nomor_seri, 'jumlah' => $this->jumlah, 'satuan' => $inv->satuan,
                    'kondisi' => $inv->kondisi_label, 'harga' => (float) $inv->harga, 'nilai_buku' => (float) $inv->nilai_buku_satuan * $this->jumlah,
                    'jenis' => self::JENIS[$this->jenis], 'asal' => $asal, 'tujuan' => $this->tujuan,
                    'alasan' => $this->alasan, 'nomor_pengajuan' => $this->nomor, 'pengaju' => $this->pengaju,
                ],
                'pihak_pertama' => $this->pengaju,
                'pihak_kedua' => $penerima,
            ]);
        });
    }
}
