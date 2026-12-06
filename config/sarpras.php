<?php

// Identitas sekolah untuk dokumen resmi (berita acara, laporan). Atur lewat .env.
return [
    'nama_sekolah' => env('SEKOLAH_NAMA', env('APP_NAME', 'Sekolah')),
    'alamat' => env('SEKOLAH_ALAMAT', ''),
    'kepala_sekolah' => env('SEKOLAH_KEPALA', 'Kepala Sekolah'),
    'nip_kepala' => env('SEKOLAH_KEPALA_NIP', ''),
];
