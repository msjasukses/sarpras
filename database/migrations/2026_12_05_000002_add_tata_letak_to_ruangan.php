<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ruangan', function (Blueprint $table) {
            // Ukuran ruangan & posisi barang 3D: {panjang, lebar, benda: [{j: jenis, x, z, r: putaran, i: inventaris_id}]}
            $table->json('tata_letak')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('ruangan', fn (Blueprint $table) => $table->dropColumn('tata_letak'));
    }
};
