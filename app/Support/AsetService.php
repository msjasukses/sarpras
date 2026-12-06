<?php

namespace App\Support;

use App\Models\Inventaris;
use App\Models\RiwayatInventaris;

/**
 * Operasi perubahan aset yang dipakai beberapa modul: pindah lokasi/kondisi,
 * pemecahan data untuk sebagian unit, dan pengarsipan (penghapusan / mutasi keluar).
 * Semua perubahan tercatat di riwayat aset. Panggil di dalam DB::transaction.
 */
class AsetService
{
    /**
     * Pindahkan / ubah kondisi sejumlah unit. Bila hanya sebagian unit, data dipecah
     * menjadi aset baru berkode sendiri. Mengembalikan record yang kini berada di tujuan.
     */
    public static function pindahkan(Inventaris $inv, int $jumlah, ?int $ruanganId, string $kondisi, array $log = [], string $jenis = null): Inventaris
    {
        $jenis ??= $ruanganId != $inv->ruangan_id ? 'pindah' : 'kondisi';
        $log = [
            'tanggal' => $log['tanggal'] ?? now()->toDateString(),
            'ruangan_asal_id' => $inv->ruangan_id, 'ruangan_tujuan_id' => $ruanganId,
            'kondisi_asal' => $inv->kondisi, 'kondisi_tujuan' => $kondisi,
            'jumlah' => $jumlah, 'keterangan' => $log['keterangan'] ?? null,
        ];

        if ($jumlah < $inv->jumlah) {
            $baru = self::pecah($inv, $jumlah, ['ruangan_id' => $ruanganId, 'kondisi' => $kondisi]);
            RiwayatInventaris::catat($inv, 'pecah', ['keterangan' => "{$jumlah} {$inv->satuan} dipisah menjadi {$baru->kode}"] + $log);
            RiwayatInventaris::catat($baru, $jenis, ['keterangan' => trim("Berasal dari {$inv->kode}. " . ($log['keterangan'] ?? ''))] + $log);
            return $baru;
        }

        $inv->update(['ruangan_id' => $ruanganId, 'kondisi' => $kondisi]);
        RiwayatInventaris::catat($inv, $jenis, $log);
        return $inv;
    }

    /**
     * Arsipkan (soft delete) sejumlah unit aset. Bila sebagian, unit tsb dipecah dulu.
     * Mengembalikan record yang diarsipkan.
     */
    public static function arsipkan(Inventaris $inv, int $jumlah, string $jenis, string $keterangan, $tanggal = null): Inventaris
    {
        $tanggal = $tanggal ?? now()->toDateString();
        $target = $inv;
        if ($jumlah < $inv->jumlah) {
            $target = self::pecah($inv, $jumlah);
            RiwayatInventaris::catat($inv, 'pecah', [
                'tanggal' => $tanggal, 'jumlah' => $jumlah, 'ruangan_asal_id' => $inv->ruangan_id, 'ruangan_tujuan_id' => $inv->ruangan_id,
                'keterangan' => "{$jumlah} {$inv->satuan} dipisah menjadi {$target->kode} untuk " . ($jenis === 'penghapusan' ? 'dihapuskan' : 'dimutasi'),
            ]);
        }
        RiwayatInventaris::catat($target, $jenis, [
            'tanggal' => $tanggal, 'jumlah' => $jumlah, 'ruangan_asal_id' => $target->ruangan_id,
            'kondisi_asal' => $target->kondisi, 'kondisi_tujuan' => $target->kondisi, 'keterangan' => $keterangan,
        ]);
        $target->delete();
        return $target;
    }

    private static function pecah(Inventaris $inv, int $jumlah, array $atribut = []): Inventaris
    {
        $baru = $inv->replicate();
        $baru->fill(['kode' => Inventaris::nextKode($inv->kategori), 'jumlah' => $jumlah] + $atribut);
        $baru->keterangan = trim(($inv->keterangan ? $inv->keterangan . '. ' : '') . "Pecahan dari {$inv->kode}");
        $baru->foto = null;
        $baru->save();
        $inv->decrement('jumlah', $jumlah);
        return $baru;
    }
}
