<?php

namespace App\Support;

use App\Models\Gedung;
use App\Models\Ruangan;
use Illuminate\Support\Facades\Http;

/**
 * Rekap sarana & prasarana sekolah dan pembuatan ruangannya di gedung.
 * Jumlah ruang kelas, perpustakaan, dan laboratorium diambil dari data terbuka "Sekolah Kita" Kemendikdasmen
 * (sumber yang sama dengan Rekap Sarana & Prasarana di Dapodik). Ruang lain belum tersedia di data terbuka itu,
 * jadi diisi perkiraan yang bisa diubah pengguna.
 */
class RekapSarpras
{
    public const API = 'https://sekolah.data.kemendikdasmen.go.id/v1/sekolah-service/sekolah/sarana-prasarana/';

    public const PROFIL = 'https://sekolah.data.kemendikdasmen.go.id/profil-sekolah/';

    /** kunci data => [nama ruangan, jenis] */
    private const DARI_DATA = [
        'ruang_kelas' => ['Ruang Kelas', 'kelas'],
        'ruang_perpustakaan' => ['Perpustakaan', 'perpustakaan'],
        'laboratorium_ipa' => ['Laboratorium IPA', 'lab'],
        'laboratorium_fisika' => ['Laboratorium Fisika', 'lab'],
        'laboratorium_kimia' => ['Laboratorium Kimia', 'lab'],
        'laboratorium_biologi' => ['Laboratorium Biologi', 'lab'],
        'laboratorium_ips' => ['Laboratorium IPS', 'lab'],
        'laboratorium_bahasa' => ['Laboratorium Bahasa', 'lab'],
        'laboratorium_komputer' => ['Laboratorium Komputer', 'lab'],
        'laboratorium_multimedia' => ['Laboratorium Multimedia', 'lab'],
    ];

    /** Ruang yang hampir selalu ada di sekolah tetapi jumlahnya tidak ada di data terbuka. */
    private const PERKIRAAN = [
        ['Ruang Kepala Sekolah', 'kantor', 1],
        ['Ruang Guru', 'kantor', 1],
        ['Ruang Tata Usaha', 'kantor', 1],
        ['Ruang UKS', 'lainnya', 1],
        ['Toilet', 'lainnya', 2],
        ['Kantin', 'lainnya', 1],
    ];

    private const KONDISI = ['baik' => 'Baik', 'rusak_ringan' => 'Rusak ringan', 'rusak_sedang' => 'Rusak sedang', 'rusak_berat' => 'Rusak berat'];

    /**
     * Ambil rekap dari ID sekolah (UUID). Hasil null bila datanya tidak bisa diambil.
     * Baris: {nama, jenis, jumlah, kondisi: {baik, rusak_ringan, ...}|null, perkiraan: bool}
     */
    public static function ambil(string $sekolahId): ?array
    {
        try {
            $data = Http::timeout(15)->acceptJson()->get(self::API . $sekolahId)->json('data.0');
        } catch (\Illuminate\Http\Client\ConnectionException) {
            return null;
        }
        if (! is_array($data)) {
            return null;
        }

        $baris = [];
        foreach (self::DARI_DATA as $kunci => [$nama, $jenis]) {
            $kondisi = collect(self::KONDISI)->keys()->mapWithKeys(fn ($k) => [$k => max(0, (int) ($data["{$kunci}_$k"] ?? 0))])->all();
            if ($jumlah = array_sum($kondisi)) {
                $baris[] = ['nama' => $nama, 'jenis' => $jenis, 'jumlah' => $jumlah, 'kondisi' => $kondisi, 'perkiraan' => false];
            }
        }
        foreach (self::PERKIRAAN as [$nama, $jenis, $jumlah]) {
            $baris[] = ['nama' => $nama, 'jenis' => $jenis, 'jumlah' => $jumlah, 'kondisi' => null, 'perkiraan' => true];
        }
        return $baris;
    }

