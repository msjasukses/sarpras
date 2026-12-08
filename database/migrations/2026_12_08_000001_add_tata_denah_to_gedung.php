<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gedung', function (Blueprint $table) {
            // Denah gambar sendiri per lantai (meter): {lantai: [{ruang: [{x, z, p, l, j, n?, r?}], dinding: [{a: [x, z], b: [x, z], o?: [{t, j}]}]}]}
            // Kosong: tata letak gedung 3D dibuat otomatis dari bentuk peta.
            $table->json('tata_denah')->nullable()->after('denah');
        });
    }

    public function down(): void
    {
        Schema::table('gedung', fn (Blueprint $table) => $table->dropColumn('tata_denah'));
    }
};
