<?php

if (! function_exists('rupiah')) {
    function rupiah($nilai): string
    {
        return 'Rp ' . number_format((float) $nilai, 0, ',', '.');
    }
}

if (! function_exists('angka')) {
    function angka($nilai): string
    {
        return number_format((float) $nilai, 0, ',', '.');
    }
}

if (! function_exists('nomor_dokumen')) {
    /** Nomor urut per bulan, mis. PJM-202611-0001. */
    function nomor_dokumen(string $modelClass, string $prefix): string
    {
        $awal = $prefix . '-' . now()->format('Ym') . '-';
        $last = $modelClass::where('nomor', 'like', $awal . '%')->orderByDesc('nomor')->value('nomor');
        $n = $last ? ((int) substr($last, -4)) + 1 : 1;
        return $awal . str_pad($n, 4, '0', STR_PAD_LEFT);
    }
}

if (! function_exists('tgl')) {
    function tgl($tanggal, string $format = 'd M Y'): string
    {
        return $tanggal ? \Carbon\Carbon::parse($tanggal)->translatedFormat($format) : '-';
    }
}