    /**
     * Buat ruangan sesuai rekap dan sebarkan ke gedung-gedung sekolah, lantai bawah lebih dulu.
     * Kantor, UKS, toilet, kantin, dan perpustakaan ditaruh di lantai bawah; laboratorium lalu kelas sesudahnya.
     *
     * @param  Gedung[]  $gedung
     */
    public static function buatRuangan(array $gedung, array $rekap, string $awalanKode): int
    {
        $urutan = ['kantor' => 0, 'lainnya' => 1, 'perpustakaan' => 2, 'lab' => 3, 'kelas' => 4];
        $ruang = collect($rekap)->filter(fn ($b) => $b['jumlah'] > 0)->sortBy(fn ($b) => $urutan[$b['jenis']] ?? 5)->flatMap(function ($b) {
            // Kondisi dibagikan berurutan: yang baik dulu, lalu rusak ringan, dst.
            $kondisi = collect($b['kondisi'] ?? [])->flatMap(fn ($n, $k) => array_fill(0, (int) $n, self::KONDISI[$k] ?? null))->values();
            return collect(range(1, $b['jumlah']))->map(fn ($i) => [
                'nama' => $b['jumlah'] > 1 ? "{$b['nama']} $i" : $b['nama'],
                'jenis' => $b['jenis'],
                'kondisi' => $kondisi[$i - 1] ?? null,
                'perkiraan' => $b['perkiraan'] ?? false,
            ]);
        })->values();
        if ($ruang->isEmpty() || ! $gedung) {
            return 0;
        }

        // Bagian tiap gedung sebanding dengan luas lantainya, lalu dibagi rata ke semua lantainya
        $bobot = array_map(fn ($g) => self::luas($g->denah) * $g->jumlah_lantai, $gedung);
        $sisa = $ruang->count();
        $perLantai = [];
        foreach ($gedung as $k => $g) {
            $bagian = $k === array_key_last($gedung) ? $sisa : min($sisa, (int) round($ruang->count() * $bobot[$k] / array_sum($bobot)));
            $sisa -= $bagian;
            $perLantai[$k] = (int) ceil($bagian / $g->jumlah_lantai);
        }
        $tempat = [];
        $tertinggi = max(array_map(fn ($g) => $g->jumlah_lantai, $gedung));
        for ($lantai = 1; $lantai <= $tertinggi; $lantai++) {
            foreach ($gedung as $k => $g) {
                if ($lantai <= $g->jumlah_lantai && $perLantai[$k]) {
                    array_push($tempat, ...array_fill(0, $perLantai[$k], [$g->nama, $lantai]));
                }
            }
        }

        $dipakai = Ruangan::where('kode', 'like', "$awalanKode-%")->pluck('kode')->flip();
        $nomor = 0;
        foreach ($ruang as $i => $r) {
            do {
                $kode = sprintf('%s-%03d', $awalanKode, ++$nomor);
            } while ($dipakai->has($kode));
            // Bila ruangan lebih banyak daripada tempat, sisanya dibagi lagi ke semua lantai
            [$namaGedung, $lantai] = $tempat[$i % count($tempat)];
            Ruangan::create([
                'kode' => $kode,
                'nama' => $r['nama'],
                'jenis' => $r['jenis'],
                'gedung' => $namaGedung,
                'lantai' => (string) $lantai,
                'keterangan' => trim(($r['kondisi'] ? "Kondisi: {$r['kondisi']}. " : '')
                    . ($r['perkiraan'] ? 'Dibuat dari perkiraan saat mencari NPSN; sesuaikan dengan Dapodik.' : 'Dibuat dari Rekap Sarana & Prasarana (data Kemendikdasmen).')),
            ]);
        }
        return $ruang->count();
    }

    /** Luas denah [[lng, lat], ...] dalam m². */
    public static function luas(?array $denah): float
    {
        if (! $denah || count($denah) < 3) {
            return 70;
        }
        $lat = deg2rad($denah[0][1]);
        $titik = array_map(fn ($t) => [$t[0] * 111320 * cos($lat), $t[1] * 110574], $denah);
        $jumlah = 0;
        foreach ($titik as $i => [$x, $y]) {
            [$x2, $y2] = $titik[($i + 1) % count($titik)];
            $jumlah += $x * $y2 - $x2 * $y;
        }
        return abs($jumlah) / 2;
    }
}
